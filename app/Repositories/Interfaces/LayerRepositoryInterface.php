<?php

namespace App\Repositories\Interfaces;

use App\Models\CltLayer;
use App\Models\CltLayup;

interface LayerRepositoryInterface
{
    public function allForLayup(CltLayup $layup): \Illuminate\Database\Eloquent\Collection;

    public function find(int $id): CltLayer;

    public function findByOrderForLayup(CltLayup $layup, int $order): ?CltLayer;

    public function create(array $data): CltLayer;

    public function update(CltLayer $layer, array $data): CltLayer;

    public function delete(CltLayer $layer): bool;

    public function deleteAllForLayup(CltLayup $layup): int;
}
