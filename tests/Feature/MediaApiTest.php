<?php

namespace Tests\Feature;

use App\Models\Media;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MediaApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_can_get_all_media_list_publicly(): void
    {
        $response = $this->getJson('/api/media');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'status',
                'message',
                'count',
                'data' => [
                    '*' => [
                        'id',
                        'creator_id',
                        'title',
                        'type',
                        'genre',
                        'release_year',
                        'duration',
                        'description',
                        'thumbnail',
                        'thumbnail_url',
                        'created_at',
                        'updated_at',
                    ],
                ],
            ])
            ->assertJson([
                'status' => 'success',
            ]);
    }

    public function test_can_filter_media_by_search_keyword(): void
    {
        $response = $this->getJson('/api/media?search=Inception');

        $response->assertStatus(200)
            ->assertJsonFragment([
                'title' => 'Inception',
            ]);
    }

    public function test_can_filter_media_by_genre(): void
    {
        $response = $this->getJson('/api/media?genre=Sci-Fi');

        $response->assertStatus(200);
        $data = $response->json('data');
        $this->assertNotEmpty($data);
        foreach ($data as $item) {
            $this->assertEquals('Sci-Fi', $item['genre']);
        }
    }

    public function test_can_show_media_detail_with_users_and_creator_relation(): void
    {
        $media = Media::where('title', 'Interstellar')->firstOrFail();

        $response = $this->getJson("/api/media/{$media->id}");

        $response->assertStatus(200)
            ->assertJsonStructure([
                'status',
                'message',
                'data' => [
                    'id',
                    'title',
                    'thumbnail_url',
                    'creator' => ['id', 'name', 'email'],
                    'users' => [
                        '*' => [
                            'id',
                            'name',
                            'email',
                            'role',
                            'membership_type',
                        ],
                    ],
                ],
            ])
            ->assertJson([
                'status' => 'success',
                'data' => [
                    'id' => $media->id,
                    'title' => 'Interstellar',
                ],
            ]);
    }

    public function test_show_non_existent_media_returns_404(): void
    {
        $response = $this->getJson('/api/media/99999');

        $response->assertStatus(404);
    }
}
