<?php

namespace App\Services;

use App\Models\Supplier;
use App\Services\Interfaces\ExportServiceInterface;

class ExportService implements ExportServiceInterface
{
    public function exportToJson(Supplier $supplier): string
    {
        return json_encode($this->buildExportData($supplier), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    }

    public function exportAllToJson(): string
    {
        $suppliers = Supplier::with('layups.layers')->get();
        
        $exportData = [
            'export_version' => '1.0',
            'exported_at'    => now()->toIso8601String(),
            'data'           => $suppliers->map(function ($supplier) {
                return [
                    'supplier' => ['name' => $supplier->name],
                    'layups'   => $supplier->layups->map(fn($layup) => [
                        'name'   => $layup->name,
                        'status' => $layup->status ?? 'active',
                        'layers' => $layup->layers->map(fn($layer) => [
                            'layer_order' => $layer->layer_order,
                            'thickness'   => (float) $layer->thickness,
                            'width'       => (float) $layer->width,
                            'angle'       => (float) $layer->angle,
                        ])->toArray(),
                    ])->toArray(),
                ];
            })->toArray(),
        ];

        return json_encode($exportData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    }

    public function buildExportData(Supplier $supplier): array
    {
        $supplier->load('layups.layers');

        return [
            'export_version' => '1.0',
            'exported_at'    => now()->toIso8601String(),
            'supplier'       => [
                'name'                   => $supplier->name,
            ],
            'layups' => $supplier->layups->map(fn($layup) => [
                'name'          => $layup->name,
                'layers'        => $layup->layers->map(fn($layer) => [
                    'layer_order' => $layer->layer_order,
                    'thickness'   => (float) $layer->thickness,
                    'width'       => (float) $layer->width,
                    'angle'       => (float) $layer->angle,
                ])->toArray(),
            ])->toArray(),
        ];
    }
}
