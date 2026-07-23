<?php

namespace App\Service\Feed;

/**
 * A single normalized feed entry, independent of the underlying feed format
 * (RSS 2.0 or Atom). Produced by {@see FeedParser}, consumed by {@see FeedImporter}.
 */
final readonly class ParsedFeedItem
{
    public function __construct(
        public string $title,
        public string $url,
        public ?string $summary,
        public ?\DateTimeImmutable $publishedAt,
        public ?string $imageUrl,
    ) {
    }
}
