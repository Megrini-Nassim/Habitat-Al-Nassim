<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\AvisRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: AvisRepository::class)]
#[ORM\Table(name: 'app_avis')]
#[ORM\Index(columns: ['logement_id'], name: 'idx_avis_logement')]
class Avis
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\Column(type: 'integer')]
    private int $logementId;

    #[ORM\Column(type: 'integer', nullable: true)]
    private ?int $userId = null;

    #[ORM\Column(type: 'string', length: 150)]
    private string $auteurNom;

    #[ORM\Column(type: 'smallint')]
    private int $note;

    #[ORM\Column(type: 'text')]
    private string $commentaire;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $createdAt;

    public function __construct(int $logementId, string $auteurNom, int $note, string $commentaire, ?int $userId = null, ?\DateTimeImmutable $createdAt = null)
    {
        $this->logementId = $logementId;
        $this->auteurNom = $auteurNom;
        $this->note = max(1, min(5, $note));
        $this->commentaire = $commentaire;
        $this->userId = $userId;
        $this->createdAt = $createdAt ?? new \DateTimeImmutable();
    }

    public function getId(): ?int { return $this->id; }
    public function getLogementId(): int { return $this->logementId; }
    public function getUserId(): ?int { return $this->userId; }
    public function getAuteurNom(): string { return $this->auteurNom; }
    public function getNote(): int { return $this->note; }
    public function getCommentaire(): string { return $this->commentaire; }
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
    public function getInitiale(): string { return mb_strtoupper(mb_substr($this->auteurNom, 0, 1)); }
}
