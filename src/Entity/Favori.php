<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\FavoriRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: FavoriRepository::class)]
#[ORM\Table(name: 'app_favori')]
#[ORM\UniqueConstraint(name: 'uniq_favori_user_logement', columns: ['user_id', 'logement_id'])]
class Favori
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\Column(type: 'integer')]
    private int $userId;

    #[ORM\Column(type: 'integer')]
    private int $logementId;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $createdAt;

    public function __construct(int $userId, int $logementId)
    {
        $this->userId = $userId;
        $this->logementId = $logementId;
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int { return $this->id; }
    public function getUserId(): int { return $this->userId; }
    public function getLogementId(): int { return $this->logementId; }
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
}
