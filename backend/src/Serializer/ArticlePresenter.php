<?php

namespace App\Serializer;

use App\Entity\Article;

/**
 * Turns an Article into a locale-aware array for the API. When a translation
 * exists for the requested locale it is used; otherwise the original text is
 * returned. Keeps the same shape as the group-serialized article plus
 * `originalLanguage` and `translated`.
 */
class ArticlePresenter
{
    /**
     * @return array<string, mixed>
     */
    public function present(Article $article, string $locale): array
    {
        $translation = $article->getTranslation($locale);
        $category = $article->getCategory();

        return [
            'id' => $article->getId(),
            'title' => $translation?->getTitle() ?? $article->getTitle(),
            'url' => $article->getUrl(),
            'summary' => null !== $translation ? $translation->getSummary() : $article->getSummary(),
            'sourceName' => $article->getSource()->getName(),
            'category' => null !== $category
                ? ['name' => $category->getName(), 'slug' => $category->getSlug()]
                : null,
            'publishedAt' => $article->getPublishedAt()->format(\DateTimeInterface::RFC3339),
            'imageUrl' => $article->getImageUrl(),
            'originalLanguage' => $article->getLanguage(),
            'translated' => null !== $translation,
        ];
    }
}
