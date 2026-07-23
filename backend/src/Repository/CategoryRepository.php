<?php

namespace App\Repository;

use App\Entity\Category;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Category>
 */
class CategoryRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Category::class);
    }

    public function findOneBySlug(string $slug): ?Category
    {
        return $this->findOneBy(['slug' => $slug]);
    }

    /**
     * Categories that have at least one article, with the article count.
     *
     * @return array<int, array{name: string, slug: string, articleCount: int}>
     */
    public function findAllWithCounts(): array
    {
        $rows = $this->createQueryBuilder('c')
            ->select('c.name AS name', 'c.slug AS slug', 'COUNT(a.id) AS articleCount')
            ->leftJoin('App\Entity\Article', 'a', 'WITH', 'a.category = c')
            ->groupBy('c.id')
            ->orderBy('c.name', 'ASC')
            ->getQuery()
            ->getArrayResult();

        return array_map(static fn (array $r): array => [
            'name' => $r['name'],
            'slug' => $r['slug'],
            'articleCount' => (int) $r['articleCount'],
        ], $rows);
    }
}
