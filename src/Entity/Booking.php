<?php

declare(strict_types=1);

namespace App\Entity;

use App\Enum\BookingStatus;
use App\Repository\BookingRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: BookingRepository::class)]
#[ORM\Index(name: 'idx_booking_customer_email', columns: ['customer_email'])]
#[ORM\Index(name: 'idx_booking_status_expires', columns: ['status', 'expires_at'])]
#[ORM\Index(name: 'idx_booking_screening_status', columns: ['screening_id', 'status'])]
class Booking
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'bookings')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'RESTRICT')]
    private ?Screening $screening = null;

    #[ORM\ManyToOne(inversedBy: 'bookings')]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?User $user = null;

    #[ORM\Column(length: 50, unique: true)]
    private ?string $bookingReference = null;

    #[ORM\Column(length: 180)]
    private ?string $customerEmail = null;

    #[ORM\Column(length: 100)]
    private ?string $customerFirstName = null;

    #[ORM\Column(length: 100)]
    private ?string $customerLastName = null;

    #[ORM\Column(length: 20, enumType: BookingStatus::class)]
    private BookingStatus $status = BookingStatus::Pending;

    #[ORM\Column]
    private ?int $totalAmount = null;

    #[ORM\Column(length: 255, unique: true, nullable: true)]
    private ?string $stripeSessionId = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $expiresAt = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $paidAt = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $ticketSentAt = null;

    /**
     * @var Collection<int, BookingTicket>
     */
    #[ORM\OneToMany(targetEntity: BookingTicket::class, mappedBy: 'booking', orphanRemoval: true)]
    private Collection $bookingTickets;

    /**
     * @var Collection<int, BookingSnack>
     */
    #[ORM\OneToMany(targetEntity: BookingSnack::class, mappedBy: 'booking', orphanRemoval: true)]
    private Collection $bookingSnacks;

    public function __construct()
    {
        $this->bookingTickets = new ArrayCollection();
        $this->bookingSnacks = new ArrayCollection();
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getScreening(): ?Screening
    {
        return $this->screening;
    }

    public function setScreening(?Screening $screening): static
    {
        $this->screening = $screening;

        return $this;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function setUser(?User $user): static
    {
        $this->user = $user;

        return $this;
    }

    public function getBookingReference(): ?string
    {
        return $this->bookingReference;
    }

    public function setBookingReference(string $bookingReference): static
    {
        $this->bookingReference = $bookingReference;

        return $this;
    }

    public function getCustomerEmail(): ?string
    {
        return $this->customerEmail;
    }

    public function setCustomerEmail(string $customerEmail): static
    {
        $this->customerEmail = mb_strtolower(trim($customerEmail));

        return $this;
    }

    public function getCustomerFirstName(): ?string
    {
        return $this->customerFirstName;
    }

    public function setCustomerFirstName(string $customerFirstName): static
    {
        $this->customerFirstName = $customerFirstName;

        return $this;
    }

    public function getCustomerLastName(): ?string
    {
        return $this->customerLastName;
    }

    public function setCustomerLastName(string $customerLastName): static
    {
        $this->customerLastName = $customerLastName;

        return $this;
    }

    public function getStatus(): BookingStatus
    {
        return $this->status;
    }

    public function setStatus(BookingStatus $status): static
    {
        $this->status = $status;

        return $this;
    }

    public function getTotalAmount(): ?int
    {
        return $this->totalAmount;
    }

    public function setTotalAmount(int $totalAmount): static
    {
        $this->totalAmount = $totalAmount;

        return $this;
    }

    public function getStripeSessionId(): ?string
    {
        return $this->stripeSessionId;
    }

    public function setStripeSessionId(?string $stripeSessionId): static
    {
        $this->stripeSessionId = $stripeSessionId;

        return $this;
    }

    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTimeImmutable $createdAt): static
    {
        $this->createdAt = $createdAt;

        return $this;
    }

    public function getExpiresAt(): ?\DateTimeImmutable
    {
        return $this->expiresAt;
    }

    public function setExpiresAt(?\DateTimeImmutable $expiresAt): static
    {
        $this->expiresAt = $expiresAt;

        return $this;
    }

    public function getPaidAt(): ?\DateTimeImmutable
    {
        return $this->paidAt;
    }

    public function setPaidAt(?\DateTimeImmutable $paidAt): static
    {
        $this->paidAt = $paidAt;

        return $this;
    }

    public function getTicketSentAt(): ?\DateTimeImmutable
    {
        return $this->ticketSentAt;
    }

    public function setTicketSentAt(?\DateTimeImmutable $ticketSentAt): static
    {
        $this->ticketSentAt = $ticketSentAt;

        return $this;
    }

    /**
     * @return Collection<int, BookingTicket>
     */
    public function getBookingTickets(): Collection
    {
        return $this->bookingTickets;
    }

    public function addBookingTicket(BookingTicket $bookingTicket): static
    {
        if (!$this->bookingTickets->contains($bookingTicket)) {
            $this->bookingTickets->add($bookingTicket);
            $bookingTicket->setBooking($this);
        }

        return $this;
    }

    public function removeBookingTicket(BookingTicket $bookingTicket): static
    {
        if ($this->bookingTickets->removeElement($bookingTicket)) {
            // set the owning side to null (unless already changed)
            if ($bookingTicket->getBooking() === $this) {
                $bookingTicket->setBooking(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, BookingSnack>
     */
    public function getBookingSnacks(): Collection
    {
        return $this->bookingSnacks;
    }

    public function addBookingSnack(BookingSnack $bookingSnack): static
    {
        if (!$this->bookingSnacks->contains($bookingSnack)) {
            $this->bookingSnacks->add($bookingSnack);
            $bookingSnack->setBooking($this);
        }

        return $this;
    }

    public function removeBookingSnack(BookingSnack $bookingSnack): static
    {
        if ($this->bookingSnacks->removeElement($bookingSnack)) {
            // set the owning side to null (unless already changed)
            if ($bookingSnack->getBooking() === $this) {
                $bookingSnack->setBooking(null);
            }
        }

        return $this;
    }
}
