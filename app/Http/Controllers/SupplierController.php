<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSupplierRequest;
use App\Http\Requests\UpdateSupplierRequest;
use App\Models\Supplier;
use App\Repositories\Interfaces\SupplierRepositoryInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SupplierController extends Controller
{
    public function __construct(
        protected SupplierRepositoryInterface $supplierRepository,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $suppliers = $this->supplierRepository->paginate(
            perPage: (int) $request->get('per_page', 15),
            filters: $request->only(['search']),
        );

        return response()->json($suppliers);
    }

    public function store(StoreSupplierRequest $request): JsonResponse
    {
        $supplier = $this->supplierRepository->create($request->validated());

        return response()->json($supplier, 201);
    }

    public function show(Supplier $supplier): JsonResponse
    {
        return response()->json(
            $this->supplierRepository->findWithLayups($supplier->id)
        );
    }

    public function update(UpdateSupplierRequest $request, Supplier $supplier): JsonResponse
    {
        $updated = $this->supplierRepository->update($supplier, $request->validated());

        return response()->json($updated);
    }

    public function destroy(Supplier $supplier): JsonResponse
    {
        $this->supplierRepository->delete($supplier);

        return response()->json(['message' => 'Supplier deleted.'], 200);
    }
}
