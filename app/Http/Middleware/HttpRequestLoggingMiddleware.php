<?php

namespace App\Http\Middleware;

use App\Models\HttpRequestLog;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Src\Telemetry\Domain\Service\SensitiveDataMasker;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class HttpRequestLoggingMiddleware
{
    public function __construct(private SensitiveDataMasker $masker) {}

    public function handle(Request $request, Closure $next): Response
    {
        $started = microtime(true);
        $requestId = (string) Str::uuid();
        $request->headers->set('X-Request-Id', $requestId);

        /** @var Response $response */
        $response = $next($request);

        try {
            $body = $request->isJson() ? $request->json()->all() : $request->request->all();
            HttpRequestLog::query()->create([
                'request_id' => $requestId,
                'method' => $request->method(),
                'path' => $this->masker->mask($request->getPathInfo()),
                'query_params' => $this->masker->mask($request->query()),
                'request_headers' => $this->masker->mask($request->headers->all()),
                'request_body' => $this->masker->mask($body),
                'status_code' => $response->getStatusCode(),
                'duration_ms' => (int) ((microtime(true) - $started) * 1000),
                'ip_address' => $request->ip(),
                'user_id' => $request->user()?->id,
                'user_agent' => $request->userAgent(),
                'created_at' => now(),
            ]);
        } catch (Throwable) {
            // Logging must never break the request.
        }

        $response->headers->set('X-Request-Id', $requestId);

        return $response;
    }
}
