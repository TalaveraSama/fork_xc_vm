<?php

declare(strict_types=1);

namespace Yaxun\Core\Security;

/**
 * RequestSecurity — Centralized HTTP session, header, CSRF same-origin, and redirect guards.
 *
 * @package Yaxun_Core_Security
 * @license AGPL-3.0 https://www.gnu.org/licenses/agpl-3.0.html
 */
final class RequestSecurity {

    /**
     * Detect whether the current HTTP request arrived over TLS (direct or reverse-proxy).
     */
    public static function isHttps(): bool {
        if (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') {
            return true;
        }
        if (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443) {
            return true;
        }
        if (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower((string) $_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https') {
            return true;
        }
        return false;
    }

    /**
     * Start a PHP session with hardened cookie and strict-ID flags.
     */
    public static function startSecureSession(): void {
        if (session_status() !== PHP_SESSION_NONE) {
            return;
        }
        if (headers_sent()) {
            @session_start();
            return;
        }

        session_start([
            'use_strict_mode'  => 1,
            'use_only_cookies' => 1,
            'cookie_httponly'  => true,
            'cookie_secure'    => self::isHttps(),
            'cookie_samesite'  => 'Lax',
        ]);
    }

    /**
     * Regenerate the session identifier after privilege changes (login / 2FA).
     */
    public static function regenerateSession(): void {
        if (session_status() === PHP_SESSION_ACTIVE && !headers_sent()) {
            @session_regenerate_id(true);
        }
    }

    /**
     * Emit defensive HTTP headers for Admin, Reseller, and Web Player panel responses.
     *
     * - X-Frame-Options: SAMEORIGIN preserves internal modal iframes while blocking clickjacking.
     * - Referrer-Policy: same-origin prevents secret access-code paths (/<code>/...) from leaking
     *   in the Referer header to external sites.
     * - X-Content-Type-Options: nosniff blocks MIME-sniffing attacks.
     */
    public static function sendPanelSecurityHeaders(): void {
        if (PHP_SAPI === 'cli' || headers_sent()) {
            return;
        }
        header('X-Frame-Options: SAMEORIGIN');
        header('X-Content-Type-Options: nosniff');
        header('Referrer-Policy: same-origin');
    }

    /**
     * Enforce Same-Origin verification on state-changing HTTP methods (POST/PUT/DELETE/PATCH).
     *
     * Verifies the Origin header (or Referer fallback) matches the current Host header.
     * Requests from CLI or safe methods (GET/HEAD/OPTIONS) pass through untouched.
     */
    public static function enforceSameOriginMutation(): void {
        if (PHP_SAPI === 'cli') {
            return;
        }

        $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
        if (in_array($method, ['GET', 'HEAD', 'OPTIONS'], true)) {
            return;
        }

        $rawHost = trim((string) ($_SERVER['HTTP_HOST'] ?? ''));
        if ($rawHost === '') {
            return;
        }
        $expectedHost = strtolower((string) preg_replace('/:\d+$/', '', $rawHost));

        $origin = trim((string) ($_SERVER['HTTP_ORIGIN'] ?? ''));
        if ($origin !== '') {
            if (strtolower($origin) === 'null') {
                self::denyCrossOrigin();
            }
            $originHost = strtolower((string) parse_url($origin, PHP_URL_HOST));
            if ($originHost === '' || $originHost !== $expectedHost) {
                self::denyCrossOrigin();
            }
            return;
        }

        $referer = trim((string) ($_SERVER['HTTP_REFERER'] ?? ''));
        if ($referer !== '') {
            $refererHost = strtolower((string) parse_url($referer, PHP_URL_HOST));
            if ($refererHost === '' || $refererHost !== $expectedHost) {
                self::denyCrossOrigin();
            }
        }
    }

    /**
     * Sanitize a login `referrer` page slug so it can never trigger an Open Redirect
     * or scheme/header injection.
     */
    public static function sanitizePageSlug(?string $slug, string $default = 'dashboard'): string {
        if ($slug === null || $slug === '') {
            return $default;
        }
        $trimmed = str_replace(["\r", "\n", "\0", '\\'], '', trim($slug));
        if (strpos($trimmed, '://') !== false || strncmp($trimmed, '//', 2) === 0 || strpos($trimmed, '..') !== false) {
            return $default;
        }
        $clean = basename($trimmed, '.php');
        if ($clean === '' || strtolower($clean) === 'login' || !preg_match('/^[A-Za-z0-9_-]+$/', $clean)) {
            return $default;
        }
        return $clean;
    }

    /**
     * Terminate a cross-origin state-changing request with HTTP 403.
     */
    private static function denyCrossOrigin(): never {
        if (!headers_sent()) {
            http_response_code(403);
            header('Content-Type: application/json; charset=UTF-8');
        }
        echo json_encode([
            'status' => 0,
            'result' => false,
            'error'  => 'Cross-origin request blocked.',
        ]);
        exit();
    }
}
