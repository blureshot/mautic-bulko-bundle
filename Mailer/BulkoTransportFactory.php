<?php

declare(strict_types=1);

namespace MauticPlugin\MauticBulkoBundle\Mailer;

use Symfony\Component\Mailer\Exception\UnsupportedSchemeException;
use Symfony\Component\Mailer\Transport\AbstractTransportFactory;
use Symfony\Component\Mailer\Transport\Dsn;
use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport;
use Symfony\Component\Mailer\Transport\TransportInterface;

/**
 * Mailer transport for the Bulko SMTP relay.
 *
 * DSN examples (set in Mautic: Configuration > Email Settings):
 *   bulko+smtp://USERNAME:PASSWORD@default          smtp.bulko.io:587, STARTTLS
 *   bulko+smtp://USERNAME:PASSWORD@default:2525     smtp.bulko.io:2525, STARTTLS
 *   bulko+smtps://USERNAME:PASSWORD@default         smtp.bulko.io:465, implicit TLS
 *   bulko://USERNAME:PASSWORD@default               same as bulko+smtp
 *
 * "default" as host means smtp.bulko.io; any other host is used as is.
 */
final class BulkoTransportFactory extends AbstractTransportFactory
{
    public const HOST          = 'smtp.bulko.io';
    public const PORT_STARTTLS = 587;
    public const PORT_TLS      = 465;

    public function create(Dsn $dsn): TransportInterface
    {
        $scheme = $dsn->getScheme();

        if (!\in_array($scheme, $this->getSupportedSchemes(), true)) {
            throw new UnsupportedSchemeException($dsn, 'bulko', $this->getSupportedSchemes());
        }

        $implicitTls = 'bulko+smtps' === $scheme;
        $host        = 'default' === $dsn->getHost() ? self::HOST : $dsn->getHost();
        $port        = $dsn->getPort($implicitTls ? self::PORT_TLS : self::PORT_STARTTLS);

        // With $tls = false Symfony still upgrades the connection with STARTTLS when the server offers it.
        $transport = new EsmtpTransport($host, $port, $implicitTls, $this->dispatcher, $this->logger);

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
