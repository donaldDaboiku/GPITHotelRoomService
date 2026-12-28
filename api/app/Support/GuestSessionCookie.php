<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Cookie;

final class GuestSessionCookie
{
    public const NAME = 'git_guest';

    public static function attach(JsonResponse $response, Request $request, string $plain, \DateTimeInterface $expires): JsonResponse
    {
        $minutes = max(1, (int) now()->diffInMinutes($expires, false));

        return $response->withCookie(cookie(
            self::NAME,
            $plain,
            $minutes,
            '/',
            null,
            $request->isSecure(),
            true,
            false,
            'lax',
        ));
    }

    public static function forget(JsonResponse $response): JsonResponse
    {
        return $response->withCookie(Cookie::forget(self::NAME));
    }

    public static function read(Request $request): string
    {
        $header = (string) $request->header('X-Guest-Token', '');
        if (strlen($header) >= 40) {
            return $header;
        }

        return (string) $request->cookie(self::NAME, '');
    }
}
