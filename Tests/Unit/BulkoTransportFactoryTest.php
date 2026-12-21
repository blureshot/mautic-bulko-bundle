<?php

declare(strict_types=1);

namespace MauticPlugin\MauticBulkoBundle\Tests\Unit;

use MauticPlugin\MauticBulkoBundle\Mailer\BulkoTransportFactory;
use MauticPlugin\MauticBulkoBundle\Mailer\TlsEsmtpTransport;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Mailer\Exception\UnsupportedSchemeException;
use Symfony\Component\Mailer\Transport\Dsn;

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

    public function testBulkoSchemeDefaultsToImplicitTlsOnPort465(): void
    {
        $transport = $this->factory->create(Dsn::fromString('bulko://user:secret@default'));

        self::assertInstanceOf(TlsEsmtpTransport::class, $transport);
        self::assertSame('smtp.bulko.io', $transport->getStream()->getHost());
        self::assertSame(465, $transport->getStream()->getPort());
        self::assertTrue($transport->getStream()->isTLS());
        self::assertSame('user', $transport->getUsername());
        self::assertSame('secret', $transport->getPassword());
    }

    public function testSmtpsUsesImplicitTlsOnPort465(): void
    {
        $transport = $this->factory->create(Dsn::fromString('bulko+smtps://u:p@default'));

        self::assertSame(465, $transport->getStream()->getPort());
        self::assertTrue($transport->getStream()->isTLS());
    }

    public function testSmtpSchemeUsesStarttlsOnPort587(): void
    {
        $transport = $this->factory->create(Dsn::fromString('bulko+smtp://u:p@default'));

        self::assertInstanceOf(TlsEsmtpTransport::class, $transport);
        self::assertSame(587, $transport->getStream()->getPort());
        self::assertFalse($transport->getStream()->isTLS());
    }

    public function testCustomStarttlsPort(): void
    {
        $transport = $this->factory->create(Dsn::fromString('bulko+smtp://u:p@default:2525'));

        self::assertSame(2525, $transport->getStream()->getPort());
        self::assertFalse($transport->getStream()->isTLS());
    }

    public function testPort465IsAlwaysImplicitTls(): void
    {
        $transport = $this->factory->create(Dsn::fromString('bulko+smtp://u:p@default:465'));

        self::assertSame(465, $transport->getStream()->getPort());
        self::assertTrue($transport->getStream()->isTLS());
    }

    public function testResolveEndpoint(): void
    {
        self::assertSame(
            ['host' => 'smtp.bulko.io', 'port' => 465, 'implicitTls' => true],
            BulkoTransportFactory::resolveEndpoint(Dsn::fromString('bulko://u:p@default'))
        );
        self::assertSame(
            ['host' => 'smtp.bulko.io', 'port' => 587, 'implicitTls' => false],
            BulkoTransportFactory::resolveEndpoint(Dsn::fromString('bulko+smtp://u:p@default'))
        );
        self::assertSame(
            ['host' => 'relay.example.net', 'port' => 2525, 'implicitTls' => false],
            BulkoTransportFactory::resolveEndpoint(Dsn::fromString('bulko+smtp://u:p@relay.example.net:2525'))
        );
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
