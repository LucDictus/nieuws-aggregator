<?php

namespace App\Repository;

use App\Entity\Source;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Source>
 */
class SourceRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Source::class);
    }

    /**
     * @return Source[]
     */
    public function findActive(): array
    {
        return $this->findBy(['active' => true], ['name' => 'ASC']);
    }

    public function findOneByFeedUrl(string $feedUrl): ?Source
    {
        return $this->findOneBy(['feedUrl' => $feedUrl]);
    }

    /**
     * Distinct, non-null region slugs across all sources — powers the
     * frontend region dropdown. Region belongs to the source, not the user.
     *
     * @return string[]
     */
    public function findDistinctRegions(): array
    {
        $rows = $this->createQueryBuilder('s')
            ->select('DISTINCT s.region AS region')
            ->where('s.region IS NOT NULL')
            ->andWhere('s.active = true')
            ->orderBy('s.region', 'ASC')
            ->getQuery()
            ->getScalarResult();

        return array_map(static fn (array $r): string => (string) $r['region'], $rows);
    }
}
