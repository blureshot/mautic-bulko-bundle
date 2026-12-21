<?php

declare(strict_types=1);

namespace MauticPlugin\MauticBulkoBundle\Mailer;

use Psr\EventDispatcher\EventDispatcherInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport;

/**
 * EsmtpTransport that never authenticates or sends mail over an unencrypted connection.
 *
 * With implicit TLS (port 465) the stream is encrypted from the first byte, so nothing changes.
 * On a plain connection (port 587) the server must offer STARTTLS and the upgrade must succeed
 * before the login is sent. Symfony's own transport upgrades only when the server happens to offer
 * STARTTLS and otherwise continues in plain text.
 *
 * Newer Symfony versions (7.x) have this as setRequireTls(); it is used when present. On Symfony 5.4 and
 * 6.4 the EHLO/STARTTLS/AUTH sequence is driven here instead.
 */
class TlsEsmtpTransport extends EsmtpTransport
{
    public function __construct(string $host = 'localhost', int $port = 0, ?bool $tls = null, ?EventDispatcherInterface $dispatcher = null, ?LoggerInterface $logger = null)
    {
        parent::__construct($host, $port, $tls, $dispatcher, $logger);

        if (method_exists($this, 'setRequireTls')) {
            $this->setRequireTls(true);
        }
    }

    protected function doHeloCommand(): void
    {
        if (!$this->getStream()->isTLS()) {
            $ehlo = $this->executeCommand(\sprintf("EHLO %s\r\n", $this->getLocalDomain()), [250]);

            if (1 !== preg_match('/^250[ -]STARTTLS\b/mi', $ehlo)) {
                throw new TransportException('The server did not offer STARTTLS. Refusing to log in over an unencrypted connection. Use implicit TLS (port 465) instead.');
            }

            $this->executeCommand("STARTTLS\r\n", [220]);

            if (!$this->getStream()->startTLS()) {
                throw new TransportException('Unable to upgrade the connection with STARTTLS. Refusing to log in over an unencrypted connection.');
            }
        }

        // Second EHLO over the encrypted channel, then AUTH.
        parent::doHeloCommand();
    }
}
