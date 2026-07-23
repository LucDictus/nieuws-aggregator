<?php

namespace App\Repository;

use App\Entity\Article;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Article>
 */
class ArticleRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Article::class);
    }

    public function existsByUrl(string $url): bool
    {
        return (int) $this->createQueryBuilder('a')
            ->select('COUNT(a.id)')
            ->where('a.url = :url')
            ->setParameter('url', $url)
            ->getQuery()
            ->getSingleScalarResult() > 0;
    }

    /**
     * Paginated, filtered article list — newest first.
     *
     * @return array{items: Article[], total: int}
     */
    public function findFiltered(?string $categorySlug, ?int $sourceId, int $limit, int $offset): array
    {
        $qb = $this->baseListQuery();

        if (null !== $categorySlug) {
            $qb->andWhere('c.slug = :slug')->setParameter('slug', $categorySlug);
        }
        if (null !== $sourceId) {
            $qb->andWhere('s.id = :sourceId')->setParameter('sourceId', $sourceId);
        }

        return $this->paginate($qb, $limit, $offset);
    }

    /**
     * Privacy-friendly local news: articles from sources in the given region,
     * optionally supplemented with national sources (region IS NULL).
     * The region arrives only as a request parameter — it is never persisted.
     *
     * @return array{items: Article[], total: int}
     */
    public function findLocal(string $region, bool $includeNational, int $limit, int $offset): array
    {
        $qb = $this->baseListQuery();

        if ($includeNational) {
            $qb->andWhere('s.region = :region OR s.region IS NULL')
                ->setParameter('region', $region);
        } else {
            $qb->andWhere('s.region = :region')
                ->setParameter('region', $region);
        }

        return $this->paginate($qb, $limit, $offset);
    }

    /**
     * Local news from foreign sources of a given country (e.g. "IT").
     * Translations are eagerly joined so the presenter avoids N+1 queries.
     *
     * @return array{items: Article[], total: int}
     */
    public function findByCountry(string $country, int $limit, int $offset): array
    {
        $qb = $this->createQueryBuilder('a')
            ->addSelect('s', 'c', 't')
            ->innerJoin('a.source', 's')
            ->leftJoin('a.category', 'c')
            ->leftJoin('a.translations', 't')
            ->where('s.country = :country')
            ->setParameter('country', $country)
            ->orderBy('a.publishedAt', 'DESC')
            ->addOrderBy('a.id', 'DESC');

        return $this->paginate($qb, $limit, $offset, fetchJoinCollection: true);
    }

    private function baseListQuery(): QueryBuilder
    {
        return $this->createQueryBuilder('a')
            ->addSelect('c', 's')
            ->innerJoin('a.source', 's')
            ->leftJoin('a.category', 'c')
            ->orderBy('a.publishedAt', 'DESC')
            ->addOrderBy('a.id', 'DESC');
    }

    /**
     * @return array{items: Article[], total: int}
     */
    private function paginate(QueryBuilder $qb, int $limit, int $offset, bool $fetchJoinCollection = false): array
    {
        $qb->setFirstResult($offset)->setMaxResults($limit);

        $paginator = new Paginator($qb, fetchJoinCollection: $fetchJoinCollection);

        return [
            'items' => iterator_to_array($paginator),
            'total' => \count($paginator),
        ];
    }
}
