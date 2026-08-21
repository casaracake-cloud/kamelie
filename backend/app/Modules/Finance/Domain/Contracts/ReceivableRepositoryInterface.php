<?php
namespace App\Modules\Finance\Domain\Contracts;

interface ReceivableRepositoryInterface
{
    public function save(array $data): void;
    public function findById(string $id): ?array;
}
