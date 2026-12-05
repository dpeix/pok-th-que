<?php

namespace App\Repository;

use App\Entity\VersionGroup;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<VersionGroup>
 */
class VersionGroupRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, VersionGroup::class);
    }

    /**
     * @return array<string, VersionGroup> version groups by slug, from the oldest games to the latest
     */
    public function findAllBySlug(): array
    {
        return $this->createQueryBuilder('g', 'g.slug')
            ->orderBy('g.sortOrder')
            ->getQuery()
            ->getResult();
    }
}
