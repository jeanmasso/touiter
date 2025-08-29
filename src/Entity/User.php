<?php

namespace App\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;

#[ORM\Entity]
#[ORM\UniqueConstraint(name: 'UNIQ_IDENTIFIER_EMAIL', fields: ['email'])]
class User implements UserInterface, PasswordAuthenticatedUserInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 180)]
    private ?string $email = null;

    /**
     * @var list<string> The user roles
     */
    #[ORM\Column]
    private array $roles = [];

    /**
     * @var string The hashed password
     */
    #[ORM\Column]
    private ?string $password = null;

    /**
     * Collection des touits de l'utilisateur
     */
    #[ORM\OneToMany(targetEntity: Touit::class, mappedBy: 'user')]
    private Collection $touits;

    public function __construct()
    {
        $this->touits = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function setEmail(string $email): static
    {
        $this->email = $email;

        return $this;
    }

    /**
     * A visual identifier that represents this user.
     *
     * @see UserInterface
     */
    public function getUserIdentifier(): string
    {
        return (string) $this->email;
    }

    /**
     * @see UserInterface
     *
     * @return list<string>
     */
    public function getRoles(): array
    {
        $roles = $this->roles;
        // guarantee every user at least has ROLE_USER
        $roles[] = 'ROLE_USER';

        return array_unique($roles);
    }

    /**
     * @param list<string> $roles
     */
    public function setRoles(array $roles): static
    {
        $this->roles = $roles;

        return $this;
    }

    /**
     * @see PasswordAuthenticatedUserInterface
     */
    public function getPassword(): ?string
    {
        return $this->password;
    }

    public function setPassword(string $password): static
    {
        $this->password = $password;

        return $this;
    }

    /**
     * @see UserInterface
     */
    public function eraseCredentials(): void
    {
        // If you store any temporary, sensitive data on the user, clear it here
        // $this->plainPassword = null;
    }

    /**
     * Getters et Setters pour la collection des touits
     */
    
    /**
     * @return Collection<int, Touit>
     */
    public function getTouits(): Collection
    {
        return $this->touits;
    }

    public function addTouit(Touit $touit): static
    {
        if (!$this->touits->contains($touit)) {
            $this->touits->add($touit);
            $touit->setUser($this);
        }

        return $this;
    }

    public function removeTouit(Touit $touit): static
    {
        if ($this->touits->removeElement($touit)) {
            // set the owning side to null (unless already changed)
            if ($touit->getUser() === $this) {
                $touit->setUser(null);
            }
        }

        return $this;
    }

    /**
     * Statistiques : Compte le nombre de touits de l'utilisateur
     */
    public function getTouitsCount(): int
    {
        return $this->touits->count();
    }
}
