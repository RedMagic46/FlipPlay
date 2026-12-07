<?php

namespace Tests\Feature;

use App\Models\Media;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CreatorStudioApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function loginAs(string $email): string
    {
        $response = $this->postJson('/api/auth/login', [
            'email' => $email,
            'password' => 'password123',
        ]);

        return $response->json('data.access_token');
    }

    public function test_creator_studio_rejects_unauthenticated_requests(): void
    {
        $media = Media::firstOrFail();

        $this->getJson('/api/creator/media')->assertStatus(401);
        $this->postJson('/api/creator/media', [])->assertStatus(401);
        $this->getJson("/api/creator/media/{$media->id}")->assertStatus(401);
        $this->patchJson("/api/creator/media/{$media->id}", [])->assertStatus(401);
        $this->deleteJson("/api/creator/media/{$media->id}")->assertStatus(401);
        $this->postJson("/api/creator/media/{$media->id}/thumbnail", [])->assertStatus(401);
    }

    public function test_creator_studio_rejects_user_role_with_403(): void
    {
        $userToken = $this->loginAs('naufal@flipplay.test');
        $media = Media::firstOrFail();

        $this->withToken($userToken)->getJson('/api/creator/media')->assertStatus(403);
        $this->withToken($userToken)->postJson('/api/creator/media', [
            'title' => 'Unauthorized Movie',
            'type' => 'Movie',
            'genre' => 'Action',
            'release_year' => 2025,
            'duration' => 110,
        ])->assertStatus(403);
        $this->withToken($userToken)->getJson("/api/creator/media/{$media->id}")->assertStatus(403);
        $this->withToken($userToken)->patchJson("/api/creator/media/{$media->id}", [
            'title' => 'Hacked Title',
        ])->assertStatus(403);
        $this->withToken($userToken)->deleteJson("/api/creator/media/{$media->id}")->assertStatus(403);
        $this->withToken($userToken)->postJson("/api/creator/media/{$media->id}/thumbnail", [])->assertStatus(403);
    }

    public function test_creator_can_create_media_with_thumbnail_upload(): void
    {
        Storage::fake('public');
        $creatorToken = $this->loginAs('creator@flipplay.test');
        $file = UploadedFile::fake()->image('dune_poster.jpg', 800, 1200);

        $response = $this->withToken($creatorToken)->post('/api/creator/media', [
            'title' => 'Dune: Part Two',
            'type' => 'Movie',
            'genre' => 'Sci-Fi',
            'release_year' => 2024,
            'duration' => 166,
            'description' => 'Paul Atreides unites with Chani and the Fremen.',
            'thumbnail' => $file,
        ], ['Accept' => 'application/json']);

        $response->assertStatus(201)
            ->assertJson([
                'status' => 'success',
                'data' => [
                    'title' => 'Dune: Part Two',
                ],
            ]);

        $thumbnailPath = $response->json('data.thumbnail');
        $thumbnailUrl = $response->json('data.thumbnail_url');

        $this->assertNotNull($thumbnailPath);
        $this->assertStringContainsString('/storage/thumbnails/', $thumbnailUrl);
        Storage::disk('public')->assertExists($thumbnailPath);
    }

    public function test_creator_can_list_show_update_and_delete_media_with_thumbnail(): void
    {
        Storage::fake('public');
        $creatorToken = $this->loginAs('creator@flipplay.test');

        $createResponse = $this->withToken($creatorToken)->post('/api/creator/media', [
            'title' => 'Avatar: The Way of Water',
            'type' => 'Movie',
            'genre' => 'Sci-Fi',
            'release_year' => 2022,
            'duration' => 192,
            'thumbnail' => UploadedFile::fake()->image('avatar1.png'),
        ], ['Accept' => 'application/json']);

        $createResponse->assertStatus(201);
        $mediaId = $createResponse->json('data.id');
        $oldThumbnail = $createResponse->json('data.thumbnail');
        Storage::disk('public')->assertExists($oldThumbnail);

        $this->withToken($creatorToken)
            ->getJson('/api/creator/media')
            ->assertStatus(200)
            ->assertJsonFragment(['title' => 'Avatar: The Way of Water']);

        $this->withToken($creatorToken)
            ->getJson("/api/creator/media/{$mediaId}")
            ->assertStatus(200)
            ->assertJsonPath('data.id', $mediaId);

        $uploadResponse = $this->withToken($creatorToken)->post(
            "/api/creator/media/{$mediaId}/thumbnail",
            ['thumbnail' => UploadedFile::fake()->image('avatar2.webp')],
            ['Accept' => 'application/json']
        );

        $uploadResponse->assertStatus(200);
        $newThumbnail = $uploadResponse->json('data.thumbnail');
        $this->assertNotEquals($oldThumbnail, $newThumbnail);
        Storage::disk('public')->assertMissing($oldThumbnail);
        Storage::disk('public')->assertExists($newThumbnail);

        $this->withToken($creatorToken)
            ->patchJson("/api/creator/media/{$mediaId}", ['duration' => 195])
            ->assertStatus(200)
            ->assertJsonPath('data.duration', 195);

        $this->withToken($creatorToken)
            ->deleteJson("/api/creator/media/{$mediaId}")
            ->assertStatus(200);

        $this->assertDatabaseMissing('media', ['id' => $mediaId]);
        Storage::disk('public')->assertMissing($newThumbnail);
    }

    public function test_thumbnail_upload_rejects_invalid_file_type_and_oversized_file(): void
    {
        Storage::fake('public');
        $creatorToken = $this->loginAs('creator@flipplay.test');
        $media = Media::firstOrFail();

        $invalidFile = UploadedFile::fake()->create('document.pdf', 100, 'application/pdf');
        $this->withToken($creatorToken)->post(
            "/api/creator/media/{$media->id}/thumbnail",
            ['thumbnail' => $invalidFile],
            ['Accept' => 'application/json']
        )->assertStatus(422)->assertJsonValidationErrors(['thumbnail']);

        $oversizedImage = UploadedFile::fake()->image('huge.jpg')->size(3072);
        $this->withToken($creatorToken)->post(
            "/api/creator/media/{$media->id}/thumbnail",
            ['thumbnail' => $oversizedImage],
            ['Accept' => 'application/json']
        )->assertStatus(422)->assertJsonValidationErrors(['thumbnail']);

        $this->withToken($creatorToken)->postJson(
            "/api/creator/media/{$media->id}/thumbnail",
            []
        )->assertStatus(422)->assertJsonValidationErrors(['thumbnail']);
    }
}
