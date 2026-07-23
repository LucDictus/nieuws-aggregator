<?php

namespace App\Tests\Entity;

use App\Entity\Article;
use App\Entity\ArticleTranslation;
use PHPUnit\Framework\TestCase;

class ArticleTranslationTest extends TestCase
{
    public function testReturnsTranslationForKnownLocale(): void
    {
        $article = (new Article())
            ->setTitle('La nuova legge')
            ->setSummary('Testo originale')
            ->setLanguage('it');
        $article->addTranslation(new ArticleTranslation($article, 'nl', 'De nieuwe wet', 'Vertaalde tekst'));

        $nl = $article->getTranslation('nl');
        self::assertNotNull($nl);
        self::assertSame('De nieuwe wet', $nl->getTitle());
        self::assertSame('Vertaalde tekst', $nl->getSummary());
    }

    public function testReturnsNullWhenLocaleMissing(): void
    {
        $article = (new Article())->setTitle('BBC headline')->setLanguage('en');
        $article->addTranslation(new ArticleTranslation($article, 'nl', 'BBC kop', null));

        // English original has no 'en' translation record — caller uses original.
        self::assertNull($article->getTranslation('en'));
        self::assertNotNull($article->getTranslation('nl'));
        self::assertNull($article->getTranslation('nl')->getSummary());
    }
}
