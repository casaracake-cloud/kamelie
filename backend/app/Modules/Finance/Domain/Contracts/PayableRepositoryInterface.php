<?php
namespace App\Modules\Finance\Domain\Contracts;

interface PayableRepositoryInterface
{
    public function save(array $data): void;
    public function findById(string $id): ?array;
}
