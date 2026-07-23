<?php

namespace App\Controller;

use App\Repository\CategoryRepository;
use App\Repository\SourceRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Cache\ItemInterface;
use Symfony\Contracts\Cache\TagAwareCacheInterface;

#[Route('/api')]
class CategoryController extends AbstractController
{
    private const TTL = 300;

    public function __construct(
        private readonly TagAwareCacheInterface $appArticlesCache,
    ) {
    }

    /**
     * GET /api/categories — available categories with article counts.
     */
    #[Route('/categories', name: 'api_categories', methods: ['GET'])]
    public function list(CategoryRepository $categories): JsonResponse
    {
        // Counts depend on articles, so this is invalidated on refresh too.
        $items = $this->appArticlesCache->get('categories', function (ItemInterface $item) use ($categories) {
            $item->expiresAfter(self::TTL);
            $item->tag('articles');

            return $categories->findAllWithCounts();
        });

        return $this->json(['items' => $items]);
    }

    /**
     * GET /api/regions — distinct region slugs across sources, for the local
     * news dropdown. Regions describe sources, never users.
     */
    #[Route('/regions', name: 'api_regions', methods: ['GET'])]
    public function regions(SourceRepository $sources): JsonResponse
    {
        $items = $this->appArticlesCache->get('regions', function (ItemInterface $item) use ($sources) {
            $item->expiresAfter(self::TTL);
            $item->tag('articles');

            return $sources->findDistinctRegions();
        });

        return $this->json(['items' => $items]);
    }

    /**
     * GET /api/languages — supported display languages for translated articles.
     */
    #[Route('/languages', name: 'api_languages', methods: ['GET'])]
    public function languages(): JsonResponse
    {
        return $this->json([
            'items' => [
                ['code' => 'nl', 'name' => 'Nederlands'],
                ['code' => 'en', 'name' => 'English'],
            ],
        ]);
    }
}
