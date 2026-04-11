<?php

namespace App\Repositories;

use App\Models\Supplier;
use App\Repositories\Interfaces\SupplierRepositoryInterface;
use Illuminate\Pagination\LengthAwarePaginator;

class SupplierRepository implements SupplierRepositoryInterface
{
    public function paginate(int $perPage = 15, array $filters = []): LengthAwarePaginator
    {
        $query = Supplier::withCount('layups');

        if (!empty($filters['search'])) {
            $query->where('name', 'like', '%' . $filters['search'] . '%');
        }

        return $query->latest()->paginate($perPage);
    }

    public function find(int $id): Supplier
    {
        return Supplier::findOrFail($id);
    }

    public function findWithLayups(int $id): Supplier
    {
        return Supplier::with([
            'layups' => fn($q) => $q
                ->withCount('layers')
                ->withSum('layers', 'thickness')
        ])->findOrFail($id);
    }

    public function create(array $data): Supplier
    {
        return Supplier::create($data);
    }

    public function update(Supplier $supplier, array $data): Supplier
    {
        $supplier->update($data);
        return $supplier->fresh();
    }

    public function delete(Supplier $supplier): bool
    {
        return (bool) $supplier->delete();
    }

    public function findByName(string $name): ?Supplier
    {
        return Supplier::where('name', $name)->first();
    }
}
