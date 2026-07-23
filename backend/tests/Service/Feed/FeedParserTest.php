<?php

namespace App\Tests\Service\Feed;

use App\Service\Feed\FeedParseException;
use App\Service\Feed\FeedParser;
use PHPUnit\Framework\TestCase;

class FeedParserTest extends TestCase
{
    private FeedParser $parser;

    protected function setUp(): void
    {
        $this->parser = new FeedParser();
    }

    private function fixture(string $name): string
    {
        return file_get_contents(__DIR__.'/../../fixtures/'.$name);
    }

    public function testParsesRss2Feed(): void
    {
        $items = $this->parser->parse($this->fixture('rss2.xml'));

        self::assertCount(3, $items);

        // Entities decoded, HTML stripped from the summary.
        self::assertSame('Eerste artikel over & techniek', $items[0]->title);
        self::assertSame('https://example.com/artikel-1', $items[0]->url);
        self::assertSame('Een korte samenvatting van het artikel.', $items[0]->summary);
        self::assertSame('https://example.com/img/1.jpg', $items[0]->imageUrl);
        self::assertInstanceOf(\DateTimeImmutable::class, $items[0]->publishedAt);
        self::assertSame('2026-07-22', $items[0]->publishedAt->format('Y-m-d'));

        // Image from <enclosure>.
        self::assertSame('https://example.com/img/2.jpg', $items[1]->imageUrl);

        // Image scraped from content:encoded <img>, date from dc:date.
        self::assertSame('https://example.com/img/3.jpg', $items[2]->imageUrl);
        self::assertSame('2026-07-20', $items[2]->publishedAt->format('Y-m-d'));
    }

    public function testParsesAtomFeed(): void
    {
        $items = $this->parser->parse($this->fixture('atom.xml'));

        self::assertCount(2, $items);

        // Prefers rel="alternate" over other links.
        self::assertSame('Atom artikel een', $items[0]->title);
        self::assertSame('https://atom.example.com/a1', $items[0]->url);
        self::assertSame('Samenvatting van het eerste Atom-artikel.', $items[0]->summary);
        self::assertSame('https://atom.example.com/img/a1.jpg', $items[0]->imageUrl);
        self::assertSame('2026-07-22', $items[0]->publishedAt->format('Y-m-d'));

        // Image scraped from escaped HTML content, falls back to <updated> date.
        self::assertSame('https://atom.example.com/a2', $items[1]->url);
        self::assertSame('https://atom.example.com/img/a2.jpg', $items[1]->imageUrl);
        self::assertSame('2026-07-21', $items[1]->publishedAt->format('Y-m-d'));
    }

    public function testToleratesStrayAmpersands(): void
    {
        $xml = <<<XML
            <?xml version="1.0" encoding="UTF-8"?>
            <rss version="2.0"><channel>
              <item>
                <title>Prijzen bij AT&T & andere providers</title>
                <link>https://example.com/at-t</link>
                <pubDate>Wed, 22 Jul 2026 09:30:00 +0200</pubDate>
              </item>
            </channel></rss>
            XML;

        $items = $this->parser->parse($xml);

        self::assertCount(1, $items);
        self::assertSame('Prijzen bij AT&T & andere providers', $items[0]->title);
    }

    public function testThrowsOnMalformedXml(): void
    {
        $this->expectException(FeedParseException::class);
        $this->parser->parse('<rss><channel><item>broken');
    }

    public function testThrowsOnEmptyBody(): void
    {
        $this->expectException(FeedParseException::class);
        $this->parser->parse('   ');
    }

    public function testThrowsOnUnsupportedRoot(): void
    {
        $this->expectException(FeedParseException::class);
        $this->parser->parse('<html><body>not a feed</body></html>');
    }
}
