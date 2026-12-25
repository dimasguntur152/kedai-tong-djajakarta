<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;

class SecureStorageService
{
    private const ALLOWED_IMAGE_MIMES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    private const ALLOWED_PRIVATE_MIMES = [
        'application/pdf' => 'pdf',
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'text/plain' => 'txt',
        'application/json' => 'json',
    ];

    /**
     * Memvalidasi isi gambar secara ketat dan menyimpannya dengan nama acak di disk public.
     */
    public function storeMenuImage(UploadedFile $file): string
    {
        $mime = $file->getMimeType();
        if (! $mime || ! array_key_exists($mime, self::ALLOWED_IMAGE_MIMES)) {
            throw new InvalidArgumentException('Tipe MIME gambar tidak diizinkan.');
        }

        $realPath = $file->getRealPath();
        if (! $realPath || @getimagesize($realPath) === false) {
            throw new InvalidArgumentException('Berkas bukan gambar yang valid.');
        }

        $extension = self::ALLOWED_IMAGE_MIMES[$mime];
        $filename = Str::uuid()->toString() . '.' . $extension;

        $storedPath = Storage::disk('public')->putFileAs('menus', $file, $filename);
        if (! $storedPath) {
            throw new InvalidArgumentException('Gagal menyimpan gambar menu.');
        }

        return $storedPath;
    }

    /**
     * Menghapus gambar menu dari disk public secara aman (mencegah path traversal).
     */
    public function deleteMenuImage(?string $path): void
    {
        if (! $this->isSafeRelativePath($path, 'menus/')) {
            return;
        }

        if (Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }

    /**
     * Menyimpan berkas privat admin ke disk local (tidak terekspos langsung ke publik).
     */
    public function storePrivateFile(UploadedFile $file, string $directory = 'admin-files'): array
    {
        $mime = $file->getMimeType();
        if (! $mime || ! array_key_exists($mime, self::ALLOWED_PRIVATE_MIMES)) {
            throw new InvalidArgumentException('Tipe MIME berkas tidak diizinkan.');
        }

        $extension = self::ALLOWED_PRIVATE_MIMES[$mime];
        $filename = Str::uuid()->toString() . '.' . $extension;
        $storedPath = Storage::disk('local')->putFileAs($directory, $file, $filename);

        if (! $storedPath) {
            throw new InvalidArgumentException('Gagal menyimpan berkas ke storage privat.');
        }

        return [
            'path' => $storedPath,
            'mime_type' => $mime,
            'size' => $file->getSize(),
        ];
    }

    public function listPrivateFiles(string $directory = 'admin-files'): array
    {
        if (! Storage::disk('local')->exists($directory)) {
            return [];
        }

        return array_values(array_map(
            fn (string $path) => [
                'path' => $path,
                'size' => Storage::disk('local')->size($path),
                'last_modified' => Storage::disk('local')->lastModified($path),
            ],
            Storage::disk('local')->files($directory)
        ));
    }

    public function deletePrivateFile(string $path, string $directory = 'admin-files'): bool
    {
        $prefix = rtrim($directory, '/') . '/';
        if (! $this->isSafeRelativePath($path, $prefix)) {
            return false;
        }

        if (! Storage::disk('local')->exists($path)) {
            return false;
        }

        return Storage::disk('local')->delete($path);
    }

    private function isSafeRelativePath(?string $path, string $requiredPrefix): bool
    {
        if (! $path || str_contains($path, '..') || str_contains($path, '\\')) {
            return false;
        }

        if (preg_match('/^https?:\/\//i', $path)) {
            return false;
        }

        return str_starts_with($path, $requiredPrefix);
    }
}
