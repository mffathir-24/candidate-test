<?php

namespace App\Services\Interfaces;

use App\Models\Supplier;

interface ExportServiceInterface
{
    public function exportToJson(Supplier $supplier): string;

    public function exportAllToJson(): string;

    public function buildExportData(Supplier $supplier): array;
}
