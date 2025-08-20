<?php

namespace App\DataFixtures;

use App\Entity\Mois;
use App\Entity\User;
use App\Entity\Statut;
use Doctrine\Persistence\ObjectManager;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AppFixtures extends Fixture
{
    private $passwordHasher;

    public function __construct(UserPasswordHasherInterface $passwordHasher)
    {
        $this->passwordHasher = $passwordHasher;
    }

    public function load(ObjectManager $manager): void
    {
        $this->createDefaultUser($manager);
        $this->createStatut($manager);
        $this->createMois($manager);
        $manager->flush();
    }

    public function createDefaultUser(ObjectManager $manager)
    {
        $data = array(
            "username" => 'dev',
            "email" => 'dev@gmail.com',
            "password" => 'dev',
            "roles" => ["SUPER_ADMIN"],
        );
        $user = new User();
        $hashedPassword = $this->passwordHasher->hashPassword(
            $user,
            $data['password']
        ); 
        $user->setUsername($data['username']);
        $user->setEmail($data['email']);
        $user->setPassword($hashedPassword);
        $user->setRoles($data['roles']);
        $manager->persist($user);
    }

    public function createStatut(ObjectManager $manager){
        $data = [
            [
                "code" => "ATTENTE",
                "libelle" => "ATTENTE",
                "description" => "ATTENTE",
            ],
            [
                "code" => "VALIDER",
                "libelle" => "VALIDER",
                "description" => "VALIDER",
            ],
            [
                "code" => "REJETER",
                "libelle" => "REJETER",
                "description" => "REJETER",
            ],
            [
                "code" => "OUVERT",
                "libelle" => "OUVERT",
                "description" => "OUVERT",
            ],
            [
                "code" => "CLOTURE",
                "libelle" => "CLOTURE",
                "description" => "CLOTURE",
            ],
            [
                "code" => "ENREGISTRE",
                "libelle" => "ENREGISTRE",
                "description" => "ENREGISTRE",
            ]
        ];
        foreach($data as $d){
            $obj = new Statut();
            $obj->setCode($d['code']);
            $obj->setLibelle($d['libelle']);
            $obj->setDescription($d['description']);
            $manager->persist($obj);
        }
    }

    public function createMois(ObjectManager $manager){
        $data = [
            [
                "code" => "1",
                "libelle" => "JANVIER",
            ],
            [
                "code" => "2",
                "libelle" => "FEVRIER",
            ],
            [
                "code" => "3",
                "libelle" => "MARS",
            ],
            [
                "code" => "4",
                "libelle" => "AVRIL",
            ],
            [
                "code" => "5",
                "libelle" => "MAI",
            ],
            [
                "code" => "6",
                "libelle" => "JUIN",
            ],
            [
                "code" => "7",
                "libelle" => "JUILLET",
            ],
            [
                "code" => "8",
                "libelle" => "AOUT",
            ],
            [
                "code" => "9",
                "libelle" => "SEPTEMBRE",
            ],
            [
                "code" => "10",
                "libelle" => "OCTOBRE",
            ],
            [
                "code" => "11",
                "libelle" => "NOVEMBRE",
            ],
            [
                "code" => "12",
                "libelle" => "DECEMBRE",
            ]
        ];
        foreach($data as $d){
            $obj = new Mois();
            $obj->setCode($d['code']);
            $obj->setLibelle($d['libelle']);
            $manager->persist($obj);
        }
    }
}
