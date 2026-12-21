<?php

declare(strict_types=1);

namespace MauticPlugin\MauticBulkoBundle\Webhook;

/**
 * Maps a Bulko webhook event to a Mautic "do not contact" entry, or to nothing.
 *
 *   bounced (bounce_type hard)  -> BOUNCED       Bulko has suppressed the address, so mail to it is rejected.
 *   complained                  -> UNSUBSCRIBED  Spam complaint.
 *   unsubscribed                -> UNSUBSCRIBED  One-click or link unsubscribe.
 *
 * Soft bounces, blocks, expired deliveries, delivered, replied and resubscribed events are ignored on purpose:
 * Bulko does not suppress those addresses, and a resubscribe is not turned into removing a Mautic DNC entry.
 */
final class EventMapper
{
    // Values of Mautic\LeadBundle\Entity\DoNotContact::UNSUBSCRIBED and ::BOUNCED.
    public const REASON_UNSUBSCRIBED = 1;
    public const REASON_BOUNCED      = 2;

    /**
     * @param array<string, mixed> $event decoded JSON body of the webhook request
     *
     * @return array{email: string, reason: int, comment: string}|null
     */
    public static function map(array $event): ?array
    {
        $type = $event['type'] ?? null;
        $data = $event['data'] ?? null;
        if (!\is_string($type) || !\is_array($data)) {
            return null;
        }

        $email = $data['email'] ?? null;
        if (!\is_string($email) || false === filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return null;
        }

        $detail = isset($data['response']) && \is_string($data['response']) ? self::clip($data['response']) : '';

        switch ($type) {
            case 'bounced':
                if ('hard' !== ($data['bounce_type'] ?? null)) {
                    return null;
                }

                return ['email' => $email, 'reason' => self::REASON_BOUNCED, 'comment' => 'Bulko hard bounce'.('' !== $detail ? ': '.$detail : '')];

            case 'complained':
                return ['email' => $email, 'reason' => self::REASON_UNSUBSCRIBED, 'comment' => 'Bulko: spam complaint'];

            case 'unsubscribed':
                $reason = isset($data['reason']) && \is_string($data['reason']) ? self::clip($data['reason']) : '';

                return ['email' => $email, 'reason' => self::REASON_UNSUBSCRIBED, 'comment' => 'Bulko: unsubscribed'.('' !== $reason ? ' ('.$reason.')' : '')];
        }

        return null;
    }

    private static function clip(string $text): string
    {
        $text = trim((string) preg_replace('/\s+/', ' ', $text));

        return mb_substr($text, 0, 200);
    }
}
