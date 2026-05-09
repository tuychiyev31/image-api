<?php

namespace Tests\Feature;

use App\Models\Image;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ImageTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private string $token;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->user = User::factory()->create();
        $this->token = $this->user->createToken('test')->plainTextToken;
    }

    private function auth(): array
    {
        return ['Authorization' => "Bearer {$this->token}"];
    }

    public function test_unauthenticated_cannot_access_images(): void
    {
        $this->getJson('/api/images')->assertUnauthorized();
    }

    public function test_can_upload_jpeg(): void
    {
        $file = UploadedFile::fake()->image('photo.jpg', 100, 100);

        $this->postJson('/api/images', ['image' => $file], $this->auth())
            ->assertStatus(201)
            ->assertJsonStructure(['image' => ['id', 'original_filename', 'url']]);
    }

    public function test_can_upload_png(): void
    {
        $file = UploadedFile::fake()->image('photo.png', 100, 100);

        $this->postJson('/api/images', ['image' => $file], $this->auth())
            ->assertStatus(201);
    }

    public function test_rejects_non_image_file(): void
    {
        $file = UploadedFile::fake()->create('document.pdf', 100, 'application/pdf');

        $this->postJson('/api/images', ['image' => $file], $this->auth())
            ->assertStatus(422);
    }

    public function test_rejects_file_over_5mb(): void
    {
        $file = UploadedFile::fake()->image('large.jpg')->size(6000); // 6MB

        $this->postJson('/api/images', ['image' => $file], $this->auth())
            ->assertStatus(422);
    }

    public function test_can_list_own_images(): void
    {
        Image::factory()->count(3)->for($this->user)->create();

        $other = User::factory()->create();
        Image::factory()->count(2)->for($other)->create();

        $response = $this->getJson('/api/images', $this->auth())->assertOk();

        $this->assertCount(3, $response->json('data'));
    }

    public function test_can_view_own_image(): void
    {
        $image = Image::factory()->for($this->user)->create([
            'path' => 'images/test.webp',
            'mime_type' => 'image/webp',
        ]);
        Storage::disk('local')->put('images/test.webp', 'fake-image-content');

        $this->getJson("/api/images/{$image->id}", $this->auth())->assertOk();
    }

    public function test_cannot_view_other_users_image(): void
    {
        $other = User::factory()->create();
        $image = Image::factory()->for($other)->create();

        $this->getJson("/api/images/{$image->id}", $this->auth())->assertNotFound();
    }

    public function test_can_delete_own_image(): void
    {
        $image = Image::factory()->for($this->user)->create([
            'path' => 'images/test.webp',
        ]);

        $this->deleteJson("/api/images/{$image->id}", [], $this->auth())->assertOk();
        $this->assertDatabaseMissing('images', ['id' => $image->id]);
    }

    public function test_duplicate_upload_reuses_stored_file(): void
    {
        Storage::fake('local');

        $file1 = UploadedFile::fake()->image('photo.jpg', 100, 100);
        $file2 = UploadedFile::fake()->image('photo.jpg', 100, 100);

        $r1 = $this->postJson('/api/images', ['image' => $file1], $this->auth())->assertStatus(201);
        $r2 = $this->postJson('/api/images', ['image' => $file2], $this->auth())->assertStatus(201);

        $img1 = Image::find($r1->json('image.id'));
        $img2 = Image::find($r2->json('image.id'));

        $this->assertEquals($img1->stored_filename, $img2->stored_filename);
        $this->assertEquals($img1->file_hash, $img2->file_hash);
    }
}
