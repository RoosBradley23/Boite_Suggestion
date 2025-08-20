<?php

namespace App\Entity;

use App\Repository\StatutRepository;
use App\Types\TypeStatut;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: StatutRepository::class)]
class Statut
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 20, nullable: true, unique: true)]
    private ?string $code = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $libelle = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $description = null;

    #[ORM\Column(length: 255)]
    private ?string $libelle_Statut = null;

    public function __construct()
    {
       
    }
    
    public function toStringStatut()
    {
        if($this->code == TypeStatut::ATTENTE){
            echo "<span class='badge bg-info-subtle text-info'>ATTENTE</span>";
        }elseif($this->code == TypeStatut::REJETER){
            echo "<span class='badge bg-danger-subtle text-danger'>REJETER</span>";
        }elseif($this->code == TypeStatut::VALIDER){
            echo "<span class='badge bg-success-subtle text-success'>VALIDER</span>";
        }elseif($this->code == TypeStatut::OUVERT){
            echo "<span class='badge bg-success-subtle text-success'>OUVERT</span>";
        }elseif($this->code == TypeStatut::CLOTURE){
            echo "<span class='badge bg-danger-subtle text-danger'>CLOTURE</span>";
        }elseif($this->code == TypeStatut::ENREGISTRE){
            echo "<span class='badge bg-info-subtle text-info'>ENREGISTRE</span>";
        }
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCode(): ?string
    {
        return $this->code;
    }

    public function setCode(?string $code): static
    {
        $this->code = $code;

        return $this;
    }

    public function getLibelle(): ?string
    {
        return $this->libelle;
    }

    public function setLibelle(?string $libelle): static
    {
        $this->libelle = $libelle;

        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): static
    {
        $this->description = $description;

        return $this;
    }

    public function getLibelleStatut(): ?string
    {
        return $this->libelle_Statut;
    }

    public function setLibelleStatut(string $libelle_Statut): static
    {
        $this->libelle_Statut = $libelle_Statut;

        return $this;
    }
}
