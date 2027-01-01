<?php

declare(strict_types=1);

namespace App\Controller;

use App\Repository\LocationRepository;
use App\Repository\MovieRepository;
use App\Repository\ScreeningRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home', methods: ['GET'])]
    public function index(
        ScreeningRepository $screeningRepository,
        MovieRepository $movieRepository,
        LocationRepository $locationRepository,
    ): Response {
        return $this->render('home/index.html.twig', [
            'upcomingScreenings' => $screeningRepository->findUpcomingScreenings(4),
            'featuredMovies' => $movieRepository->findRandomActiveMovies(3),
            'locations' => $locationRepository->findActiveOrderedByNextScreening(3),
        ]);
    }
}
