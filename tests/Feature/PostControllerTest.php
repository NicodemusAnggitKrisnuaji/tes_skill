<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Post;
use Illuminate\Foundation\Testing\RefreshDatabase;

class PostControllerTest extends TestCase
{
    use RefreshDatabase;

    #[\PHPUnit\Framework\Attributes\Test]
    public function anyone_can_see_published_posts_index()
    {
        Post::factory()->count(20)->create(['published_at' => now()]);

        $response = $this->getJson('/posts');

        $response->assertStatus(200)
            ->assertJsonStructure(['data' => [
                '*' => [ 
                    'id',
                    'user_id',
                    'title',
                    'content',
                    'is_draft',
                    'published_at',
                    'created_at',
                    'updated_at',
                ]
            ]
        ]);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function anyone_can_view_a_published_post()
    {
        $post = Post::factory()->create(['published_at' => now()]);

        $response = $this->getJson("/posts/{$post->id}");

        $response->assertStatus(200)
            ->assertJsonFragment(['id' => $post->id]);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function draft_or_scheduled_post_returns_404()
    {
        $draft = Post::factory()->create(['published_at' => null]);

        $response = $this->getJson("/posts/{$draft->id}");

        $response->assertStatus(404);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function authenticated_user_can_create_post()
    {
        $user = User::factory()->create();

        $data = [
            'title' => 'Test Post',
            'content' => 'This is a test content',
            'published_at' => now()->toDateTimeString(),
        ];

        $response = $this->actingAs($user)->postJson('/posts', $data);

        $response->assertStatus(201)
            ->assertJsonFragment(['title' => 'Test Post']);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function only_owner_can_update_post()
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();

        $post = Post::factory()->create(['user_id' => $owner->id]);

        // Owner can update
        $this->actingAs($owner)->putJson("/posts/{$post->id}", [
            'title' => 'Updated',
            'content' => 'Updated content',
        ])->assertStatus(200)
            ->assertJsonFragment(['title' => 'Updated']);

        // Non-owner cannot update
        $this->actingAs($otherUser)->putJson("/posts/{$post->id}", [
            'title' => 'Hacked',
            'content' => 'Hacked content',
        ])->assertStatus(403);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function only_owner_can_delete_post()
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();

        $post = Post::factory()->create(['user_id' => $owner->id]);

        // Non-owner cannot delete
        $this->actingAs($otherUser)->deleteJson("/posts/{$post->id}")
            ->assertStatus(403);

        // Owner can delete
        $this->actingAs($owner)->deleteJson("/posts/{$post->id}")
            ->assertStatus(204);
    }
}
