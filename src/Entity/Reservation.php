<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\ReservationRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ReservationRepository::class)]
#[ORM\Table(name: 'app_reservation')]
#[ORM\Index(columns: ['logement_id'], name: 'idx_reservation_logement')]
#[ORM\Index(columns: ['user_id'], name: 'idx_reservation_user')]
class Reservation
{
    public const STATUT_EN_ATTENTE = 'en_attente';
    public const STATUT_CONFIRMEE = 'confirmee';
    public const STATUT_ANNULEE = 'annulee';
    public const STATUT_REFUSEE = 'refusee';

    public const STATUTS = [
        self::STATUT_EN_ATTENTE => 'En attente',
        self::STATUT_CONFIRMEE => 'Confirmée',
        self::STATUT_ANNULEE => 'Annulée',
        self::STATUT_REFUSEE => 'Refusée',
    ];

    /** Statuts qui bloquent les dates dans le calendrier. */
    public const STATUTS_BLOQUANTS = [self::STATUT_EN_ATTENTE, self::STATUT_CONFIRMEE];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\Column(type: 'string', length: 20, unique: true)]
    private string $reference;

    #[ORM\Column(type: 'integer')]
    private int $logementId;

    #[ORM\Column(type: 'string', length: 255)]
    private string $logementTitre;

    #[ORM\Column(type: 'string', length: 255)]
    private string $ville = '';

    #[ORM\Column(type: 'integer')]
    private int $userId;

    #[ORM\Column(type: 'string', length: 150)]
    private string $voyageurNom;

    #[ORM\Column(type: 'string', length: 180)]
    private string $voyageurEmail;

    #[ORM\Column(type: 'string', length: 30, nullable: true)]
    private ?string $telephone = null;

    #[ORM\Column(type: 'date_immutable')]
    private \DateTimeImmutable $dateArrivee;

    #[ORM\Column(type: 'date_immutable')]
    private \DateTimeImmutable $dateDepart;

    #[ORM\Column(type: 'smallint')]
    private int $voyageurs = 1;

    #[ORM\Column(type: 'smallint')]
    private int $nuits = 1;

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2)]
    private string $prixNuit = '0';

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2)]
    private string $fraisMenage = '0';

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2)]
    private string $fraisService = '0';

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2)]
    private string $total = '0';

    #[ORM\Column(type: 'string', length: 20)]
    private string $statut = self::STATUT_EN_ATTENTE;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $message = null;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $createdAt;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->reference = 'AN-' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 7));
    }

    public function getId(): ?int { return $this->id; }
    public function getReference(): string { return $this->reference; }

    public function getLogementId(): int { return $this->logementId; }
    public function setLogementId(int $v): self { $this->logementId = $v; return $this; }

    public function getLogementTitre(): string { return $this->logementTitre; }
    public function setLogementTitre(string $v): self { $this->logementTitre = $v; return $this; }

    public function getVille(): string { return $this->ville; }
    public function setVille(string $v): self { $this->ville = $v; return $this; }

    public function getUserId(): int { return $this->userId; }
    public function setUserId(int $v): self { $this->userId = $v; return $this; }

    public function getVoyageurNom(): string { return $this->voyageurNom; }
    public function setVoyageurNom(string $v): self { $this->voyageurNom = $v; return $this; }

    public function getVoyageurEmail(): string { return $this->voyageurEmail; }
    public function setVoyageurEmail(string $v): self { $this->voyageurEmail = $v; return $this; }

    public function getTelephone(): ?string { return $this->telephone; }
    public function setTelephone(?string $v): self { $this->telephone = $v; return $this; }

    public function getDateArrivee(): \DateTimeImmutable { return $this->dateArrivee; }
    public function setDateArrivee(\DateTimeImmutable $v): self { $this->dateArrivee = $v; return $this; }

    public function getDateDepart(): \DateTimeImmutable { return $this->dateDepart; }
    public function setDateDepart(\DateTimeImmutable $v): self { $this->dateDepart = $v; return $this; }

    public function getVoyageurs(): int { return $this->voyageurs; }
    public function setVoyageurs(int $v): self { $this->voyageurs = $v; return $this; }

    public function getNuits(): int { return $this->nuits; }
    public function setNuits(int $v): self { $this->nuits = $v; return $this; }

    public function getPrixNuit(): float { return (float) $this->prixNuit; }
    public function setPrixNuit(float $v): self { $this->prixNuit = (string) $v; return $this; }

    public function getFraisMenage(): float { return (float) $this->fraisMenage; }
    public function setFraisMenage(float $v): self { $this->fraisMenage = (string) $v; return $this; }

    public function getFraisService(): float { return (float) $this->fraisService; }
    public function setFraisService(float $v): self { $this->fraisService = (string) $v; return $this; }

    public function getTotal(): float { return (float) $this->total; }
    public function setTotal(float $v): self { $this->total = (string) $v; return $this; }

    public function getStatut(): string { return $this->statut; }
    public function setStatut(string $v): self { $this->statut = $v; return $this; }
    public function getStatutLabel(): string { return self::STATUTS[$this->statut] ?? $this->statut; }

    public function getMessage(): ?string { return $this->message; }
    public function setMessage(?string $v): self { $this->message = $v; return $this; }

    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }

    public function isAVenir(): bool
    {
        return $this->dateArrivee > new \DateTimeImmutable('today');
    }

    public function isTerminee(): bool
    {
        return $this->dateDepart <= new \DateTimeImmutable('today');
    }

    public function isAnnulable(): bool
    {
        return in_array($this->statut, self::STATUTS_BLOQUANTS, true) && $this->isAVenir();
    }
}
