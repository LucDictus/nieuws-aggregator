<?php

namespace App\Controller;

use App\Repository\ArticleRepository;
use App\Serializer\ArticlePresenter;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Contracts\Cache\ItemInterface;
use Symfony\Contracts\Cache\TagAwareCacheInterface;

#[Route('/api')]
class ArticleController extends AbstractController
{
    private const DEFAULT_LIMIT = 20;
    private const MAX_LIMIT = 100;
    private const TTL = 300;
    public const SUPPORTED_LOCALES = ['nl', 'en'];

    public function __construct(
        private readonly SerializerInterface $serializer,
        private readonly TagAwareCacheInterface $appArticlesCache,
        private readonly ArticlePresenter $presenter,
    ) {
    }

    /**
     * GET /api/articles?category=<slug>&source=<id>&page=1&limit=20
     * (offset is also accepted and overrides page when present).
     */
    #[Route('/articles', name: 'api_articles', methods: ['GET'])]
    public function list(Request $request, ArticleRepository $articles): JsonResponse
    {
        $category = $this->nullableString($request->query->get('category'));
        $source = $request->query->has('source') ? $request->query->getInt('source') : null;
        [$limit, $offset, $page] = $this->pagination($request);

        $key = $this->key('articles', [$category ?? '', $source ?? '', $limit, $offset, $page]);
        $json = $this->appArticlesCache->get($key, function (ItemInterface $item) use ($articles, $category, $source, $limit, $offset, $page) {
            $item->expiresAfter(self::TTL);
            $item->tag('articles');
            $result = $articles->findFiltered($category, $source, $limit, $offset);

            return $this->serialize($this->buildPayload($result, $limit, $offset, $page));
        });

        return JsonResponse::fromJsonString($json);
    }

    /**
     * GET /api/articles/local?region=<slug>&includeNational=1   (NL regions)
     * GET /api/articles/local?country=<CC>                       (foreign)
     * Optional &lang=nl|en controls the language of title/summary.
     *
     * Privacy-friendly: region/country are only request parameters. No user
     * location is ever received, resolved server-side, or stored.
     */
    #[Route('/articles/local', name: 'api_articles_local', methods: ['GET'])]
    public function local(Request $request, ArticleRepository $articles): JsonResponse
    {
        $region = $this->nullableString($request->query->get('region'));
        $country = $this->nullableString($request->query->get('country'));
        if (null === $region && null === $country) {
            return $this->json(['error' => 'Provide a "region" or "country" parameter.'], JsonResponse::HTTP_BAD_REQUEST);
        }

        $lang = $this->locale($request);
        $includeNational = $request->query->getBoolean('includeNational', true);
        [$limit, $offset, $page] = $this->pagination($request);

        $key = $this->key('local', [$region ?? '', $country ?? '', $lang, $includeNational ? '1' : '0', $limit, $offset, $page]);
        $json = $this->appArticlesCache->get($key, function (ItemInterface $item) use ($articles, $region, $country, $lang, $includeNational, $limit, $offset, $page) {
            $item->expiresAfter(self::TTL);
            $item->tag('articles');

            if (null !== $country) {
                $result = $articles->findByCountry(strtoupper($country), $limit, $offset);
            } else {
                $result = $articles->findLocal($region, $includeNational, $limit, $offset);
            }

            $payload = [
                'items' => array_map(fn ($article) => $this->presenter->present($article, $lang), $result['items']),
                'pagination' => $this->paginationMeta($result['total'], $limit, $offset, $page),
                'lang' => $lang,
            ];
            // Reflect the (transient) filter back without persisting anything.
            if (null !== $country) {
                $payload['country'] = strtoupper($country);
            } else {
                $payload['region'] = $region;
                $payload['includeNational'] = $includeNational;
            }

            return json_encode($payload, \JSON_UNESCAPED_UNICODE | \JSON_UNESCAPED_SLASHES);
        });

        return JsonResponse::fromJsonString($json);
    }

    private function locale(Request $request): string
    {
        $lang = (string) $request->query->get('lang', 'nl');

        return \in_array($lang, self::SUPPORTED_LOCALES, true) ? $lang : 'nl';
    }

    private function serialize(array $payload): string
    {
        return $this->serializer->serialize($payload, 'json', ['groups' => ['article:read']]);
    }

    /**
     * @param array{items: array, total: int} $result
     *
     * @return array{items: array, pagination: array<string, int>}
     */
    private function buildPayload(array $result, int $limit, int $offset, int $page): array
    {
        return [
            'items' => $result['items'],
            'pagination' => $this->paginationMeta($result['total'], $limit, $offset, $page),
        ];
    }

    /**
     * @return array<string, int>
     */
    private function paginationMeta(int $total, int $limit, int $offset, int $page): array
    {
        return [
            'total' => $total,
            'limit' => $limit,
            'offset' => $offset,
            'page' => $page,
            'pages' => (int) ceil($total / $limit),
        ];
    }

    /**
     * @return array{0: int, 1: int, 2: int} [limit, offset, page]
     */
    private function pagination(Request $request): array
    {
        $limit = $request->query->getInt('limit', self::DEFAULT_LIMIT);
        $limit = max(1, min($limit, self::MAX_LIMIT));

        if ($request->query->has('offset')) {
            $offset = max(0, $request->query->getInt('offset'));
            $page = (int) floor($offset / $limit) + 1;
        } else {
            $page = max(1, $request->query->getInt('page', 1));
            $offset = ($page - 1) * $limit;
        }

        return [$limit, $offset, $page];
    }

    /**
     * @param array<int, string|int> $parts
     */
    private function key(string $prefix, array $parts): string
    {
        return $prefix.'.'.hash('xxh128', implode('|', $parts));
    }

    private function nullableString(?string $value): ?string
    {
        $value = null !== $value ? trim($value) : '';

        return '' !== $value ? $value : null;
    }
}
