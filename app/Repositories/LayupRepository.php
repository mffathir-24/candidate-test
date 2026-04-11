<?php

namespace App\Repositories;

use App\Models\CltLayup;
use App\Models\Supplier;
use App\Repositories\Interfaces\LayupRepositoryInterface;
use Illuminate\Pagination\LengthAwarePaginator;

class LayupRepository implements LayupRepositoryInterface
{
    public function paginateForSupplier(Supplier $supplier, int $perPage = 15): LengthAwarePaginator
    {
        return $supplier->layups()
            ->withCount('layers')
            ->withSum('layers', 'thickness')
            ->latest()
            ->paginate($perPage);
    }

    public function find(int $id): CltLayup
    {
        return CltLayup::findOrFail($id);
    }

    public function findWithLayers(int $id): CltLayup
    {
        return CltLayup::with('layers')->findOrFail($id);
    }

    public function findByNameForSupplier(Supplier $supplier, string $name): ?CltLayup
    {
        return $supplier->layups()->where('name', $name)->first();
    }

    public function create(array $data): CltLayup
    {
        return CltLayup::create($data);
    }

    public function update(CltLayup $layup, array $data): CltLayup
    {
        $layup->update($data);
        return $layup->fresh();
    }

    public function delete(CltLayup $layup): bool
    {
        return (bool) $layup->delete();
    }
}
