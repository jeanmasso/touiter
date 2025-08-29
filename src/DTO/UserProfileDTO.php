<?php

namespace App\DTO;

class UserProfileDTO
{
    public function __construct(
        private int $id,
        private string $email,
        private array $roles,
        private int $touitsCount = 0
    ) {
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function getRoles(): array
    {
        return $this->roles;
    }

    public function getTouitsCount(): int
    {
        return $this->touitsCount;
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'email' => $this->email,
            'roles' => $this->roles,
            'touits_count' => $this->touitsCount
        ];
    }
}
