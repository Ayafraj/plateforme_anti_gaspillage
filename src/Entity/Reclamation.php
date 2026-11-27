<?php

namespace App\Entity;

use App\Repository\ReclamationRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ReclamationRepository::class)]
class Reclamation
{
    public const NOUVELLE = 'Nouvelle';
    public const EN_COURS = 'En cours';
    public const RESOLUE = 'Résolue';
    public const REJETEE = 'Rejetée';
    public const FERMEE = 'Fermée';

    public const STATUTS = [
        self::NOUVELLE,
        self::EN_COURS,
        self::RESOLUE,
        self::REJETEE,
        self::FERMEE,
    ];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(type: Types::TEXT)]
    private ?string $description = null;

    #[ORM\Column(length: 30)]
    private string $statut = self::NOUVELLE;

    #[ORM\Column(type: Types::DATETIME_MUTABLE)]
    private ?\DateTimeInterface $dateCreation = null;

    #[ORM\ManyToOne(targetEntity: Reservation::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Reservation $reservation = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: false)]
    private ?User $auteur = null;

    public function __construct()
    {
        $this->dateCreation = new \DateTime();
        $this->statut = self::NOUVELLE;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(string $description): static
    {
        $this->description = $description;
        return $this;
    }

    public function getStatut(): string
    {
        return $this->statut;
    }

    public function setStatut(string $statut): static
    {
        if (!in_array($statut, self::STATUTS, true)) {
            throw new \InvalidArgumentException('Statut de réclamation invalide.');
        }

        $this->statut = $statut;
        return $this;
    }

    public function changerStatut(string $nouveauStatut): static
    {
        $transitionsAutorisees = [
            self::NOUVELLE => [self::EN_COURS, self::REJETEE],
            self::EN_COURS => [self::RESOLUE, self::REJETEE],
            self::RESOLUE => [self::FERMEE],
            self::REJETEE => [self::FERMEE],
            self::FERMEE => [],
        ];

        if (!in_array(
            $nouveauStatut,
            $transitionsAutorisees[$this->statut] ?? [],
            true
        )) {
            throw new \DomainException(
                sprintf(
                    'Transition interdite : %s vers %s.',
                    $this->statut,
                    $nouveauStatut
                )
            );
        }

        $this->statut = $nouveauStatut;

        return $this;
    }

    public function getDateCreation(): ?\DateTimeInterface
    {
        return $this->dateCreation;
    }

    public function setDateCreation(\DateTimeInterface $dateCreation): static
    {
        $this->dateCreation = $dateCreation;
        return $this;
    }

    public function getReservation(): ?Reservation
    {
        return $this->reservation;
    }

    public function setReservation(?Reservation $reservation): static
    {
        $this->reservation = $reservation;
        return $this;
    }

    public function getAuteur(): ?User
    {
        return $this->auteur;
    }

    public function setAuteur(?User $auteur): static
    {
        $this->auteur = $auteur;
        return $this;
    }
}
