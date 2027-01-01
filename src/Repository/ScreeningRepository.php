<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Screening;
use App\Enum\ScreeningStatus;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Screening>
 */
class ScreeningRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Screening::class);
    }

    /**
     * Finds upcoming scheduled screenings with preloaded movie and location entities.
     *
     * @return Screening[]
     */
    public function findUpcomingScreenings(int $limit = 4): array
    {
        return $this->createQueryBuilder('screening')
            ->innerJoin('screening.movie', 'movie')
            ->addSelect('movie')
            ->innerJoin('screening.location', 'location')
            ->addSelect('location')
            ->andWhere('screening.status = :status')
            ->andWhere('screening.dateTime >= :now')
            ->andWhere('movie.isActive = :active')
            ->andWhere('location.isActive = :active')
            ->setParameter('status', ScreeningStatus::Scheduled)
            ->setParameter('now', new \DateTimeImmutable())
            ->setParameter('active', true)
            ->orderBy('screening.dateTime', 'ASC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }
}
