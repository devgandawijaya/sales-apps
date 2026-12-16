<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use App\Http\Middleware\IdentifyTenantMiddleware;
use App\Http\Middleware\CheckPermissionMiddleware;
use App\Http\Middleware\EnsureSuperAdminMiddleware;
use App\Http\Middleware\ApiTokenAuthMiddleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->web(append: [
            IdentifyTenantMiddleware::class,
        ]);

        $middleware->alias([
            'tenant' => IdentifyTenantMiddleware::class,
            'permission' => CheckPermissionMiddleware::class,
            'superadmin' => EnsureSuperAdminMiddleware::class,
            'api.token' => ApiTokenAuthMiddleware::class,
        ]);

        // Mobile Bearer Token endpoints do not use browser cookies/CSRF
        $middleware->validateCsrfTokens(except: [
            'api/v1/auth/*',
            'api/v1/mobile/*',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // Helper for safe redirect fallback (never blindly bounce to landing page without feedback)
        $safeBackOrDashboard = function (Request $request, string $msg, bool $withInput = false) {
            $referer = $request->headers->get('referer');
            $hasSafeReferer = $referer && $referer !== $request->fullUrl() && str_starts_with($referer, $request->getSchemeAndHttpHost());

            if ($hasSafeReferer) {
                $resp = redirect()->back()->with('error', $msg);
                return $withInput ? $resp->withInput() : $resp;
            }

            if (auth()->check()) {
                return redirect()->route('dashboard')->with('error', $msg);
            }

            return redirect()->route('login')->with('error', $msg);
        };

        // 1. NotFoundHttpException (Laravel 11 converts ModelNotFoundException -> NotFoundHttpException before render callbacks!)
        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\NotFoundHttpException $e, Request $request) {
            $prev = $e->getPrevious();
            $msg = ($prev instanceof \Illuminate\Database\Eloquent\ModelNotFoundException)
                ? \App\Support\HumanError::translate($prev)
                : ($e->getMessage() && !str_contains($e->getMessage(), 'No query results') && !str_contains($e->getMessage(), 'could not be found')
                    ? \App\Support\HumanError::sanitizeText($e->getMessage())
                    : 'Halaman atau data yang Anda cari tidak ditemukan.');

            if ($request->is('api/*') || $request->expectsJson()) {
                $errMeta = \App\Support\ErrorCode::resolve($e);
                return response()->json([
                    'success' => false,
                    'error_code' => $errMeta['error_code'],
                    'message' => $msg,
                ], 404);
            }

            return response()->view('errors.404', ['message' => $msg], 404);
        });

        // 2. MethodNotAllowedHttpException (405)
        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException $e, Request $request) {
            $msg = 'Metode permintaan tidak didukung untuk halaman ini. Silakan akses melalui tombol atau menu yang tersedia.';
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 405);
            }
            return response()->view('errors.405', ['message' => $msg], 405);
        });

        // 3. Domain Exceptions (422)
        $domainExceptions = [
            \App\Domain\Sales\Exceptions\PriceNotFoundException::class,
            \App\Domain\Sales\Exceptions\InsufficientStockException::class,
            \App\Domain\Sales\Exceptions\CreditLimitExceededException::class,
            \App\Domain\Sales\Exceptions\CustomerInactiveException::class,
            \App\Domain\Sales\Exceptions\OverdueInvoiceBlockedException::class,
            \InvalidArgumentException::class,
        ];

        foreach ($domainExceptions as $exceptionClass) {
            $exceptions->render(function (\Throwable $e, Request $request) use ($exceptionClass, $safeBackOrDashboard) {
                if (!$e instanceof $exceptionClass) {
                    return null;
                }

                $msg = \App\Support\HumanError::translate($e);
                if ($request->is('api/*') || $request->expectsJson()) {
                    $errMeta = \App\Support\ErrorCode::resolve($e);
                    return response()->json([
                        'success' => false,
                        'error_code' => $errMeta['error_code'],
                        'message' => $msg,
                    ], 422);
                }

                return $safeBackOrDashboard($request, $msg, true);
            });
        }

        // 4. Database QueryException (500 / 422 sanitized)
        $exceptions->render(function (\Illuminate\Database\QueryException $e, Request $request) use ($safeBackOrDashboard) {
            Log::error('Database QueryException: ' . $e->getMessage(), ['url' => $request->fullUrl()]);
            $msg = \App\Support\HumanError::translate($e);
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 500);
            }
            return $safeBackOrDashboard($request, $msg, true);
        });

        // 5. Generic HTTP Exceptions (403, 419, 429, 503) for JSON APIs
        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $e, Request $request) {
            $status = $e->getStatusCode();
            $defaultMessages = [
                403 => 'Akses ditolak. Anda tidak memiliki izin untuk membuka halaman atau tindakan ini.',
                419 => 'Sesi halaman Anda telah kedaluwarsa. Silakan muat ulang halaman dan coba lagi.',
                429 => 'Terlalu banyak permintaan dalam waktu singkat. Mohon tunggu sebentar lalu coba kembali.',
                503 => 'Layanan sedang dalam pemeliharaan sementara. Silakan coba beberapa saat lagi.',
            ];
            $msg = $e->getMessage() ? \App\Support\HumanError::sanitizeText($e->getMessage()) : ($defaultMessages[$status] ?? 'Terjadi kendala saat memproses permintaan Anda.');

            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $msg], $status);
            }

            if (view()->exists("errors.{$status}")) {
                return response()->view("errors.{$status}", ['message' => $msg], $status);
            }

            return null;
        });

        // 6. Catch-all fallback for unhandled technical exceptions (never leak raw stack traces when debug is off or on APIs)
        $exceptions->render(function (\Throwable $e, Request $request) {
            if ($e instanceof \Illuminate\Validation\ValidationException
                || $e instanceof \Illuminate\Auth\AuthenticationException
                || $e instanceof \Symfony\Component\HttpKernel\Exception\HttpExceptionInterface) {
                return null;
            }

            $traceId = substr((string) \Illuminate\Support\Str::uuid(), 0, 8);
            Log::error('Unhandled Exception: ' . $e->getMessage(), [
                'trace_id' => $traceId,
                'exception' => get_class($e),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'url' => $request->fullUrl(),
                'user_id' => auth()->id(),
            ]);

            $msg = \App\Support\HumanError::translate($e);

            if ($request->is('api/*') || $request->expectsJson()) {
                $errMeta = \App\Support\ErrorCode::resolve($e);
                return response()->json([
                    'success' => false,
                    'error_code' => $errMeta['error_code'],
                    'trace_id' => $traceId,
                    'message' => $msg,
                ], 500);
            }

            if (!config('app.debug')) {
                return response()->view('errors.500', ['message' => $msg], 500);
            }

            return null;
        });
    })->create();
