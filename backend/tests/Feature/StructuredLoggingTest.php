<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class StructuredLoggingTest extends TestCase
{
    use RefreshDatabase;

    public function test_create_note_writes_structured_info_log(): void
    {
        Log::spy();
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->postJson('/api/notes', ['title' => 'Catatan Uji', 'content' => 'Isi'])
            ->assertStatus(201);

        Log::shouldHaveReceived('info')->once()->withArgs(
            fn (string $message, array $context) => $message === 'Note created'
                && $context['actor'] === 'user:'.$user->id
                && $context['action'] === 'note.store'
                && isset($context['reason'])
        );
    }

    public function test_validation_failure_writes_structured_warning_log_without_sensitive_data(): void
    {
        Log::spy();
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->postJson('/api/notes', [])
            ->assertStatus(422);

        Log::shouldHaveReceived('warning')->once()->withArgs(
            fn (string $message, array $context) => $message === 'Input validation failed'
                && $context['actor'] === 'user:'.$user->id
                && $context['action'] === 'POST /api/notes'
                && str_contains($context['reason'], 'title')
        );
    }

    public function test_failed_login_writes_structured_warning_log_without_credentials(): void
    {
        Log::spy();
        User::factory()->create(['email' => 'rahasia@example.com', 'password' => 'password123']);

        $this->postJson('/api/login', [
            'email' => 'rahasia@example.com',
            'password' => 'salah-sekali',
        ])->assertStatus(401);

        Log::shouldHaveReceived('warning')->once()->withArgs(
            function (string $message, array $context): bool {
                $serialized = json_encode($context);

                return $message === 'User login failed'
                    && $context['actor'] === 'guest'
                    && $context['action'] === 'auth.login'
                    && ! str_contains($serialized, 'rahasia@example.com')
                    && ! str_contains($serialized, 'salah-sekali');
            }
        );
    }
}
