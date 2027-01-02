<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Location;
use App\Entity\Movie;
use App\Entity\Screening;
use App\Enum\BookingStatus;
use App\Enum\ScreeningStatus;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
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
        return $this->createUpcomingBaseQueryBuilder()
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * Finds all upcoming scheduled screenings, optionally filtered by an active location.
     *
     * @return Screening[]
     */
    public function findAllUpcoming(?Location $location = null): array
    {
        $qb = $this->createUpcomingBaseQueryBuilder();

        if ($location !== null) {
            $qb->andWhere('screening.location = :location')
                ->setParameter('location', $location);
        }

        return $qb->getQuery()->getResult();
    }

    /**
     * Finds upcoming scheduled screenings for a specific active movie.
     *
     * @return Screening[]
     */
    public function findUpcomingByMovie(Movie $movie): array
    {
        return $this->createQueryBuilder('screening')
            ->innerJoin('screening.location', 'location')
            ->addSelect('location')
            ->leftJoin(
                'screening.bookings',
                'booking',
                'WITH',
                'booking.status IN (:activeBookingStatuses)'
            )
            ->addSelect('booking')
            ->leftJoin('booking.bookingTickets', 'bookingTicket')
            ->addSelect('bookingTicket')
            ->andWhere('screening.movie = :movie')
            ->andWhere('screening.status = :status')
            ->andWhere('screening.dateTime >= :now')
            ->andWhere('location.isActive = :active')
            ->setParameter('movie', $movie)
            ->setParameter('status', ScreeningStatus::Scheduled)
            ->setParameter('now', new \DateTimeImmutable())
            ->setParameter('active', true)
            ->setParameter('activeBookingStatuses', [BookingStatus::Pending, BookingStatus::Paid])
            ->orderBy('screening.dateTime', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Builds the base QueryBuilder for scheduled upcoming screenings with preloaded
     * active movie and location entities, ordered chronologically.
     */
    private function createUpcomingBaseQueryBuilder(): QueryBuilder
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
            ->orderBy('screening.dateTime', 'ASC');
    }
}
