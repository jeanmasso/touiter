<?php

namespace App\Service;

use App\DTO\UserProfileDTO;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Security\Core\Exception\UserNotFoundException;

class UserService
{
    public function __construct(
        private EntityManagerInterface $entityManager
    ) {
    }

    /**
     * Récupère le profil d'un utilisateur par son email
     */
    public function getUserProfile(string $email): UserProfileDTO
    {
        $user = $this->entityManager
            ->getRepository(User::class)
            ->findOneBy(['email' => $email]);

        if (!$user) {
            throw new UserNotFoundException("Utilisateur non trouvé");
        }

        return $this->createUserProfileDTO($user);
    }

    /**
     * Récupère le profil d'un utilisateur par son ID
     */
    public function getUserProfileById(int $id): UserProfileDTO
    {
        $user = $this->entityManager
            ->getRepository(User::class)
            ->find($id);

        if (!$user) {
            throw new UserNotFoundException("Utilisateur non trouvé");
        }

        return $this->createUserProfileDTO($user);
    }

    /**
     * Vérifie si un utilisateur existe par email
     */
    public function userExists(string $email): bool
    {
        $user = $this->entityManager
            ->getRepository(User::class)
            ->findOneBy(['email' => $email]);

        return $user !== null;
    }

    /**
     * Crée un DTO UserProfile à partir d'une entité User
     */
    private function createUserProfileDTO(User $user): UserProfileDTO
    {
        return new UserProfileDTO(
            $user->getId(),
            $user->getEmail(),
            $user->getRoles(),
            $user->getTouitsCount() // Statistique en temps réel
        );
    }

    /**
     * Récupère les statistiques détaillées d'un utilisateur
     */
    public function getUserStats(User $user): array
    {
        $touitsCount = $user->getTouitsCount();
        
        return [
            'user_id' => $user->getId(),
            'email' => $user->getEmail(),
            'total_touits' => $touitsCount,
            'member_since' => $user->getId(), // Approximation basée sur l'ID
            'roles' => $user->getRoles()
        ];
    }
}
