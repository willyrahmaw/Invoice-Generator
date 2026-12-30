<?php

namespace App\Http\Middleware;

use App\Models\BannedIp;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class KeamananAplikasi
{
    /**
     * Pola path sensitif yang sering dipindai scanner atau AI hacking agent.
     *
     * @var array<int, string>
     */
    private const PATH_TERLARANG = [
        '.env',
        '.git',
        '.svn',
        '.htaccess',
        '.ssh',
        'wp-admin',
        'wp-login',
        'wp-content',
        'xmlrpc.php',
        'phpmyadmin',
        'pma',
        'adminer',
        'composer.json',
        'composer.lock',
        'artisan',
        'vendor/',
        'etc/passwd',
        'proc/self',
    ];

    /**
     * User-Agent scanner / exploit tool yang langsung ditolak.
     *
     * @var array<int, string>
     */
    private const AGENT_BERBAHAYA = [
        'sqlmap',
        'nikto',
        'nuclei',
        'nmap',
        'masscan',
        'dirbuster',
        'gobuster',
        'wpscan',
        'acunetix',
        'nessus',
        'burpsuite',
        'hydra',
        'wfuzz',
        'ffuf',
        'zgrab',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $ip = (string) ($request->ip() ?? '');

        if (BannedIp::apakahDiblokir($ip)) {
            return $this->responsIpDiblokir();
        }

        if ($alasan = $this->deteksiAncaman($request)) {
            if ($request->user() !== null && $request->isMethod('GET')) {
                Log::warning('Permintaan GET mencurigakan dari pengguna terautentikasi ditolak tanpa ban IP.', [
                    'ip' => $ip,
                    'user_id' => $request->user()->id,
                    'alasan' => $alasan,
                    'path' => $request->path(),
                ]);

                return $this->responsIpDiblokir();
            }

            BannedIp::ban($ip, $alasan, 'scripting_attack', $request->userAgent());

            Log::warning('Permintaan mencurigakan diblokir & IP di-ban oleh KeamananAplikasi.', [
                'ip' => $ip,
                'alasan' => $alasan,
                'method' => $request->method(),
                'path' => $request->path(),
                'user_agent' => $request->userAgent(),
            ]);

            return $this->responsIpDiblokir();
        }

        /** @var Response $response */
        $response = $next($request);

        return $this->terapkanSecurityHeaders($response);
    }

    private function deteksiAncaman(Request $request): ?string
    {
        $pathLower = strtolower(urldecode($request->path()));
        foreach (self::PATH_TERLARANG as $pola) {
            if (str_contains($pathLower, $pola)) {
                return 'Probing path sensitif: '.$pola;
            }
        }

        $uaLower = strtolower((string) ($request->userAgent() ?? ''));
        foreach (self::AGENT_BERBAHAYA as $agent) {
            if (str_contains($uaLower, $agent)) {
                return 'User-Agent exploit/scanner terdeteksi: '.$agent;
            }
        }

        $rawQuery = strtolower(urldecode((string) $request->getQueryString()));
        if ($rawQuery !== '') {
            $polaSerangan = [
                '../',
                '..\\',
                '<script',
                'javascript:',
                'onerror=',
                'onload=',
                'union select',
                'union all select',
                'information_schema',
                'sleep(',
                'benchmark(',
                'waitfor delay',
            ];

            foreach ($polaSerangan as $pola) {
                if (str_contains($rawQuery, $pola)) {
                    return 'Payload scripting/injection terdeteksi: '.$pola;
                }
            }
        }

        return null;
    }

    private function responsIpDiblokir(): Response
    {
        return $this->terapkanSecurityHeaders(
            response()->view('errors.ip-banned', [], 403)
        );
    }

    private function terapkanSecurityHeaders(Response $response): Response
    {
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
        $response->headers->set('X-XSS-Protection', '1; mode=block');

        if (! $response->headers->has('Content-Security-Policy')) {
            $response->headers->set(
                'Content-Security-Policy',
                "default-src 'self'; script-src 'self' 'unsafe-inline' 'unsafe-eval'; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://fonts.bunny.net; font-src 'self' data: https://fonts.gstatic.com https://fonts.bunny.net; img-src 'self' data: blob:; connect-src 'self'; frame-ancestors 'self'; base-uri 'self'; form-action 'self';"
            );
        }

        return $response;
    }
}
