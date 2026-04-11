<?php

namespace App\Services;

use App\Models\CltLayup;
use App\Models\Supplier;
use App\Repositories\Interfaces\LayerRepositoryInterface;
use App\Repositories\Interfaces\LayupRepositoryInterface;
use App\Services\Interfaces\ImportServiceInterface;
use Illuminate\Support\Facades\DB;

class ImportService implements ImportServiceInterface
{
    public function __construct(
        protected LayupRepositoryInterface $layupRepository,
        protected LayerRepositoryInterface $layerRepository,
    ) {}

    public function dryRun(Supplier $supplier, array $data): array
    {
        $conflicts = [];

        foreach ($data['layups'] ?? [] as $layupData) {
            $existing = $this->layupRepository->findByNameForSupplier($supplier, $layupData['name']);
            if (!$existing) continue;

            $incomingLayers = $layupData['layers'] ?? [];
            $layerConflicts = $this->detectLayerConflicts($existing, $incomingLayers);

            if (!empty($layerConflicts)) {
                $existingLayers = $existing->layers()
                    ->orderBy('layer_order')
                    ->get(['layer_order', 'thickness', 'width', 'angle'])
                    ->map(fn($l) => [
                        'layer_order' => (int) $l->layer_order,
                        'thickness'   => (float) $l->thickness,
                        'width'       => (float) $l->width,
                        'angle'       => (float) $l->angle,
                    ])
                    ->values()
                    ->toArray();

                $incomingLayersNormalized = collect($incomingLayers)
                    ->map(fn($l) => [
                        'layer_order' => (int) $l['layer_order'],
                        'thickness'   => (float) $l['thickness'],
                        'width'       => (float) $l['width'],
                        'angle'       => (float) $l['angle'],
                    ])
                    ->sortBy('layer_order')
                    ->values()
                    ->toArray();

                $conflicts[] = [
                    'layup_name'      => $layupData['name'],
                    'clt_layup_id'    => $existing->id,
                    'discrepancies'   => $layerConflicts,
                    'existing_layers' => $existingLayers,
                    'incoming_layers' => $incomingLayersNormalized,
                ];
            }
        }

        return $conflicts;
    }

    public function import(Supplier $supplier, array $data, string $strategy): array
    {
        $conflicts = $this->dryRun($supplier, $data);

        if ($strategy === 'reject' && !empty($conflicts)) {
            return [
                'success'   => false,
                'message'   => 'Import rejected due to conflicts.',
                'conflicts' => $conflicts,
                'imported'  => 0,
            ];
        }

        $imported = 0;
        $skipped  = 0;

        DB::transaction(function () use ($supplier, $data, $strategy, $conflicts, &$imported, &$skipped) {
            $conflictedNames = collect($conflicts)->pluck('layup_name')->toArray();

            foreach ($data['layups'] ?? [] as $layupData) {
                $existing    = $this->layupRepository->findByNameForSupplier($supplier, $layupData['name']);
                $hasConflict = in_array($layupData['name'], $conflictedNames);

                if (!$existing) {
                    $layup = $this->layupRepository->create([
                        'supplier_id' => $supplier->id,
                        'name'        => $layupData['name'],
                    ]);
                    $this->syncLayers($layup, $layupData['layers'] ?? []);
                    $imported++;
                    continue;
                }

                if ($hasConflict) {
                    if ($strategy === 'skip') {
                        $skipped++;
                    } elseif ($strategy === 'overwrite') {
                        $this->layupRepository->update($existing, ['name' => $layupData['name']]);
                        $this->syncLayers($existing, $layupData['layers'] ?? []);
                        $imported++;
                    } elseif ($strategy === 'duplicate') {
                        $copyName = $layupData['name'] . ' (Copy)';
                        $counter  = 1;
                        while ($this->layupRepository->findByNameForSupplier($supplier, $copyName)) {
                            $copyName = $layupData['name'] . ' (Copy ' . $counter . ')';
                            $counter++;
                        }
                        $layup = $this->layupRepository->create([
                            'supplier_id' => $supplier->id,
                            'name'        => $copyName,
                        ]);
                        $this->syncLayers($layup, $layupData['layers'] ?? []);
                        $imported++;
                    }
                } else {
                    $this->syncLayers($existing, $layupData['layers'] ?? []);
                    $imported++;
                }
            }
        });

        return [
            'success'  => true,
            'imported' => $imported,
            'skipped'  => $skipped,
            'message'  => "Import completed. {$imported} layup(s) imported, {$skipped} skipped.",
        ];
    }

