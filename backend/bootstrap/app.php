<?php

use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->redirectGuestsTo(fn (Request $request) => $request->is('api/*') ? null : '/login');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->dontReport([
            QueryException::class,
            PDOException::class,
        ]);

        $exceptions->render(function (ValidationException $e, Request $request) {
            $actor = auth()->hasUser() ? 'user:'.auth()->id() : 'guest';

            Log::warning('Input validation failed', [
                'actor' => $actor,
                'action' => $request->method().' /'.ltrim($request->path(), '/'),
                'reason' => 'Validasi input gagal pada field: '.implode(', ', array_keys($e->errors())),
            ]);

            return null;
        });

        $exceptions->render(function (QueryException|PDOException $e, Request $request) {
            $actor = auth()->hasUser() ? 'user:'.auth()->id() : 'guest';
            $sqlState = (string) ($e->getCode() ?: 'unknown');

            Log::error('Database query or connection failed', [
                'actor' => $actor,
                'action' => $request->method().' /'.ltrim($request->path(), '/'),
                'reason' => 'Koneksi atau eksekusi query database gagal (SQLSTATE: '.$sqlState.')',
            ]);

            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'message' => 'Layanan database sedang tidak tersedia',
                ], 503);
            }

            return null;
        });
    })->create();
