<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\BookingSnackRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: BookingSnackRepository::class)]
#[ORM\UniqueConstraint(name: 'uniq_booking_snack_item', columns: ['booking_id', 'snack_id'])]
class BookingSnack
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'bookingSnacks')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Booking $booking = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'RESTRICT')]
    private ?Snack $snack = null;

    #[ORM\Column(length: 100)]
    private ?string $snackName = null;

    #[ORM\Column]
    private ?int $quantity = null;

    #[ORM\Column]
    private ?int $unitPrice = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getBooking(): ?Booking
    {
        return $this->booking;
    }

    public function setBooking(?Booking $booking): static
    {
        $this->booking = $booking;

        return $this;
    }

    public function getSnack(): ?Snack
    {
        return $this->snack;
    }

    public function setSnack(?Snack $snack): static
    {
        $this->snack = $snack;

        return $this;
    }

    public function getSnackName(): ?string
    {
        return $this->snackName;
    }

    public function setSnackName(string $snackName): static
    {
        $this->snackName = $snackName;

        return $this;
    }

    public function getQuantity(): ?int
    {
        return $this->quantity;
    }

    public function setQuantity(int $quantity): static
    {
        $this->quantity = $quantity;

        return $this;
    }

    public function getUnitPrice(): ?int
    {
        return $this->unitPrice;
    }

    public function setUnitPrice(int $unitPrice): static
    {
        $this->unitPrice = $unitPrice;

        return $this;
    }
}
