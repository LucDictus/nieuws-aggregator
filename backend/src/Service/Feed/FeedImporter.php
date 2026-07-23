<?php

namespace App\Service\Feed;

use App\Entity\Article;
use App\Entity\ArticleTranslation;
use App\Entity\Source;
use App\Repository\ArticleRepository;
use App\Service\Translation\Translator;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Fetches a Source's feed, parses it, and persists new Articles.
 * De-duplicates on the article URL so re-running is idempotent.
 */
class FeedImporter
{
    /** Display locales the app offers; foreign articles are translated into these. */
    private const DISPLAY_LOCALES = ['nl', 'en'];

    /** Cap items processed per run — bounds DB growth and translation cost. */
    private const MAX_ITEMS_PER_RUN = 50;

    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly FeedParser $parser,
        private readonly ArticleRepository $articleRepository,
        private readonly EntityManagerInterface $em,
        private readonly Translator $translator,
    ) {
    }

    /**
     * Import all items from a single source.
     *
     * @throws \Throwable on network failure or unparseable feed (caller decides how to handle)
     */
    public function import(Source $source): ImportResult
    {
        $response = $this->httpClient->request('GET', $source->getFeedUrl(), [
            'timeout' => 20,
            'max_duration' => 30,
            'headers' => ['User-Agent' => 'NieuwsAggregator/1.0 (+RSS reader)'],
        ]);

        $body = $response->getContent(); // throws on 4xx/5xx
        // Feeds are newest-first; only take the most recent items per run.
        $items = \array_slice($this->parser->parse($body), 0, self::MAX_ITEMS_PER_RUN);

        $new = 0;
        $skipped = 0;
        // De-dupe within this batch too (feeds occasionally repeat a link).
        $seenInBatch = [];

        foreach ($items as $item) {
            if ('' === $item->url || '' === $item->title) {
                ++$skipped;
                continue;
            }
            if (isset($seenInBatch[$item->url]) || $this->articleRepository->existsByUrl($item->url)) {
                ++$skipped;
                continue;
            }

            $seenInBatch[$item->url] = true;
            $article = $this->toArticle($item, $source);
            // Only foreign-language articles are translated (into nl/en).
            if ('nl' !== $source->getLanguage()) {
                $this->addTranslations($article, $source->getLanguage());
            }
            $this->em->persist($article);
            ++$new;
        }

        $source->setLastFetchedAt(new \DateTimeImmutable());
        $this->em->flush();

        return new ImportResult($source->getName(), $new, $skipped);
    }

    private function toArticle(ParsedFeedItem $item, Source $source): Article
    {
        $article = new Article();
        $article
            ->setTitle($this->truncate($item->title, 500))
            ->setUrl($this->truncate($item->url, 700))
            ->setSummary($item->summary)
            ->setSource($source)
            ->setCategory($source->getCategory())
            ->setPublishedAt($item->publishedAt ?? new \DateTimeImmutable())
            ->setImageUrl($item->imageUrl ? $this->truncate($item->imageUrl, 700) : null)
            ->setLanguage($source->getLanguage());

        return $article;
    }

    /**
     * Translate an article's title/summary into each display locale that differs
     * from its source language. Failures are skipped (original is shown instead).
     */
    private function addTranslations(Article $article, string $sourceLanguage): void
    {
        foreach (self::DISPLAY_LOCALES as $locale) {
            if ($locale === $sourceLanguage) {
                continue;
            }

            $title = $this->translator->translate($article->getTitle(), $sourceLanguage, $locale);
            if (null === $title) {
                continue; // No usable translation — fall back to the original.
            }

            $summary = null !== $article->getSummary()
                ? $this->translator->translate($article->getSummary(), $sourceLanguage, $locale)
                : null;

            $article->addTranslation(new ArticleTranslation(
                $article,
                $locale,
                $this->truncate($title, 500),
                $summary,
            ));
        }
    }

    private function truncate(string $value, int $max): string
    {
        return mb_strlen($value) > $max ? mb_substr($value, 0, $max) : $value;
    }
}