    public function applyManualResolutions(Supplier $supplier, array $data, array $resolutions): array
    {
        $imported = 0;
        $kept     = 0;

        DB::transaction(function () use ($supplier, $data, $resolutions, &$imported, &$kept) {
            foreach ($data['layups'] ?? [] as $layupData) {
                $layupName  = $layupData['name'];
                $existing   = $this->layupRepository->findByNameForSupplier($supplier, $layupName);
                $resolution = $resolutions[$layupName] ?? 'accept';

                if (!$existing) {
                    $layup = $this->layupRepository->create([
                        'supplier_id' => $supplier->id,
                        'name'        => $layupName,
                    ]);
                    $this->syncLayers($layup, $layupData['layers'] ?? []);
                    $imported++;
                    continue;
                }

                if ($resolution === 'keep') {
                    $kept++;
                    continue;
                }

                $this->syncLayers($existing, $layupData['layers'] ?? []);
                $imported++;
            }
        });

        return [
            'success'  => true,
            'imported' => $imported,
            'kept'     => $kept,
            'message'  => "Manual resolution applied. {$imported} layup(s) updated, {$kept} kept.",
        ];
    }

    protected function detectLayerConflicts(CltLayup $existing, array $incomingLayers): array
    {
        $conflicts = [];

        foreach ($incomingLayers as $incoming) {
            $order         = (int) $incoming['layer_order'];
            $existingLayer = $this->layerRepository->findByOrderForLayup($existing, $order);

            if (!$existingLayer) {
                $conflicts[] = [
                    'layer_order' => $order,
                    'diffs'       => ['new_layer' => true],
                    'existing'    => null,
                    'incoming'    => array_intersect_key($incoming, array_flip(['layer_order', 'thickness', 'width', 'angle'])),
                ];
                continue;
            }

            $diffs = [];
            foreach (['thickness', 'width', 'angle'] as $field) {
                if (abs((float)$existingLayer->$field - (float)($incoming[$field] ?? 0)) > 0.001) {
                    $diffs[$field] = [
                        'existing' => (float)$existingLayer->$field,
                        'incoming' => (float)($incoming[$field] ?? 0),
                    ];
                }
            }

            if (!empty($diffs)) {
                $conflicts[] = [
                    'layer_order' => $order,
                    'diffs'       => $diffs,
                    'existing'    => $existingLayer->only(['layer_order', 'thickness', 'width', 'angle']),
                    'incoming'    => array_intersect_key($incoming, array_flip(['layer_order', 'thickness', 'width', 'angle'])),
                ];
            }
        }

        $incomingOrders = collect($incomingLayers)->pluck('layer_order')->map(fn($o) => (int)$o)->toArray();
        $existingLayers = $existing->layers()->get();

        foreach ($existingLayers as $existingLayer) {
            if (!in_array((int)$existingLayer->layer_order, $incomingOrders)) {
                $conflicts[] = [
                    'layer_order' => (int)$existingLayer->layer_order,
                    'diffs'       => ['deleted_layer' => true],
                    'existing'    => $existingLayer->only(['layer_order', 'thickness', 'width', 'angle']),
                    'incoming'    => null,
                ];
            }
        }

        return $conflicts;
    }

    protected function syncLayers(CltLayup $layup, array $layers): void
    {
        $this->layerRepository->deleteAllForLayup($layup);
        foreach ($layers as $layer) {
            $this->layerRepository->create([
                'clt_layup_id' => $layup->id,
                'layer_order'  => $layer['layer_order'],
                'thickness'    => $layer['thickness'],
                'width'        => $layer['width'],
                'angle'        => $layer['angle'],
            ]);
        }
    }
}