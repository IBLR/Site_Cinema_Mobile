<?php

declare(strict_types=1);

namespace App\Controller;

use App\Repository\GenreRepository;
use App\Repository\MovieRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class ProgramController extends AbstractController
{
    #[Route('/programmation', name: 'app_program', methods: ['GET'])]
    public function index(
        Request $request,
        MovieRepository $movieRepository,
        GenreRepository $genreRepository,
    ): Response {
        $genreParam = $request->query->get('genre');
        $genreId = is_numeric($genreParam) ? (int) $genreParam : 0;
        $search = $request->query->getString('q');

        $selectedGenre = $genreId > 0 ? $genreRepository->find($genreId) : null;
        $movies = $movieRepository->findActiveCatalog($selectedGenre, $search);
        $genres = $genreRepository->findAllWithActiveMovies();

        return $this->render('program/index.html.twig', [
            'movies' => $movies,
            'genres' => $genres,
            'selectedGenre' => $selectedGenre,
            'search' => trim($search),
        ]);
    }
}
