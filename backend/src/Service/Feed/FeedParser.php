<?php

namespace App\Service\Feed;

/**
 * Parses raw feed XML into normalized {@see ParsedFeedItem}s.
 *
 * Handles both RSS 2.0 (<rss><channel><item>) and Atom (<feed><entry>),
 * including the common Media RSS (media:*) and content:encoded extensions
 * used to carry article images.
 */
class FeedParser
{
    private const NS_MEDIA = 'http://search.yahoo.com/mrss/';
    private const NS_CONTENT = 'http://purl.org/rss/1.0/modules/content/';

    /**
     * @return ParsedFeedItem[]
     *
     * @throws FeedParseException when the payload is not well-formed XML
     */
    public function parse(string $xml): array
    {
        $xml = trim($xml);
        if ('' === $xml) {
            throw new FeedParseException('Empty feed body.');
        }

        // Escape stray ampersands (a very common real-feed bug, e.g. "AT&T")
        // that would otherwise trip "xmlParseEntityRef: no name". Only bare
        // ampersands not already part of a valid entity are touched.
        $xml = preg_replace('/&(?!(?:[a-zA-Z][a-zA-Z0-9]*|#\d+|#x[0-9a-fA-F]+);)/', '&amp;', $xml) ?? $xml;

        $previous = libxml_use_internal_errors(true);
        libxml_clear_errors();
        $root = simplexml_load_string($xml, \SimpleXMLElement::class, LIBXML_NOCDATA | LIBXML_NONET);
        $errors = libxml_get_errors();
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        if (false === $root) {
            $detail = $errors[0]->message ?? 'unknown parse error';
            throw new FeedParseException('Malformed XML: '.trim($detail));
        }

        $name = strtolower($root->getName());

        return match ($name) {
            'feed' => $this->parseAtom($root),
            'rss', 'rdf' => $this->parseRss($root),
            default => throw new FeedParseException(sprintf('Unsupported feed root <%s>.', $root->getName())),
        };
    }

    /**
     * @return ParsedFeedItem[]
     */
    private function parseRss(\SimpleXMLElement $root): array
    {
        // RSS 2.0 nests items under <channel>; RDF/RSS 1.0 keeps them at root.
        $items = isset($root->channel) ? $root->channel->item : $root->item;
        $result = [];

        foreach ($items ?? [] as $item) {
            $link = $this->firstNonEmpty([(string) $item->link, (string) $item->guid]);
            if ('' === $link) {
                continue;
            }

            $summary = $this->cleanText((string) $item->description);
            $content = (string) $item->children(self::NS_CONTENT)->encoded;

            $result[] = new ParsedFeedItem(
                title: $this->cleanText((string) $item->title),
                url: trim($link),
                summary: '' !== $summary ? $summary : null,
                publishedAt: $this->parseDate((string) $item->pubDate ?: (string) $item->children('dc', true)->date),
                imageUrl: $this->extractImage($item, $content ?: (string) $item->description),
            );
        }

        return $result;
    }

    /**
     * @return ParsedFeedItem[]
     */
    private function parseAtom(\SimpleXMLElement $root): array
    {
        $result = [];

        foreach ($root->entry ?? [] as $entry) {
            $link = $this->atomLink($entry);
            if ('' === $link) {
                continue;
            }

            $summary = $this->cleanText((string) $entry->summary);
            $content = (string) $entry->content;

            $result[] = new ParsedFeedItem(
                title: $this->cleanText((string) $entry->title),
                url: trim($link),
                summary: '' !== $summary ? $summary : ($this->cleanText($content) ?: null),
                publishedAt: $this->parseDate((string) $entry->published ?: (string) $entry->updated),
                imageUrl: $this->extractImage($entry, $content),
            );
        }

        return $result;
    }

    /**
     * Prefer the alternate (article) link, fall back to the first link.
     */
    private function atomLink(\SimpleXMLElement $entry): string
    {
        $fallback = '';
        foreach ($entry->link as $link) {
            $href = (string) $link['href'];
            if ('' === $href) {
                continue;
            }
            $rel = (string) $link['rel'];
            if ('' === $rel || 'alternate' === $rel) {
                return $href;
            }
            if ('' === $fallback && 'enclosure' !== $rel) {
                $fallback = $href;
            }
        }

        return $fallback;
    }

    /**
     * Try, in order: media:thumbnail, media:content, enclosure, first <img> in HTML.
     */
    private function extractImage(\SimpleXMLElement $node, string $html): ?string
    {
        $media = $node->children(self::NS_MEDIA);

        foreach (['thumbnail', 'content'] as $tag) {
            foreach ($media->{$tag} ?? [] as $el) {
                // The `url` attribute is un-namespaced even on a media:* element,
                // so it must be read via attributes() (null namespace).
                $url = (string) $el->attributes()->url;
                if ('' !== $url) {
                    return $url;
                }
            }
        }

        foreach ($node->enclosure ?? [] as $enclosure) {
            $type = (string) $enclosure['type'];
            $url = (string) $enclosure['url'];
            if ('' !== $url && ('' === $type || str_starts_with($type, 'image/'))) {
                return $url;
            }
        }

        // Atom enclosure links.
        foreach ($node->link ?? [] as $link) {
            if ('enclosure' === (string) $link['rel'] && str_starts_with((string) $link['type'], 'image/')) {
                $url = (string) $link['href'];
                if ('' !== $url) {
                    return $url;
                }
            }
        }

        if ('' !== $html && preg_match('/<img[^>]+src=["\']([^"\']+)["\']/i', $html, $m)) {
            return html_entity_decode($m[1], ENT_QUOTES | ENT_HTML5);
        }

        return null;
    }

    private function parseDate(string $raw): ?\DateTimeImmutable
    {
        $raw = trim($raw);
        if ('' === $raw) {
            return null;
        }

        try {
            return new \DateTimeImmutable($raw);
        } catch (\Exception) {
            return null;
        }
    }

    private function cleanText(string $value): string
    {
        $value = html_entity_decode(strip_tags($value), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim(preg_replace('/\s+/u', ' ', $value) ?? $value);
    }

    /**
     * @param string[] $candidates
     */
    private function firstNonEmpty(array $candidates): string
    {
        foreach ($candidates as $candidate) {
            if ('' !== trim($candidate)) {
                return $candidate;
            }
        }

        return '';
    }
}
