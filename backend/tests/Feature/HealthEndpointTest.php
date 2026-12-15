<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Monolog\Formatter\JsonFormatter;
use Monolog\Handler\StreamHandler;
use RuntimeException;
use Tests\TestCase;

class HealthEndpointTest extends TestCase
{
    public function test_stdout_logging_channel_uses_json_formatter_and_php_stdout(): void
    {
        $channel = config('logging.channels.stdout');

        $this->assertIsArray($channel);
        $this->assertSame('monolog', $channel['driver']);
        $this->assertSame(StreamHandler::class, $channel['handler']);
        $this->assertSame('php://stdout', $channel['handler_with']['stream']);
        $this->assertSame(JsonFormatter::class, $channel['formatter']);
    }

    public function test_health_endpoint_returns_200_when_database_and_cache_are_healthy(): void
    {
        $this->getJson('/health')
            ->assertStatus(200)
            ->assertExactJson([
                'status' => 'healthy',
                'checks' => [
                    'database' => 'ok',
                    'cache' => 'ok',
                ],
            ]);
    }

    public function test_api_health_endpoint_returns_200_when_database_and_cache_are_healthy(): void
    {
        $this->getJson('/api/health')
            ->assertStatus(200)
            ->assertExactJson([
                'status' => 'healthy',
                'checks' => [
                    'database' => 'ok',
                    'cache' => 'ok',
                ],
            ]);
    }

    public function test_health_endpoint_returns_503_and_logs_error_when_database_fails(): void
    {
        Log::spy();
        DB::shouldReceive('select')
            ->once()
            ->with('SELECT 1')
            ->andThrow(new RuntimeException('Connection refused'));
        DB::shouldReceive('purge')->once();

        $this->getJson('/health')
            ->assertStatus(503)
            ->assertExactJson([
                'status' => 'unhealthy',
                'checks' => [
                    'database' => 'error',
                    'cache' => 'ok',
                ],
                'failed_components' => ['database'],
            ]);

        Log::shouldHaveReceived('error')->once()->withArgs(
            fn (string $message, array $context) => $message === 'Health check failed'
                && $context['actor'] === 'system'
                && $context['action'] === 'health.check'
                && str_contains($context['reason'], 'database')
        );
    }

    public function test_health_endpoint_returns_503_and_logs_error_when_cache_fails(): void
    {
        Log::spy();
        Cache::shouldReceive('put')
            ->once()
            ->with('health_check', 'ok', 10)
            ->andThrow(new RuntimeException('Cache unavailable'));

        $this->getJson('/health')
            ->assertStatus(503)
            ->assertExactJson([
                'status' => 'unhealthy',
                'checks' => [
                    'database' => 'ok',
                    'cache' => 'error',
                ],
                'failed_components' => ['cache'],
            ]);

        Log::shouldHaveReceived('error')->once()->withArgs(
            fn (string $message, array $context) => $message === 'Health check failed'
                && $context['actor'] === 'system'
                && $context['action'] === 'health.check'
                && str_contains($context['reason'], 'cache')
        );
    }
}
