<?php

namespace App\Service\Feed;

final readonly class ImportResult
{
    public function __construct(
        public string $sourceName,
        public int $new,
        public int $skipped,
    ) {
    }
}
