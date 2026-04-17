<?php

namespace Webkul\Admin\Http\Controllers\Catalog;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Webkul\Admin\Http\Controllers\Controller;
use Webkul\Admin\Services\TiendaNubeCsvImporter;

class TiendaNubeCsvImportController extends Controller
{
    /**
     * Show the import form.
     */
    public function index()
    {
        return view('admin::catalog.tiendanube-import.index');
    }

    /**
     * Upload the CSV and return a preview (no DB writes).
     */
    public function preview(Request $request, TiendaNubeCsvImporter $importer): JsonResponse
    {
        Log::info('[TiendaNube Import] preview() llamado', [
            'has_file' => $request->hasFile('csv_file'),
            'files' => array_keys($request->allFiles()),
            'user' => auth()->guard('admin')->user()?->email,
        ]);

        $request->validate([
            'csv_file' => 'required|file|mimes:csv,txt|max:20480',
        ]);

        $file = $request->file('csv_file');

        Log::info('[TiendaNube Import] Archivo recibido', [
            'name' => $file->getClientOriginalName(),
            'size' => $file->getSize(),
            'mime' => $file->getMimeType(),
            'extension' => $file->getClientOriginalExtension(),
        ]);

        $path = $file->store('tiendanube-imports', 'local');
        $fullPath = storage_path("app/{$path}");

        Log::info('[TiendaNube Import] Guardado en', ['path' => $fullPath]);

        try {
            $preview = $importer->preview($fullPath);
            Log::info('[TiendaNube Import] Preview OK', $preview);
        } catch (\Throwable $e) {
            Log::error('[TiendaNube Import] Error en preview()', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json(['error' => $e->getMessage()], 422);
        }

        return response()->json([
            'path' => $path,
            'preview' => $preview,
        ]);
    }

    /**
     * Execute the import.
     */
    public function run(Request $request, TiendaNubeCsvImporter $importer): JsonResponse
    {
        Log::info('[TiendaNube Import] run() llamado', ['path' => $request->input('path')]);

        $request->validate(['path' => 'required|string']);

        $fullPath = storage_path("app/{$request->input('path')}");

        if (! file_exists($fullPath)) {
            Log::error('[TiendaNube Import] Archivo no encontrado', ['path' => $fullPath]);

            return response()->json(['error' => 'El archivo no existe. Volvé a subir el CSV.'], 422);
        }

        try {
            set_time_limit(0);
            $result = $importer->import($fullPath);
            Log::info('[TiendaNube Import] Import finalizado', $result);
        } catch (\Throwable $e) {
            Log::error('[TiendaNube Import] Error en import()', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json(['error' => $e->getMessage()], 500);
        }

        return response()->json($result);
    }
}
