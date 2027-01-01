<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Movie;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Movie>
 */
class MovieRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Movie::class);
    }

    /**
     * Finds random active movies with their genres preloaded.
     *
     * @return Movie[]
     */
    public function findRandomActiveMovies(int $limit = 3): array
    {
        $movies = $this->createQueryBuilder('movie')
            ->leftJoin('movie.genres', 'genre')
            ->addSelect('genre')
            ->andWhere('movie.isActive = :active')
            ->setParameter('active', true)
            ->getQuery()
            ->getResult();

        shuffle($movies);

        return array_slice($movies, 0, $limit);
    }
}
