<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Genre;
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

    /**
     * Finds all active movies ordered alphabetically, optionally filtered by genre and title search.
     *
     * @return Movie[]
     */
    public function findActiveCatalog(?Genre $genre = null, ?string $search = null): array
    {
        $qb = $this->createQueryBuilder('movie')
            ->leftJoin('movie.genres', 'genre')
            ->addSelect('genre')
            ->andWhere('movie.isActive = :active')
            ->setParameter('active', true)
            ->orderBy('movie.title', 'ASC');

        if ($genre !== null) {
            $qb->innerJoin('movie.genres', 'filterGenre')
                ->andWhere('filterGenre = :genre')
                ->setParameter('genre', $genre);
        }

        if ($search !== null && trim($search) !== '') {
            $qb->andWhere('movie.title LIKE :search')
                ->setParameter('search', '%' . trim($search) . '%');
        }

        return $qb->getQuery()->getResult();
    }
}
