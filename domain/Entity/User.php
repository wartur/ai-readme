<?php

namespace App\Domain\Entity;

class User
{
    public const int VERSION = 1;

    public function __construct(
        public readonly int $id,
        public readonly string $name,
        public readonly string $email,
        public readonly string $createdAt,
    ) {
    }
}
