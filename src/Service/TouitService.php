<?php

namespace App\Service;

use App\Entity\Touit;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use InvalidArgumentException;

class TouitService
{
    public function __construct(
        private EntityManagerInterface $entityManager
    ) {
    }

    /**
     * Récupère tous les touits par ordre anti-chronologique
     * 
     * @return Touit[]
     */
    public function getAllTouits(): array
    {
        return $this->entityManager
            ->getRepository(Touit::class)
            ->findBy([], ['createdAt' => 'DESC']);
    }

    /**
     * Récupère un touit par son ID
     * 
     * @throws InvalidArgumentException Si le touit n'existe pas
     */
    public function getTouitById(int $id): Touit
    {
        $touit = $this->entityManager
            ->getRepository(Touit::class)
            ->find($id);

        if (!$touit) {
            throw new InvalidArgumentException("Touit avec l'ID $id non trouvé");
        }

        return $touit;
    }

    /**
     * Crée un nouveau touit (version étendue avec User optionnel)
     * 
     * @param string $contenu Le contenu du touit
     * @param string|null $author L'auteur (utilisé si pas d'User associé)
     * @param User|null $user L'utilisateur connecté (optionnel)
     * @throws InvalidArgumentException Si les données sont invalides
     */
    public function createTouit(string $contenu, ?string $author = null, ?User $user = null): Touit
    {
        // Validation du contenu (obligatoire)
        $this->validateTouitContent($contenu);

        $touit = new Touit();
        $touit->setContenu($contenu);

        // Si un User est fourni, l'associer au touit
        if ($user) {
            $touit->setUser($user);
            // Si un author est fourni, l'utiliser, sinon utiliser l'email de l'utilisateur
            $authorName = $author ?? $user->getEmail();
            $touit->setAuthor($authorName);
        } else {
            // Sinon, utiliser l'author string (rétrocompatibilité)
            if (empty($author)) {
                throw new InvalidArgumentException('Un auteur ou un utilisateur doit être fourni');
            }
            $this->validateAuthor($author);
            $touit->setAuthor($author);
        }

        $this->entityManager->persist($touit);
        $this->entityManager->flush();

        return $touit;
    }

    /**
     * Méthode deprecated pour rétrocompatibilité
     * @deprecated Utilisez createTouit avec User optionnel
     */
    public function createTouitLegacy(string $contenu, string $author): Touit
    {
        return $this->createTouit($contenu, $author, null);
    }

    /**
     * Récupère tous les touits d'un utilisateur spécifique
     * 
     * @return Touit[]
     */
    public function getTouitsByUser(User $user): array
    {
        return $this->entityManager
            ->getRepository(Touit::class)
            ->findBy(['user' => $user], ['createdAt' => 'DESC']);
    }

    /**
     * Compte le nombre de touits d'un utilisateur
     */
    public function countTouitsByUser(User $user): int
    {
        return $this->entityManager
            ->getRepository(Touit::class)
            ->count(['user' => $user]);
    }

    /**
     * Supprime un touit avec validation de propriété
     * 
     * @throws InvalidArgumentException Si le touit n'existe pas ou si l'utilisateur n'est pas autorisé
     */
    public function deleteTouitByUser(int $id, User $user): void
    {
        $touit = $this->getTouitById($id);

        // Vérifier que l'utilisateur est propriétaire du touit (ou admin)
        if ($touit->getUser() !== $user && !in_array('ROLE_ADMIN', $user->getRoles())) {
            throw new InvalidArgumentException('Vous n\'êtes pas autorisé à supprimer ce touit');
        }

        $this->entityManager->remove($touit);
        $this->entityManager->flush();
    }

    /**
     * Supprime un touit (version legacy pour rétrocompatibilité)
     * 
     * @throws InvalidArgumentException Si le touit n'existe pas
     */
    public function deleteTouit(int $id): void
    {
        $touit = $this->getTouitById($id);
        $this->entityManager->remove($touit);
        $this->entityManager->flush();
    }

    /**
     * Valide le contenu d'un touit
     * 
     * @throws InvalidArgumentException Si le contenu est invalide
     */
    private function validateTouitContent(string $contenu): void
    {
        if (empty(trim($contenu))) {
            throw new InvalidArgumentException('Le contenu ne peut pas être vide');
        }

        if (strlen($contenu) > 160) {
            throw new InvalidArgumentException('Le contenu ne peut pas dépasser 160 caractères');
        }
    }

    /**
     * Valide l'auteur d'un touit
     * 
     * @throws InvalidArgumentException Si l'auteur est invalide
     */
    private function validateAuthor(string $author): void
    {
        if (empty(trim($author))) {
            throw new InvalidArgumentException('L\'auteur ne peut pas être vide');
        }

        if (strlen($author) > 255) {
            throw new InvalidArgumentException('Le nom de l\'auteur ne peut pas dépasser 255 caractères');
        }
    }

    /**
     * Valide les données d'un touit (méthode legacy)
     * 
     * @throws InvalidArgumentException Si les données sont invalides
     * @deprecated Utilisez validateTouitContent et validateAuthor séparément
     */
    private function validateTouitData(string $contenu, string $author): void
    {
        $this->validateTouitContent($contenu);
        $this->validateAuthor($author);
    }
}
