<?php

namespace App\DataFixtures;

use App\Entity\Article;
use App\Entity\Category;
use App\Entity\Source;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

/**
 * Seed data: categories, real RSS sources (national + one regional), and a
 * couple of manual test articles to verify the data model end to end.
 *
 * Feed URLs are real, public Dutch feeds spread across categories. One source
 * (AT5) carries a region so the privacy-friendly local filter has data.
 */
class AppFixtures extends Fixture
{
    /** @var array<string, array{name: string}> */
    private const CATEGORIES = [
        'algemeen' => ['name' => 'Algemeen'],
        'buitenland' => ['name' => 'Buitenland'],
        'financien' => ['name' => 'Financiën'],
        'sport' => ['name' => 'Sport'],
        'tech' => ['name' => 'Tech'],
    ];

    /**
     * @var array<int, array{name: string, feedUrl: string, category: ?string, region: ?string, country?: string, language?: string}>
     *
     * country/language default to NL/nl. Foreign sources have no category, so
     * their (untranslated) articles never appear in the Dutch category feeds —
     * they surface only via the country-based local endpoint, translated.
     */
    private const SOURCES = [
        // National NL sources (no region).
        ['name' => 'NOS Nieuws', 'feedUrl' => 'https://feeds.nos.nl/nosnieuwsalgemeen', 'category' => 'algemeen', 'region' => null],
        ['name' => 'NOS Buitenland', 'feedUrl' => 'https://feeds.nos.nl/nosnieuwsbuitenland', 'category' => 'buitenland', 'region' => null],
        ['name' => 'NOS Sport', 'feedUrl' => 'https://feeds.nos.nl/nossportalgemeen', 'category' => 'sport', 'region' => null],
        ['name' => 'NOS Economie', 'feedUrl' => 'https://feeds.nos.nl/nosnieuwseconomie', 'category' => 'financien', 'region' => null],
        ['name' => 'Tweakers', 'feedUrl' => 'https://feeds.feedburner.com/tweakers/mixed', 'category' => 'tech', 'region' => null],
        // Regional NL sources (carry a coarse region for the privacy-friendly local filter).
        ['name' => 'Omroep Brabant', 'feedUrl' => 'https://www.omroepbrabant.nl/rss', 'category' => 'algemeen', 'region' => 'noord-brabant'],
        ['name' => 'Omroep Gelderland', 'feedUrl' => 'https://www.omroepgelderland.nl/rss', 'category' => 'algemeen', 'region' => 'gelderland'],
        ['name' => 'RTV Noord', 'feedUrl' => 'https://www.rtvnoord.nl/rss', 'category' => 'algemeen', 'region' => 'groningen'],
        ['name' => 'RTV Oost', 'feedUrl' => 'https://www.rtvoost.nl/rss', 'category' => 'algemeen', 'region' => 'overijssel'],
        // Foreign national sources (per country + language). Translated at import.
        ['name' => 'ANSA', 'feedUrl' => 'https://www.ansa.it/sito/ansait_rss.xml', 'category' => null, 'region' => null, 'country' => 'IT', 'language' => 'it'],
        ['name' => 'Le Monde', 'feedUrl' => 'https://www.lemonde.fr/rss/une.xml', 'category' => null, 'region' => null, 'country' => 'FR', 'language' => 'fr'],
        ['name' => 'Tagesschau', 'feedUrl' => 'https://www.tagesschau.de/xml/rss2/', 'category' => null, 'region' => null, 'country' => 'DE', 'language' => 'de'],
        ['name' => 'El País', 'feedUrl' => 'https://feeds.elpais.com/mrss-s/pages/ep/site/elpais.com/portada', 'category' => null, 'region' => null, 'country' => 'ES', 'language' => 'es'],
        ['name' => 'BBC News', 'feedUrl' => 'https://feeds.bbci.co.uk/news/rss.xml', 'category' => null, 'region' => null, 'country' => 'GB', 'language' => 'en'],
        ['name' => 'NPR', 'feedUrl' => 'https://feeds.npr.org/1001/rss.xml', 'category' => null, 'region' => null, 'country' => 'US', 'language' => 'en'],
    ];

    public function load(ObjectManager $manager): void
    {
        /** @var array<string, Category> $categories */
        $categories = [];
        foreach (self::CATEGORIES as $slug => $data) {
            $category = new Category($data['name'], $slug);
            $manager->persist($category);
            $categories[$slug] = $category;
        }

        /** @var array<string, Source> $sources */
        $sources = [];
        foreach (self::SOURCES as $data) {
            $source = new Source($data['name'], $data['feedUrl']);
            $source->setCategory(null !== $data['category'] ? $categories[$data['category']] : null);
            $source->setRegion($data['region']);
            $source->setCountry($data['country'] ?? 'NL');
            $source->setLanguage($data['language'] ?? 'nl');
            $manager->persist($source);
            $sources[$data['name']] = $source;
        }

        // Manual test articles — proves the model works before any feed import.
        $manager->persist($this->manualArticle(
            $sources['NOS Nieuws'],
            $categories['algemeen'],
            'Handmatig testartikel: datamodel werkt',
            'https://example.com/test/datamodel-werkt',
            'Een handmatig ingevoegd artikel om te bevestigen dat titel, bron, categorie en datum correct worden opgeslagen.',
            '2026-07-22T09:00:00+02:00',
        ));
        $manager->persist($this->manualArticle(
            $sources['Omroep Brabant'],
            $categories['algemeen'],
            'Handmatig testartikel: regionale bron',
            'https://example.com/test/regionale-bron',
            'Een regionaal testartikel gekoppeld aan een bron met regio noord-brabant (voor de lokale-nieuwsfilter).',
            '2026-07-22T08:00:00+02:00',
        ));

        $manager->flush();
    }

    private function manualArticle(
        Source $source,
        Category $category,
        string $title,
        string $url,
        string $summary,
        string $publishedAt,
    ): Article {
        $article = new Article();
        $article
            ->setTitle($title)
            ->setUrl($url)
            ->setSummary($summary)
            ->setSource($source)
            ->setCategory($category)
            ->setPublishedAt(new \DateTimeImmutable($publishedAt));

        return $article;
    }
}
