<?php

namespace App\Entity;

use App\Repository\PieceJointeRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: PieceJointeRepository::class)]
class PieceJointe
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private ?string $nom_Fichier = null;

    #[ORM\Column(length: 255)]
    private ?string $chemin_Ficher = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE)]
    private ?\DateTimeInterface $date_upload = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNomFichier(): ?string
    {
        return $this->nom_Fichier;
    }

    public function setNomFichier(string $nom_Fichier): static
    {
        $this->nom_Fichier = $nom_Fichier;

        return $this;
    }

    public function getCheminFicher(): ?string
    {
        return $this->chemin_Ficher;
    }

    public function setCheminFicher(string $chemin_Ficher): static
    {
        $this->chemin_Ficher = $chemin_Ficher;

        return $this;
    }

    public function getDateUpload(): ?\DateTimeInterface
    {
        return $this->date_upload;
    }

    public function setDateUpload(\DateTimeInterface $date_upload): static
    {
        $this->date_upload = $date_upload;

        return $this;
    }
}
