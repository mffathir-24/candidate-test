<?php

namespace App\Services\Interfaces;

use App\Models\Supplier;

interface ImportServiceInterface
{
    public function dryRun(Supplier $supplier, array $data): array;

    public function import(Supplier $supplier, array $data, string $strategy): array;

    public function applyManualResolutions(Supplier $supplier, array $data, array $resolutions): array;
}
