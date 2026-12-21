<?php

declare(strict_types=1);

namespace MauticPlugin\MauticBulkoBundle\Tests\Unit;

use MauticPlugin\MauticBulkoBundle\Mailer\ProbeTransport;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Mailer\Exception\TransportException;

final class TlsEsmtpTransportTest extends TestCase
{
    public function testRefusesToLogInWhenServerDoesNotOfferStarttls(): void
    {
        $log     = tempnam(sys_get_temp_dir(), 'smtp');
        $process = proc_open(
            [PHP_BINARY, __DIR__.'/../Fixtures/fake_smtp_server.php', $log],
            [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $pipes
        );
        self::assertIsResource($process);

        try {
            $port = (int) trim((string) fgets($pipes[1]));
            self::assertGreaterThan(0, $port);

            $transport = new ProbeTransport('127.0.0.1', $port, false);
            $transport->setUsername('user');
            $transport->setPassword('secret');

            try {
                $transport->probe();
                self::fail('probe() must fail when STARTTLS is not offered');
            } catch (TransportException $e) {
                self::assertStringContainsString('STARTTLS', $e->getMessage());
            }

            $received = (string) file_get_contents($log);
            self::assertStringContainsString('EHLO', $received);
            self::assertStringNotContainsString('AUTH', $received, 'credentials must not be sent in plain text');
            self::assertStringNotContainsString('MAIL FROM', $received);
        } finally {
            proc_terminate($process);
            proc_close($process);
            @unlink($log);
        }
    }
}
