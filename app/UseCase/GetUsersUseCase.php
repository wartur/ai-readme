<?php

namespace App\Application\UseCase;

use App\Domain\Repository\UserRepositoryInterface;

class GetUsersUseCase
{
    public function __construct(private readonly UserRepositoryInterface $repository) {}

    public function execute(): array
    {
        return $this->repository->findAll();
    }
}
