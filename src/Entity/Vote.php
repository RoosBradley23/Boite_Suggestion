<?php

namespace App\Entity;

use App\Repository\VoteRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: VoteRepository::class)]
class Vote
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(type: Types::SMALLINT)]
    private ?int $typeVote = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE)]
    private ?\DateTimeInterface $date_Vote = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTypeVote(): ?int
    {
        return $this->typeVote;
    }

    public function setTypeVote(int $typeVote): static
    {
        $this->typeVote = $typeVote;

        return $this;
    }

    public function getDateVote(): ?\DateTimeInterface
    {
        return $this->date_Vote;
    }

    public function setDateVote(\DateTimeInterface $date_Vote): static
    {
        $this->date_Vote = $date_Vote;

        return $this;
    }
}
