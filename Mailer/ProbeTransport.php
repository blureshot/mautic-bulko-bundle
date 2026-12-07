<?php

declare(strict_types=1);

namespace MauticPlugin\MauticBulkoBundle\Mailer;

use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport;

/**
 * EsmtpTransport that can open the connection and authenticate without sending a message.
 * SmtpTransport::start() is private in Symfony 5.4, so the handshake is driven from here.
 */
final class ProbeTransport extends EsmtpTransport
{
    public function probe(): void
    {
        // Symfony 6.4+ has a public start() that reads the greeting and authenticates.
        if (\is_callable([$this, 'start'])) {
            try {
                $this->start();
            } finally {
                $this->stop();
            }

            return;
        }

        // Symfony 5.4 (Mautic 5): start() is private, so do the same steps by hand.
        $this->getStream()->initialize();

        try {
            $this->executeCommand('', [220]); // read the server greeting
            $this->doHeloCommand();           // EHLO, STARTTLS, AUTH
            $this->executeCommand("QUIT\r\n", [221]);
        } finally {
            $this->getStream()->terminate();
        }
    }
}
