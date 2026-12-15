<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\AI\SpeciesIdentificationService;
use Illuminate\Http\UploadedFile;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class IdentificationWorkspaceTest extends TestCase
{
    public function test_guests_can_preview_but_analysis_requires_a_user_and_valid_image(): void
    {
        $this->mock(SpeciesIdentificationService::class)->shouldNotReceive('identify');

        $this->get('/identify')->assertOk()
            ->assertSee('accept="image/jpeg,image/png,image/webp"', false)
            ->assertSee(route('user.login'))
            ->assertSee('id="identify-result" hidden', false);

        $this->postJson('/api/user/identify')->assertUnauthorized();

        Sanctum::actingAs(User::factory()->make(['id' => 1]));
        $this->postJson('/api/user/identify')->assertUnprocessable()->assertJsonValidationErrors('image');
        $this->postJson('/api/user/identify', [
            'image' => UploadedFile::fake()->createWithContent('photo.jpg', 'invalid image'),
        ])->assertUnprocessable()->assertJsonValidationErrors('image');
    }
}
