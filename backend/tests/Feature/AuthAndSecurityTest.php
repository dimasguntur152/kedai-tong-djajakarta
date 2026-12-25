<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Menu;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AuthAndSecurityTest extends TestCase
{
    use RefreshDatabase;

    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();
        $this->category = Category::create(['name' => 'Kopi']);
    }

    public function test_login_returns_token_and_role_and_logout_revokes_token(): void
    {
        $admin = User::create([
            'name' => 'Administrator',
            'username' => 'admin',
            'email' => 'admin@kedaitong.test',
            'password' => 'admin12345',
            'role' => User::ROLE_ADMIN,
        ]);

        // Password salah -> 401
        $this->postJson('/api/login', [
            'email' => 'admin@kedaitong.test',
            'password' => 'salah123',
        ])->assertStatus(401);

        // Login menggunakan format non-email (username) -> 422
        $this->postJson('/api/login', [
            'email' => 'admin',
            'password' => 'admin12345',
        ])->assertStatus(422);

        // Login valid -> 200 dengan Bearer token
        $loginResponse = $this->postJson('/api/login', [
            'email' => 'admin@kedaitong.test',
            'password' => 'admin12345',
        ])->assertStatus(200)
          ->assertJsonPath('data.user.role', 'admin')
          ->assertJsonStructure(['data' => ['token', 'token_type', 'user']]);

        $token = $loginResponse->json('data.token');

        // Akses /api/me dengan token valid
        $this->withToken($token)
            ->getJson('/api/me')
            ->assertStatus(200)
            ->assertJsonPath('data.id', $admin->id);

        // Logout mencabut token
        $this->withToken($token)
            ->postJson('/api/logout')
            ->assertStatus(200);

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_non_admin_user_cannot_login(): void
    {
        User::create([
            'name' => 'Pengguna Biasa',
            'email' => 'user@kedaitong.test',
            'password' => 'user12345',
            'role' => User::ROLE_USER,
        ]);

        $this->postJson('/api/login', [
            'email' => 'user@kedaitong.test',
            'password' => 'user12345',
        ])->assertStatus(403);
    }

    public function test_guest_and_user_cannot_access_admin_routes(): void
    {
        $menu = Menu::create([
            'category_id' => $this->category->id,
            'name' => 'Kopi Susu',
            'price' => 15000,
            'status' => 'active',
        ]);

        // Publik tetap bisa melihat menu
        $this->getJson('/api/menus')->assertStatus(200);
        $this->getJson("/api/menus/{$menu->id}")->assertStatus(200);

        // Guest ditolak (401)
        $this->postJson('/api/menus', [])->assertStatus(401);
        $this->putJson("/api/menus/{$menu->id}", ['name' => 'Hack'])->assertStatus(401);
        $this->deleteJson("/api/menus/{$menu->id}")->assertStatus(401);
        $this->getJson('/api/admin/dashboard')->assertStatus(401);
        $this->getJson('/api/admin/files')->assertStatus(401);

        // User biasa ditolak (403)
        $user = User::factory()->create(['role' => User::ROLE_USER]);
        Sanctum::actingAs($user, ['user']);

        $this->postJson('/api/menus', [
            'category_id' => $this->category->id,
            'name' => 'Menu Ilegal',
            'price' => 10000,
            'status' => 'active',
        ])->assertStatus(403);

        $this->putJson("/api/menus/{$menu->id}", ['name' => 'Ubah'])->assertStatus(403);
        $this->deleteJson("/api/menus/{$menu->id}")->assertStatus(403);
        $this->getJson('/api/admin/dashboard')->assertStatus(403);
        $this->getJson('/api/admin/files')->assertStatus(403);
    }

    public function test_admin_can_crud_menu_with_validated_image_and_secure_storage(): void
    {
        Storage::fake('public');

        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        Sanctum::actingAs($admin, ['admin']);

        // Tolak file non-gambar
        $badFile = UploadedFile::fake()->create('exploit.php', 10, 'application/x-php');
        $this->postJson('/api/menus', [
            'category_id' => $this->category->id,
            'name' => 'Kopi Test',
            'price' => 15000,
            'status' => 'active',
            'image' => $badFile,
        ])->assertStatus(422);

        // Upload gambar valid
        $validImage = UploadedFile::fake()->image('kopi.png', 400, 400);
        $createRes = $this->postJson('/api/menus', [
            'category_id' => $this->category->id,
            'name' => 'Kopi Gula Aren',
            'price' => 18000,
            'status' => 'active',
            'image' => $validImage,
        ])->assertStatus(201);

        $imagePath = $createRes->json('data.image');
        $menuId = $createRes->json('data.id');

        $this->assertStringStartsWith('menus/', $imagePath);
        $this->assertStringEndsWith('.png', $imagePath);
        Storage::disk('public')->assertExists($imagePath);

        // Update dengan gambar baru -> gambar lama terhapus
        $newImage = UploadedFile::fake()->image('baru.jpg', 400, 400);
        $updateRes = $this->postJson("/api/menus/{$menuId}", [
            '_method' => 'PUT',
            'name' => 'Kopi Aren Spesial',
            'image' => $newImage,
        ])->assertStatus(200);

        $newImagePath = $updateRes->json('data.image');
        Storage::disk('public')->assertMissing($imagePath);
        Storage::disk('public')->assertExists($newImagePath);

        // Delete menu -> gambar ikut terhapus
        $this->deleteJson("/api/menus/{$menuId}")->assertStatus(200);
        Storage::disk('public')->assertMissing($newImagePath);
    }

    public function test_admin_private_file_management_and_path_traversal_protection(): void
    {
        Storage::fake('local');

        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        Sanctum::actingAs($admin, ['admin']);

        $pdf = UploadedFile::fake()->create('laporan.pdf', 100, 'application/pdf');
        $uploadRes = $this->postJson('/api/admin/files', ['file' => $pdf])
            ->assertStatus(201);

        $storedPath = $uploadRes->json('data.path');
        $this->assertStringStartsWith('admin-files/', $storedPath);
        Storage::disk('local')->assertExists($storedPath);

        $this->getJson('/api/admin/files')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data');

        // Path traversal ditolak
        $this->deleteJson('/api/admin/files', ['path' => '../.env'])
            ->assertStatus(404);

        // Hapus file valid berhasil
        $this->deleteJson('/api/admin/files', ['path' => $storedPath])
            ->assertStatus(200);
        Storage::disk('local')->assertMissing($storedPath);
    }
}
