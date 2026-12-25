<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Menu;
use App\Services\SecureStorageService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use InvalidArgumentException;

class AdminFileController extends Controller
{
    public function __construct(private readonly SecureStorageService $storage)
    {
    }

    public function dashboard()
    {
        return response()->json([
            'success' => true,
            'data' => [
                'total_menus' => Menu::count(),
                'active_menus' => Menu::where('status', 'active')->count(),
                'soldout_menus' => Menu::where('status', 'habis')->count(),
                'private_files_count' => count($this->storage->listPrivateFiles()),
            ],
        ], 200);
    }

    public function index()
    {
        return response()->json([
            'success' => true,
            'data' => $this->storage->listPrivateFiles(),
        ], 200);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'file' => 'required|file|mimes:pdf,jpg,jpeg,png,webp,txt,json|mimetypes:application/pdf,image/jpeg,image/png,image/webp,text/plain,application/json|max:5120',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi berkas gagal.',
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            $stored = $this->storage->storePrivateFile($request->file('file'));
        } catch (InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }

        return response()->json([
            'success' => true,
            'message' => 'Berkas berhasil disimpan ke storage aman.',
            'data' => $stored,
        ], 201);
    }

    public function destroy(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'path' => 'required|string|max:255',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Path berkas tidak valid.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $deleted = $this->storage->deletePrivateFile($request->input('path'));

        if (! $deleted) {
            return response()->json([
                'success' => false,
                'message' => 'Berkas tidak ditemukan atau path tidak diizinkan.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Berkas berhasil dihapus.',
        ], 200);
    }
}
