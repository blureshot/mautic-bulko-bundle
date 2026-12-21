<?php

declare(strict_types=1);

namespace MauticPlugin\MauticBulkoBundle\Webhook;

/**
 * Verifies the Bulko-Signature header of a Bulko webhook request.
 *
 * Header format: "t=<unix timestamp>,v1=<hex>" where v1 = HMAC-SHA256(secret, t + "." + raw body).
 * See the Webhooks section of https://bulko.io/api/v1/openapi.yaml
 */
final class SignatureVerifier
{
    public const TOLERANCE_SECONDS = 300;

    public static function verify(string $header, string $rawBody, string $secret, ?int $now = null, int $tolerance = self::TOLERANCE_SECONDS): bool
    {
        if ('' === $secret) {
            return false;
        }

        $timestamp  = null;
        $signatures = [];
        foreach (explode(',', $header) as $part) {
            $pair = explode('=', trim($part), 2);
            if (2 !== \count($pair)) {
                continue;
            }
            if ('t' === $pair[0]) {
                $timestamp = $pair[1];
            } elseif ('v1' === $pair[0]) {
                $signatures[] = $pair[1];
            }
        }

        if (null === $timestamp || 1 !== preg_match('/^\d{1,12}$/', $timestamp) || [] === $signatures) {
            return false;
        }

        if (abs(($now ?? time()) - (int) $timestamp) > $tolerance) {
            return false;
        }

        $expected = hash_hmac('sha256', $timestamp.'.'.$rawBody, $secret);
        foreach ($signatures as $signature) {
            if (hash_equals($expected, $signature)) {
                return true;
            }
        }

        return false;
    }
}
