<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreLayerRequest;
use App\Http\Requests\UpdateLayerRequest;
use App\Models\CltLayer;
use App\Models\CltLayup;
use App\Models\Supplier;
use App\Repositories\Interfaces\LayerRepositoryInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LayerController extends Controller
{
    public function __construct(
        protected LayerRepositoryInterface $layerRepository,
    ) {}

    public function index(Supplier $supplier, CltLayup $layup): JsonResponse
    {
        $this->checkOwnership($supplier, $layup);
        return response()->json($this->layerRepository->allForLayup($layup));
    }

    public function store(StoreLayerRequest $request, Supplier $supplier, CltLayup $layup): JsonResponse
    {
        $this->checkOwnership($supplier, $layup);

        $layer = $this->layerRepository->create(
            array_merge($request->validated(), ['clt_layup_id' => $layup->id])
        );

        return response()->json($layer, 201);
    }

    public function show(Supplier $supplier, CltLayup $layup, CltLayer $layer): JsonResponse
    {
        $this->checkOwnership($supplier, $layup);
        $this->checkLayerOwnership($layup, $layer);

        return response()->json($layer);
    }

    public function update(
        UpdateLayerRequest $request,
        Supplier $supplier,
        CltLayup $layup,
        CltLayer $layer,
    ): JsonResponse {
        $this->checkOwnership($supplier, $layup);
        $this->checkLayerOwnership($layup, $layer);

        $updated = $this->layerRepository->update($layer, $request->validated());

        return response()->json($updated);
    }

    public function destroy(Supplier $supplier, CltLayup $layup, CltLayer $layer): JsonResponse
    {
        $this->checkOwnership($supplier, $layup);
        $this->checkLayerOwnership($layup, $layer);

        $this->layerRepository->delete($layer);

        return response()->json(['message' => 'Layer deleted.']);
    }

    public function globalIndex(Request $request): JsonResponse
    {
        $layers = CltLayer::with(['layup.supplier:id,name'])
            ->latest()
            ->paginate((int) $request->get('per_page', 15));

        return response()->json($layers);
    }

    protected function checkOwnership(Supplier $supplier, CltLayup $layup): void
    {
        abort_if($layup->supplier_id !== $supplier->id, 404);
    }

    protected function checkLayerOwnership(CltLayup $layup, CltLayer $layer): void
    {
        abort_if($layer->clt_layup_id !== $layup->id, 404);
    }
}