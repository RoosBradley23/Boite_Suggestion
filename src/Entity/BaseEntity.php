<?php

namespace App\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Doctrine\ORM\Mapping\MappedSuperclass;

#[MappedSuperclass]
class BaseEntity
{
    #[ORM\Column(nullable: true)]
    private ?bool $actif = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE, nullable: true)]
    private ?\DateTimeInterface $createdAt = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE, nullable: true)]
    private ?\DateTimeInterface $updatedAt = null;

    // #[ORM\Column(type: Types::DATETIME_MUTABLE, nullable: true)]
    // private ?\DateTimeInterface $deletedAt = null;

    public function __construct()
    {
        $this->actif = true;
        $this->createdAt = new \DateTime();
    }

    public function toStringActif(){
        if($this->actif == true){
            echo "<span class='badge bg-success-subtle text-success'>ACTIF</span>";
        }else{
            echo "<span class='badge bg-danger-subtle text-danger'>INACTIF</span>";
        }
    }

    public function isActif(): ?bool
    {
        return $this->actif;
    }

    public function setActif(?bool $actif): static
    {
        $this->actif = $actif;

        return $this;
    }

    public function getCreatedAt(): ?\DateTimeInterface
    {
        return $this->createdAt;
    }

    public function setCreatedAt(?\DateTimeInterface $createdAt): static
    {
        $this->createdAt = $createdAt;

        return $this;
    }

    public function getUpdatedAt(): ?\DateTimeInterface
    {
        return $this->updatedAt;
    }

    public function setUpdatedAt(?\DateTimeInterface $updatedAt): static
    {
        $this->updatedAt = $updatedAt;

        return $this;
    }

    // public function getDeletedAt(): ?\DateTimeInterface
    // {
    //     return $this->deletedAt;
    // }

    // public function setDeletedAt(?\DateTimeInterface $deletedAt): static
    // {
    //     $this->deletedAt = $deletedAt;

    //     return $this;
    // }
}
