<?php

declare(strict_types=1);

namespace App\Shared\Repository;

use App\Shared\Entity\OpsSnapshot;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<OpsSnapshot>
 */
class OpsSnapshotRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, OpsSnapshot::class);
    }

    /** @return list<string> */
    public function portfolios(): array
    {
        return $this->createQueryBuilder('s')
            ->select('DISTINCT s.portfolio')
            ->orderBy('s.portfolio', 'ASC')
            ->getQuery()
            ->getSingleColumnResult();
    }

    /**
     * The newest $limit snapshots of a portfolio, newest first, with their readings loaded.
     * Two queries, because a row limit on a fetch join would cut readings, not snapshots.
     *
     * @return list<OpsSnapshot>
     */
    public function recentForPortfolio(string $portfolio, int $limit): array
    {
        $ids = $this->createQueryBuilder('s')
            ->select('s.id')
            ->where('s.portfolio = :portfolio')
            ->setParameter('portfolio', $portfolio)
            ->orderBy('s.takenAt', 'DESC')
            ->addOrderBy('s.id', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getSingleColumnResult();

        if ([] === $ids) {
            return [];
        }

        return $this->createQueryBuilder('s')
            ->addSelect('r')
            ->leftJoin('s.readings', 'r')
            ->where('s.id IN (:ids)')
            ->setParameter('ids', $ids)
            ->orderBy('s.takenAt', 'DESC')
            ->addOrderBy('s.id', 'DESC')
            ->addOrderBy('r.position', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * The newest snapshot of each source in a portfolio, with readings loaded, ordered by source name.
     *
     * @return list<OpsSnapshot>
     */
    public function latestPerSource(string $portfolio): array
    {
        $sources = $this->createQueryBuilder('s')
            ->select('DISTINCT s.source')
            ->where('s.portfolio = :portfolio')
            ->setParameter('portfolio', $portfolio)
            ->getQuery()
            ->getSingleColumnResult();

        $ids = [];
        foreach ($sources as $source) {
            $id = $this->createQueryBuilder('s')
                ->select('s.id')
                ->where('s.portfolio = :portfolio')
                ->andWhere('s.source = :source')
                ->setParameter('portfolio', $portfolio)
                ->setParameter('source', $source)
                ->orderBy('s.takenAt', 'DESC')
                ->addOrderBy('s.id', 'DESC')
                ->setMaxResults(1)
                ->getQuery()
                ->getSingleColumnResult();
            if ([] !== $id) {
                $ids[] = $id[0];
            }
        }

        if ([] === $ids) {
            return [];
        }

        return $this->createQueryBuilder('s')
            ->addSelect('r')
            ->leftJoin('s.readings', 'r')
            ->where('s.id IN (:ids)')
            ->setParameter('ids', $ids)
            ->orderBy('s.source', 'ASC')
            ->addOrderBy('r.position', 'ASC')
            ->getQuery()
            ->getResult();
    }
}
