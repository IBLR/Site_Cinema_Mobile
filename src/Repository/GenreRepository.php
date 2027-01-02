<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Genre;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Genre>
 */
class GenreRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Genre::class);
    }

    /**
     * Finds genres associated with at least one active movie, ordered alphabetically.
     *
     * @return Genre[]
     */
    public function findAllWithActiveMovies(): array
    {
        return $this->createQueryBuilder('genre')
            ->innerJoin('genre.movies', 'movie')
            ->andWhere('movie.isActive = :active')
            ->setParameter('active', true)
            ->groupBy('genre.id')
            ->orderBy('genre.name', 'ASC')
            ->getQuery()
            ->getResult();
    }
}
