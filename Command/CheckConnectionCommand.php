<?php

declare(strict_types=1);

namespace MauticPlugin\MauticBulkoBundle\Command;

use MauticPlugin\MauticBulkoBundle\Mailer\BulkoTransportFactory;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Mailer\Transport\Dsn;
use MauticPlugin\MauticBulkoBundle\Mailer\ProbeTransport;

/**
 * Connects to the Bulko SMTP relay and authenticates. Sends no email.
 *
 *   php bin/console mautic:bulko:check-connection --user=smtp_xxx --password=...
 *
 * Without options the credentials are read from the configured mailer_dsn when it uses a bulko scheme.
 */
#[AsCommand(name: 'mautic:bulko:check-connection', description: 'Connect and authenticate against the Bulko SMTP relay (no email is sent)')]
final class CheckConnectionCommand extends Command
{
    protected static $defaultName        = 'mautic:bulko:check-connection';
    protected static $defaultDescription = 'Connect and authenticate against the Bulko SMTP relay (no email is sent)';

    public function __construct(private ?string $configuredDsn = null)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('user', 'u', InputOption::VALUE_REQUIRED, 'Bulko SMTP username')
            ->addOption('password', 'p', InputOption::VALUE_REQUIRED, 'Bulko SMTP password')
            ->addOption('host', null, InputOption::VALUE_REQUIRED, 'Host to connect to', BulkoTransportFactory::HOST)
            ->addOption('port', null, InputOption::VALUE_REQUIRED, 'Port', (string) BulkoTransportFactory::PORT_STARTTLS)
            ->addOption('tls', null, InputOption::VALUE_NONE, 'Use implicit TLS (port 465)');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $user = $input->getOption('user');
        $pass = $input->getOption('password');

        if ((null === $user || null === $pass) && null !== $this->configuredDsn && str_starts_with($this->configuredDsn, 'bulko')) {
            $dsn  = Dsn::fromString($this->configuredDsn);
            $user = $user ?? $dsn->getUser();
            $pass = $pass ?? $dsn->getPassword();
        }

        if (!\is_string($user) || '' === $user || !\is_string($pass) || '' === $pass) {
            $output->writeln('<error>Provide --user and --password (Bulko dashboard > SMTP Access).</error>');

            return Command::INVALID;
        }

        $transport = new ProbeTransport($input->getOption('host'), (int) $input->getOption('port'), (bool) $input->getOption('tls'));
        $transport->setUsername($user);
        $transport->setPassword($pass);

        try {
            $transport->probe();
        } catch (\Throwable $e) {
            $output->writeln('<error>Connection failed: '.$e->getMessage().'</error>');

            return Command::FAILURE;
        }

        $output->writeln('<info>OK: connected and authenticated.</info>');

        return Command::SUCCESS;
    }
}
