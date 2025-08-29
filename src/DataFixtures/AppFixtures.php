<?php

namespace App\DataFixtures;

use App\Entity\Touit;
use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AppFixtures extends Fixture
{
    public function __construct(
        private UserPasswordHasherInterface $passwordHasher
    ) {
    }

    public function load(ObjectManager $manager): void
    {
        // Création des utilisateurs
        $admin = new User();
        $admin->setEmail('admin@touiter.com');
        $admin->setRoles(['ROLE_ADMIN']);
        $admin->setPassword(
            $this->passwordHasher->hashPassword($admin, 'admin123')
        );
        $manager->persist($admin);

        $user = new User();
        $user->setEmail('user@touiter.com');
        $user->setRoles(['ROLE_USER']);
        $user->setPassword(
            $this->passwordHasher->hashPassword($user, 'user123')
        );
        $manager->persist($user);

        // Création de 3 touits d'exemple
        $touits = [
            [
                'contenu' => 'Bonjour tout le monde ! Premier touit sur Touiter 🎉',
                'author' => 'Alice'
            ],
            [
                'contenu' => 'Les API REST avec Symfony c\'est vraiment génial ! #dev #symfony',
                'author' => 'Bob'
            ],
            [
                'contenu' => 'Il fait beau aujourd\'hui, parfait pour coder dehors ☀️',
                'author' => 'Charlie'
            ]
        ];

        foreach ($touits as $touitData) {
            $touit = new Touit();
            $touit->setContenu($touitData['contenu']);
            $touit->setAuthor($touitData['author']);
            
            $manager->persist($touit);
        }

        $manager->flush();
    }
}
