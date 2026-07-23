<?php

namespace App\Service\Feed;

/**
 * Thrown when a feed body cannot be parsed (empty, malformed or unsupported XML).
 */
class FeedParseException extends \RuntimeException
{
}
