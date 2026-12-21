<?php

declare(strict_types=1);

namespace MauticPlugin\MauticBulkoBundle\Tests\Unit;

use MauticPlugin\MauticBulkoBundle\Webhook\EventMapper;
use MauticPlugin\MauticBulkoBundle\Webhook\SignatureVerifier;
use PHPUnit\Framework\TestCase;

final class WebhookTest extends TestCase
{
    private const SECRET = 'whsec_test_secret';

    private function header(string $body, int $t, string $secret = self::SECRET): string
    {
        return 't='.$t.',v1='.hash_hmac('sha256', $t.'.'.$body, $secret);
    }

    public function testValidSignature(): void
    {
        $body = '{"id":"evt_1","type":"bounced"}';

        self::assertTrue(SignatureVerifier::verify($this->header($body, 1764950400), $body, self::SECRET, 1764950500));
    }

    public function testWrongSecretBodyOrAgeIsRejected(): void
    {
        $body = '{"id":"evt_1"}';
        $t    = 1764950400;

        self::assertFalse(SignatureVerifier::verify($this->header($body, $t, 'other'), $body, self::SECRET, $t));
        self::assertFalse(SignatureVerifier::verify($this->header($body, $t), $body.' ', self::SECRET, $t));
        self::assertFalse(SignatureVerifier::verify($this->header($body, $t), $body, self::SECRET, $t + 301));
        self::assertFalse(SignatureVerifier::verify($this->header($body, $t), $body, '', $t));
    }

    public function testMalformedHeaderIsRejected(): void
    {
        foreach (['', 'garbage', 't=abc,v1=00', 't=1764950400', 'v1=00'] as $header) {
            self::assertFalse(SignatureVerifier::verify($header, '{}', self::SECRET, 1764950400), $header);
        }
    }

    public function testHardBounceMapsToBounced(): void
    {
        $action = EventMapper::map(['type' => 'bounced', 'data' => ['email' => 'nobody@example.com', 'bounce_type' => 'hard', 'response' => "550 5.1.1 User\n unknown"]]);

        self::assertSame(['email' => 'nobody@example.com', 'reason' => 2, 'comment' => 'Bulko hard bounce: 550 5.1.1 User unknown'], $action);
    }

    public function testComplaintAndUnsubscribeMapToUnsubscribed(): void
    {
        self::assertSame(1, EventMapper::map(['type' => 'complained', 'data' => ['email' => 'a@example.com']])['reason']);

        $action = EventMapper::map(['type' => 'unsubscribed', 'data' => ['email' => 'a@example.com', 'reason' => 'one-click']]);
        self::assertSame(1, $action['reason']);
        self::assertSame('Bulko: unsubscribed (one-click)', $action['comment']);
    }

    public function testOtherEventsAreIgnored(): void
    {
        foreach (['soft', 'block', 'expired', null] as $bounceType) {
            self::assertNull(EventMapper::map(['type' => 'bounced', 'data' => ['email' => 'a@example.com', 'bounce_type' => $bounceType]]));
        }
        foreach (['delivered', 'replied', 'resubscribed', 'unknown'] as $type) {
            self::assertNull(EventMapper::map(['type' => $type, 'data' => ['email' => 'a@example.com']]));
        }
        self::assertNull(EventMapper::map(['type' => 'complained', 'data' => ['email' => 'not an address']]));
        self::assertNull(EventMapper::map(['type' => 'complained']));
        self::assertNull(EventMapper::map([]));
    }
}
