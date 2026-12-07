<?php

declare(strict_types=1);

namespace MauticPlugin\MauticBulkoBundle\Tests\Unit;

use MauticPlugin\MauticBulkoBundle\Mailer\BulkoTransportFactory;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Mailer\Exception\UnsupportedSchemeException;
use Symfony\Component\Mailer\Transport\Dsn;
use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport;

final class BulkoTransportFactoryTest extends TestCase
{
    private BulkoTransportFactory $factory;

    protected function setUp(): void
    {
        $this->factory = new BulkoTransportFactory();
    }

    /**
     * @return iterable<string, array{string, bool}>
     */
    public static function supportedProvider(): iterable
    {
        yield 'bulko' => ['bulko://u:p@default', true];
        yield 'bulko+smtp' => ['bulko+smtp://u:p@default', true];
        yield 'bulko+smtps' => ['bulko+smtps://u:p@default', true];
        yield 'plain smtp' => ['smtp://u:p@default', false];
        yield 'sendgrid' => ['sendgrid+smtp://u:p@default', false];
    }

    #[DataProvider('supportedProvider')]
    public function testSupports(string $dsn, bool $expected): void
    {
        self::assertSame($expected, $this->factory->supports(Dsn::fromString($dsn)));
    }

    public function testDefaultsToStarttlsOnPort587(): void
    {
        $transport = $this->factory->create(Dsn::fromString('bulko+smtp://user:secret@default'));

        self::assertInstanceOf(EsmtpTransport::class, $transport);
        self::assertSame('smtp.bulko.io', $transport->getStream()->getHost());
        self::assertSame(587, $transport->getStream()->getPort());
        self::assertFalse($transport->getStream()->isTLS());
        self::assertSame('user', $transport->getUsername());
        self::assertSame('secret', $transport->getPassword());
    }

    public function testCustomPort(): void
    {
        $transport = $this->factory->create(Dsn::fromString('bulko+smtp://u:p@default:2525'));

        self::assertSame(2525, $transport->getStream()->getPort());
        self::assertFalse($transport->getStream()->isTLS());
    }

    public function testSmtpsUsesImplicitTlsOnPort465(): void
    {
        $transport = $this->factory->create(Dsn::fromString('bulko+smtps://u:p@default'));

        self::assertSame(465, $transport->getStream()->getPort());
        self::assertTrue($transport->getStream()->isTLS());
    }

    public function testExplicitHostIsKept(): void
    {
        $transport = $this->factory->create(Dsn::fromString('bulko+smtp://u:p@127.0.0.1:1025'));

        self::assertSame('127.0.0.1', $transport->getStream()->getHost());
        self::assertSame(1025, $transport->getStream()->getPort());
    }

    public function testCredentialsAreUrlDecoded(): void
    {
        $transport = $this->factory->create(Dsn::fromString('bulko+smtp://smtp_abc:p%40ss%2Fw%3Ard@default'));

        self::assertSame('smtp_abc', $transport->getUsername());
        self::assertSame('p@ss/w:rd', $transport->getPassword());
    }

    public function testUnsupportedSchemeThrows(): void
    {
        $this->expectException(UnsupportedSchemeException::class);
        $this->factory->create(Dsn::fromString('smtp://u:p@default'));
    }
}
