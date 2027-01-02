<?php

declare(strict_types=1);

namespace App\Service;

use Cloudinary\Cloudinary;
use Cloudinary\Transformation\Format;
use Cloudinary\Transformation\Quality;
use Cloudinary\Transformation\Resize;

final readonly class CloudinaryUrlGenerator
{
    public function __construct(
        private Cloudinary $cloudinary,
    ) {
    }

    public function getPosterUrl(?string $publicId, int $width = 500): ?string
    {
        if ($publicId === null || trim($publicId) === '') {
            return null;
        }

        return (string) $this->cloudinary
            ->image(trim($publicId))
            ->resize(Resize::scale()->width($width))
            ->delivery(Quality::auto())
            ->delivery(Format::auto())
            ->toUrl();
    }
}
