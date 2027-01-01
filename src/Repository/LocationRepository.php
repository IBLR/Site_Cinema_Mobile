<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Location;
use App\Enum\ScreeningStatus;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Location>
 */
class LocationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Location::class);
    }

    /**
     * Finds active locations ordered by their next scheduled screening date.
     *
     * @return Location[]
     */
    public function findActiveOrderedByNextScreening(?int $limit = 3): array
    {
        $queryBuilder = $this->createQueryBuilder('location')
            ->leftJoin(
                'location.screenings',
                'screening',
                'WITH',
                'screening.status = :status AND screening.dateTime >= :now'
            )
            ->andWhere('location.isActive = :active')
            ->setParameter('status', ScreeningStatus::Scheduled)
            ->setParameter('now', new \DateTimeImmutable())
            ->setParameter('active', true)
            ->groupBy('location.id')
            ->orderBy('CASE WHEN MIN(screening.dateTime) IS NULL THEN 1 ELSE 0 END', 'ASC')
            ->addOrderBy('MIN(screening.dateTime)', 'ASC')
            ->addOrderBy('location.city', 'ASC');

        if ($limit !== null) {
            $queryBuilder->setMaxResults($limit);
        }

        return $queryBuilder->getQuery()->getResult();
    }
}
