<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreLayupRequest;
use App\Http\Requests\UpdateLayupRequest;
use App\Models\CltLayup;
use App\Models\Supplier;
use App\Repositories\Interfaces\LayupRepositoryInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LayupController extends Controller
{
    public function __construct(
        protected LayupRepositoryInterface $layupRepository,
    ) {}

    public function duplicate(Supplier $supplier, CltLayup $layup): JsonResponse
    {
        $this->authorizeLayupBelongsToSupplier($supplier, $layup);

        $baseName = $layup->name . ' (Copy)';
        $copyName = $baseName;
        $counter  = 1;
        while ($this->layupRepository->findByNameForSupplier($supplier, $copyName)) {
            $copyName = $layup->name . ' (Copy ' . $counter . ')';
            $counter++;
        }

        $newLayup = $this->layupRepository->create([
            'supplier_id' => $supplier->id,
            'name'        => $copyName,
            'status'      => $layup->status,
        ]);

        $layup->layers()->orderBy('layer_order')->get()->each(function ($layer) use ($newLayup) {
            $newLayup->layers()->create([
                'layer_order' => $layer->layer_order,
                'thickness'   => $layer->thickness,
                'width'       => $layer->width,
                'angle'       => $layer->angle,
            ]);
        });

        return response()->json($newLayup->load('layers'), 201);
    }

    public function index(Request $request, Supplier $supplier): JsonResponse
    {
        $layups = $this->layupRepository->paginateForSupplier(
            $supplier,
            (int) $request->get('per_page', 15),
        );

        return response()->json($layups);
    }

    public function store(StoreLayupRequest $request, Supplier $supplier): JsonResponse
    {
        $layup = $this->layupRepository->create(
            array_merge($request->validated(), ['supplier_id' => $supplier->id])
        );

        return response()->json($layup->load('layers'), 201);
    }

    public function show(Supplier $supplier, CltLayup $layup): JsonResponse
    {
        $this->authorizeLayupBelongsToSupplier($supplier, $layup);

        return response()->json($this->layupRepository->findWithLayers($layup->id));
    }

    public function update(UpdateLayupRequest $request, Supplier $supplier, CltLayup $layup): JsonResponse
    {
        $this->authorizeLayupBelongsToSupplier($supplier, $layup);

        $updated = $this->layupRepository->update($layup, $request->validated());

        return response()->json($updated->load('layers'));
    }

    public function destroy(Supplier $supplier, CltLayup $layup): JsonResponse
    {
        $this->authorizeLayupBelongsToSupplier($supplier, $layup);

        $this->layupRepository->delete($layup);

        return response()->json(['message' => 'Layup deleted.']);
    }

    public function globalIndex(Request $request): JsonResponse
    {
        $layups = CltLayup::with('supplier:id,name')
            ->withCount('layers')
            ->withSum('layers', 'thickness')
            ->latest()
            ->paginate((int) $request->get('per_page', 15));

        return response()->json($layups);
    }

    protected function authorizeLayupBelongsToSupplier(Supplier $supplier, CltLayup $layup): void
    {
        abort_if($layup->supplier_id !== $supplier->id, 404);
    }
}
