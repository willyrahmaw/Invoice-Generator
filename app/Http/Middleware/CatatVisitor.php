<?php

namespace App\Http\Middleware;

use App\Models\VisitorLog;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class CatatVisitor
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($this->harusDicatat($request)) {
            try {
                $ua = (string) ($request->userAgent() ?? '');
                [$browser, $platform, $perangkat] = $this->parseUserAgent($ua);

                VisitorLog::create([
                    'user_id' => Auth::id(),
                    'ip_address' => (string) ($request->ip() ?? '0.0.0.0'),
                    'user_agent' => $ua !== '' ? substr($ua, 0, 1000) : null,
                    'browser' => $browser,
                    'platform' => $platform,
                    'perangkat' => $perangkat,
                    'method' => $request->method(),
                    'path' => '/'.ltrim($request->path(), '/'),
                    'url' => substr($request->fullUrl(), 0, 500),
                    'referer' => $request->headers->get('referer')
                        ? substr((string) $request->headers->get('referer'), 0, 500)
                        : null,
                    'created_at' => now(),
                ]);
            } catch (Throwable) {
                // Abaikan agar tracking tidak pernah mengganggu request utama
            }
        }

        return $response;
    }

    private function harusDicatat(Request $request): bool
    {
        if (! $request->isMethod('GET')) {
            return false;
        }

        if ($request->is('livewire/*', 'livewire-*', 'up', '_debugbar/*', 'build/*', 'storage/*')) {
            return false;
        }

        if ($request->ajax() || $request->hasHeader('X-Livewire')) {
            return false;
        }

        return true;
    }

    /**
     * @return array{0: string, 1: string, 2: string}
     */
    private function parseUserAgent(string $ua): array
    {
        $lower = strtolower($ua);

        $perangkat = match (true) {
            $ua === '' => 'Lainnya',
            str_contains($lower, 'bot') || str_contains($lower, 'crawl') || str_contains($lower, 'spider') => 'Bot',
            str_contains($lower, 'ipad') || str_contains($lower, 'tablet') => 'Tablet',
            str_contains($lower, 'mobile') || str_contains($lower, 'android') || str_contains($lower, 'iphone') => 'Mobile',
            default => 'Desktop',
        };

        $platform = match (true) {
            str_contains($lower, 'windows') => 'Windows',
            str_contains($lower, 'android') => 'Android',
            str_contains($lower, 'iphone') || str_contains($lower, 'ipad') || str_contains($lower, 'ios') => 'iOS',
            str_contains($lower, 'mac os') || str_contains($lower, 'macintosh') => 'macOS',
            str_contains($lower, 'linux') => 'Linux',
            default => 'Lainnya',
        };

        $browser = match (true) {
            str_contains($lower, 'edg/') || str_contains($lower, 'edge') => 'Edge',
            str_contains($lower, 'opr/') || str_contains($lower, 'opera') => 'Opera',
            str_contains($lower, 'chrome/') && ! str_contains($lower, 'edg/') => 'Chrome',
            str_contains($lower, 'firefox/') => 'Firefox',
            str_contains($lower, 'safari/') && ! str_contains($lower, 'chrome/') => 'Safari',
            str_contains($lower, 'curl') || str_contains($lower, 'postman') => 'API Client',
            default => 'Lainnya',
        };

        return [$browser, $platform, $perangkat];
    }
}
