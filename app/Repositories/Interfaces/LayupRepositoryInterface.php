<?php

namespace App\Repositories\Interfaces;

use App\Models\CltLayup;
use App\Models\Supplier;
use Illuminate\Pagination\LengthAwarePaginator;

interface LayupRepositoryInterface
{
    public function paginateForSupplier(Supplier $supplier, int $perPage = 15): LengthAwarePaginator;

    public function find(int $id): CltLayup;

    public function findWithLayers(int $id): CltLayup;

    public function findByNameForSupplier(Supplier $supplier, string $name): ?CltLayup;

    public function create(array $data): CltLayup;

    public function update(CltLayup $layup, array $data): CltLayup;

    public function delete(CltLayup $layup): bool;
}
