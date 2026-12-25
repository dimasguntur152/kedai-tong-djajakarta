<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Menu;
use App\Services\SecureStorageService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use InvalidArgumentException;

class MenuController extends Controller
{
    private const IMAGE_RULES = 'nullable|file|image|mimes:jpg,jpeg,png,webp|mimetypes:image/jpeg,image/png,image/webp|max:5120|dimensions:max_width=4096,max_height=4096';

    public function __construct(private readonly SecureStorageService $storage)
    {
    }

    // 1. Menampilkan seluruh menu
    public function index()
    {
        $menus = Menu::with('category')->get();

        return response()->json([
            'success' => true,
            'message' => 'Data menu berhasil diambil.',
            'data' => $menus,
        ], 200);
    }

    // 2. Menambahkan menu baru (Admin)
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'category_id' => 'required|exists:categories,id',
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'price' => 'required|numeric|min:0',
            'image' => self::IMAGE_RULES,
            'label' => 'nullable|string|max:255',
            'status' => 'required|in:active,habis',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $data = $validator->validated();

        if ($request->hasFile('image')) {
            try {
                $data['image'] = $this->storage->storeMenuImage($request->file('image'));
            } catch (InvalidArgumentException $e) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                ], 422);
            }
        }

        $menu = Menu::create($data);

        return response()->json([
            'success' => true,
            'message' => 'Menu berhasil ditambahkan.',
            'data' => $menu->load('category'),
        ], 201);
    }

    // 3. Menampilkan detail satu menu
    public function show(string $id)
    {
        $menu = Menu::with('category')->find($id);

        if (! $menu) {
            return response()->json([
                'success' => false,
                'message' => 'Menu tidak ditemukan.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $menu,
        ], 200);
    }

    // 4. Mengubah data menu (Admin)
    public function update(Request $request, string $id)
    {
        $menu = Menu::find($id);

        if (! $menu) {
            return response()->json([
                'success' => false,
                'message' => 'Menu tidak ditemukan.',
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'category_id' => 'sometimes|required|exists:categories,id',
            'name' => 'sometimes|required|string|max:255',
            'description' => 'nullable|string',
            'price' => 'sometimes|required|numeric|min:0',
            'image' => self::IMAGE_RULES,
            'label' => 'nullable|string|max:255',
            'status' => 'sometimes|required|in:active,habis',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $data = $validator->validated();

        if ($request->hasFile('image')) {
            try {
                $newPath = $this->storage->storeMenuImage($request->file('image'));
            } catch (InvalidArgumentException $e) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                ], 422);
            }

            $this->storage->deleteMenuImage($menu->image);
            $data['image'] = $newPath;
        }

        $menu->update($data);

        return response()->json([
            'success' => true,
            'message' => 'Menu berhasil diperbarui.',
            'data' => $menu->fresh()->load('category'),
        ], 200);
    }

    // 5. Menghapus menu (Admin)
    public function destroy(string $id)
    {
        $menu = Menu::find($id);

        if (! $menu) {
            return response()->json([
                'success' => false,
                'message' => 'Menu tidak ditemukan.',
            ], 404);
        }

        $this->storage->deleteMenuImage($menu->image);
        $menu->delete();

        return response()->json([
            'success' => true,
            'message' => 'Menu berhasil dihapus.',
        ], 200);
    }
}
