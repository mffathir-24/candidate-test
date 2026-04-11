<?php

namespace App\Repositories;

use App\Models\CltLayer;
use App\Models\CltLayup;
use App\Repositories\Interfaces\LayerRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

class LayerRepository implements LayerRepositoryInterface
{
    public function allForLayup(CltLayup $layup): Collection
    {
        return $layup->layers()->orderBy('layer_order')->get();
    }

    public function find(int $id): CltLayer
    {
        return CltLayer::findOrFail($id);
    }

    public function findByOrderForLayup(CltLayup $layup, int $order): ?CltLayer
    {
        return $layup->layers()->where('layer_order', $order)->first();
    }

    public function create(array $data): CltLayer
    {
        return CltLayer::create($data);
    }

    public function update(CltLayer $layer, array $data): CltLayer
    {
        $layer->update($data);
        return $layer->fresh();
    }

    public function delete(CltLayer $layer): bool
    {
        return (bool) $layer->delete();
    }

    public function deleteAllForLayup(CltLayup $layup): int
    {
        return $layup->layers()->delete();
    }
}
