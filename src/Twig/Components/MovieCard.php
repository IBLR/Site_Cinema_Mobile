<?php

declare(strict_types=1);

namespace App\Twig\Components;

use App\Entity\Movie;
use App\Service\CloudinaryUrlGenerator;
use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;

#[AsTwigComponent]
final class MovieCard
{
    public Movie $movie;

    public function __construct(
        private readonly CloudinaryUrlGenerator $cloudinaryUrlGenerator,
    ) {
    }

    public function getPosterUrl(): ?string
    {
        return $this->cloudinaryUrlGenerator->getPosterUrl($this->movie->getPosterPublicId());
    }

    public function getFormattedDuration(): ?string
    {
        $minutes = $this->movie->getDurationMinutes();

        if ($minutes === null) {
            return null;
        }

        $hours = intdiv($minutes, 60);
        $remainingMinutes = $minutes % 60;

        if ($hours === 0) {
            return sprintf('%d min', $remainingMinutes);
        }

        return sprintf('%dh%02d', $hours, $remainingMinutes);
    }
}
