<?php

declare(strict_types=1);

namespace MauticPlugin\MauticBulkoBundle\Mailer;

use Symfony\Component\Mailer\Exception\UnsupportedSchemeException;
use Symfony\Component\Mailer\Transport\AbstractTransportFactory;
use Symfony\Component\Mailer\Transport\Dsn;
use Symfony\Component\Mailer\Transport\TransportInterface;

/**
 * Mailer transport for the Bulko SMTP relay. The connection is always encrypted.
 *
 * DSN examples (set in Mautic: Configuration > Email Settings):
 *   bulko+smtps://USERNAME:PASSWORD@default         smtp.bulko.io:465, implicit TLS (recommended)
 *   bulko://USERNAME:PASSWORD@default               same as bulko+smtps
 *   bulko+smtp://USERNAME:PASSWORD@default          smtp.bulko.io:587, STARTTLS required before login
 *   bulko+smtp://USERNAME:PASSWORD@default:2525     smtp.bulko.io:2525, STARTTLS required before login
 *
 * "default" as host means smtp.bulko.io; any other host is used as is.
 * With bulko+smtp the login is only sent after a successful STARTTLS upgrade; if the server does not
 * offer STARTTLS the connection is refused (no fallback to plain text). Port 465 always means implicit TLS.
 */
final class BulkoTransportFactory extends AbstractTransportFactory
{
    public const HOST          = 'smtp.bulko.io';
    public const PORT_STARTTLS = 587;
    public const PORT_TLS      = 465;

    /**
     * @return array{host: string, port: int, implicitTls: bool}
     */
    public static function resolveEndpoint(Dsn $dsn): array
    {
        $startTls    = 'bulko+smtp' === $dsn->getScheme();
        $host        = 'default' === $dsn->getHost() ? self::HOST : $dsn->getHost();
        $port        = $dsn->getPort($startTls ? self::PORT_STARTTLS : self::PORT_TLS);
        $implicitTls = !$startTls || self::PORT_TLS === $port;

        return ['host' => $host, 'port' => $port, 'implicitTls' => $implicitTls];
    }

    public function create(Dsn $dsn): TransportInterface
    {
        $scheme = $dsn->getScheme();

        if (!\in_array($scheme, $this->getSupportedSchemes(), true)) {
            throw new UnsupportedSchemeException($dsn, 'bulko', $this->getSupportedSchemes());
        }

        ['host' => $host, 'port' => $port, 'implicitTls' => $implicitTls] = self::resolveEndpoint($dsn);

        $transport = new TlsEsmtpTransport($host, $port, $implicitTls, $this->dispatcher, $this->logger);

        if (null !== $dsn->getUser()) {
            $transport->setUsername($this->getUser($dsn));
        }
        if (null !== $dsn->getPassword()) {
            $transport->setPassword($this->getPassword($dsn));
        }

        return $transport;
    }

    /**
     * @return string[]
     */
    protected function getSupportedSchemes(): array
    {
        return ['bulko', 'bulko+smtp', 'bulko+smtps'];
    }
}
