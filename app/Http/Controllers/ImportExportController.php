<?php

namespace App\Http\Controllers;

use Illuminate\Support\Str;
use App\Http\Requests\ImportLayupRequest;
use App\Models\Supplier;
use App\Services\Interfaces\ExportServiceInterface;
use App\Services\Interfaces\ImportServiceInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Validator;

class ImportExportController extends Controller
{
    public function __construct(
        protected ImportServiceInterface $importService,
        protected ExportServiceInterface $exportService,
    ) {}

    public function export(Supplier $supplier): Response
    {
        $json = $this->exportService->exportToJson($supplier);
        
        $safeName = Str::slug($supplier->name);
        $filename = "supplier-{$safeName}-export-" . now()->format('Y-m-d') . '.json';

        return response($json, 200, [
            'Content-Type'        => 'application/json',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    public function exportAll(): Response
    {
        $json = $this->exportService->exportAllToJson();
        $filename = "all-suppliers-export-" . now()->format('Y-m-d') . '.json';

        return response($json, 200, [
            'Content-Type'        => 'application/json',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    public function dryRun(Supplier $supplier, ImportLayupRequest $request): JsonResponse
    {
        $data = $this->resolvePayload($request);

        if (!$data) {
            return response()->json(['message' => 'Invalid or missing import payload.'], 422);
        }

        $conflicts = $this->importService->dryRun($supplier, $data);

        return response()->json([
            'has_conflicts' => !empty($conflicts),
            'conflict_count'=> count($conflicts),
            'conflicts'     => $conflicts,
        ]);
    }

    public function import(ImportLayupRequest $request, Supplier $supplier): JsonResponse
    {
        $data      = $request->input('payload') ?? [];
        $strategy  = $request->input('strategy', 'skip');
        $resolutions = $request->input('resolutions', []);

        if ($strategy === 'manual' && !empty($resolutions)) {
            $result = $this->importService->applyManualResolutions($supplier, $data, $resolutions);
        } else {
            $result = $this->importService->import($supplier, $data, $strategy);
        }

        return response()->json($result);
    }

    protected function resolvePayload(ImportLayupRequest $request): ?array
    {
        if ($request->hasFile('file')) {
            $contents = file_get_contents($request->file('file')->getRealPath());
            $decoded  = json_decode($contents, true);

            return is_array($decoded) ? $decoded : null;
        }

        if ($request->has('payload')) {
            return $request->input('payload');
        }

        return null;
    }
}
