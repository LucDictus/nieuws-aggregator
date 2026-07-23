<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

/**
 * A translated title/summary of an Article in a specific display locale.
 * Produced once at import time for foreign-language articles.
 */
#[ORM\Entity]
#[ORM\Table(name: 'article_translation')]
#[ORM\UniqueConstraint(name: 'uniq_article_locale', columns: ['article_id', 'locale'])]
class ArticleTranslation
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Article::class, inversedBy: 'translations')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Article $article;

    #[ORM\Column(length: 2)]
    private string $locale;

    #[ORM\Column(length: 500)]
    private string $title;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $summary = null;

    public function __construct(Article $article, string $locale, string $title, ?string $summary)
    {
        $this->article = $article;
        $this->locale = $locale;
        $this->title = $title;
        $this->summary = $summary;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getArticle(): Article
    {
        return $this->article;
    }

    public function getLocale(): string
    {
        return $this->locale;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function getSummary(): ?string
    {
        return $this->summary;
    }
}
