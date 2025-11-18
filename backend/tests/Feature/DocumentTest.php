<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Document;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class DocumentTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_create_document(): void
    {
        Storage::fake('s3');

        $user = User::factory()->create();

        $file = UploadedFile::fake()->create('document.pdf', 1024, 'application/pdf');

        $response = $this->actingAs($user, 'api')
            ->postJson('/api/v1/documents', [
                'title' => 'Test Document',
                'file' => $file,
            ]);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'title',
                    'status',
                    'created_at',
                ],
            ]);

        $this->assertDatabaseHas('documents', [
            'title' => 'Test Document',
            'user_id' => $user->id,
        ]);
    }

    public function test_user_can_list_their_documents(): void
    {
        $user = User::factory()->create();

        Document::factory()->count(3)->create([
            'user_id' => $user->id,
        ]);

        $response = $this->actingAs($user, 'api')
            ->getJson('/api/v1/documents');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    '*' => ['id', 'title', 'status'],
                ],
            ])
            ->assertJsonCount(3, 'data');
    }

    public function test_user_can_view_their_document(): void
    {
        $user = User::factory()->create();

        $document = Document::factory()->create([
            'user_id' => $user->id,
            'title' => 'My Document',
        ]);

        $response = $this->actingAs($user, 'api')
            ->getJson("/api/v1/documents/{$document->id}");

        $response->assertStatus(200)
            ->assertJson([
                'data' => [
                    'id' => $document->id,
                    'title' => 'My Document',
                ],
            ]);
    }

    public function test_user_cannot_view_others_documents(): void
    {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();

        $document = Document::factory()->create([
            'user_id' => $user2->id,
        ]);

        $response = $this->actingAs($user1, 'api')
            ->getJson("/api/v1/documents/{$document->id}");

        $response->assertStatus(403);
    }

    public function test_user_can_delete_their_document(): void
    {
        $user = User::factory()->create();

        $document = Document::factory()->create([
            'user_id' => $user->id,
        ]);

        $response = $this->actingAs($user, 'api')
            ->deleteJson("/api/v1/documents/{$document->id}");

        $response->assertStatus(204);

        $this->assertSoftDeleted('documents', [
            'id' => $document->id,
        ]);
    }
}
