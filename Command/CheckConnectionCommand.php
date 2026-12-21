<?php

declare(strict_types=1);

namespace MauticPlugin\MauticBulkoBundle\Command;

use MauticPlugin\MauticBulkoBundle\Mailer\BulkoTransportFactory;
use MauticPlugin\MauticBulkoBundle\Mailer\ProbeTransport;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Helper\QuestionHelper;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Question\Question;
use Symfony\Component\Mailer\Transport\Dsn;

/**
 * Connects to the Bulko SMTP relay and authenticates. Sends no email. The connection is always encrypted.
 *
 *   php bin/console mautic:bulko:check-connection
 *
 * With no options it tests exactly what Mautic uses: host, port, TLS mode and credentials of the saved
 * mailer_dsn (when it uses a bulko scheme). If you point it at a different destination (--host, --port,
 * --starttls), the saved credentials are not reused: pass --user and type the password at the hidden prompt.
 * The password is never accepted as a command line argument.
 */
#[AsCommand(name: 'mautic:bulko:check-connection', description: 'Connect and authenticate against the Bulko SMTP relay over TLS (no email is sent)')]
final class CheckConnectionCommand extends Command
{
    public const PASSWORD_ENV = 'BULKO_SMTP_PASSWORD';

    protected static $defaultName        = 'mautic:bulko:check-connection';
    protected static $defaultDescription = 'Connect and authenticate against the Bulko SMTP relay over TLS (no email is sent)';

    /** @var \Closure(string, int, bool, string, string): void */
    private \Closure $prober;

    /** @var \Closure(InputInterface, OutputInterface): ?string */
    private \Closure $passwordReader;

    public function __construct(private ?string $configuredDsn = null, ?\Closure $prober = null, ?\Closure $passwordReader = null)
    {
        parent::__construct();

        $this->prober = $prober ?? static function (string $host, int $port, bool $implicitTls, string $user, string $pass): void {
            $transport = new ProbeTransport($host, $port, $implicitTls);
            $transport->setUsername($user);
            $transport->setPassword($pass);
            $transport->probe();
        };

        $this->passwordReader = $passwordReader ?? static function (InputInterface $input, OutputInterface $output): ?string {
            $env = getenv(self::PASSWORD_ENV);
            if (\is_string($env) && '' !== $env) {
                return $env;
            }

            if (!$input->isInteractive()) {
                return null;
            }

            $question = new Question('Bulko SMTP password (input is hidden): ');
            $question->setHidden(true);
            $question->setHiddenFallback(false);

            $answer = (new QuestionHelper())->ask($input, $output, $question);

            return \is_string($answer) ? $answer : null;
        };
    }

    protected function configure(): void
    {
        $this
            ->addOption('user', 'u', InputOption::VALUE_REQUIRED, 'Bulko SMTP username (default: the one in the saved DSN)')
            ->addOption('host', null, InputOption::VALUE_REQUIRED, 'Connect to this host instead of the saved one')
            ->addOption('port', null, InputOption::VALUE_REQUIRED, 'Connect to this port instead of the saved one')
            ->addOption('starttls', null, InputOption::VALUE_NONE, 'Use STARTTLS (required before login) instead of implicit TLS');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $saved = null;
        if (null !== $this->configuredDsn && str_starts_with($this->configuredDsn, 'bulko')) {
            $dsn   = Dsn::fromString($this->configuredDsn);
            $saved = BulkoTransportFactory::resolveEndpoint($dsn) + ['user' => $dsn->getUser(), 'password' => $dsn->getPassword()];
        }

        // The destination: the saved one unless an option says otherwise.
        $base = $saved ?? ['host' => BulkoTransportFactory::HOST, 'port' => BulkoTransportFactory::PORT_TLS, 'implicitTls' => true, 'user' => null, 'password' => null];

        $implicitTls = $input->getOption('starttls') ? false : $base['implicitTls'];
        $host        = $input->getOption('host') ?? $base['host'];
        $port        = null !== $input->getOption('port')
            ? (int) $input->getOption('port')
            : ($implicitTls === $base['implicitTls'] ? $base['port'] : ($implicitTls ? BulkoTransportFactory::PORT_TLS : BulkoTransportFactory::PORT_STARTTLS));
        if (BulkoTransportFactory::PORT_TLS === $port) {
            $implicitTls = true;
        }

        $sameDestination = null !== $saved
            && $host === $saved['host'] && $port === $saved['port'] && $implicitTls === $saved['implicitTls'];

        $user = $input->getOption('user');
        $pass = null;

        if ($sameDestination && null === $user && \is_string($saved['user']) && '' !== $saved['user'] && \is_string($saved['password']) && '' !== $saved['password']) {
            // Same connection as the saved DSN: use its credentials.
            $user = $saved['user'];
            $pass = $saved['password'];
        } else {
            if (null !== $saved && !$sameDestination) {
                $output->writeln('<comment>The destination differs from the saved DSN, so the saved credentials are not used.</comment>');
            }

            if (!\is_string($user) || '' === $user) {
                $output->writeln('<error>Pass --user (Bulko dashboard > SMTP Access). The password is asked for at a hidden prompt.</error>');

                return Command::INVALID;
            }

            $pass = ($this->passwordReader)($input, $output);
            if (!\is_string($pass) || '' === $pass) {
                $output->writeln(\sprintf('<error>No password given. Run this command in a terminal and type it at the hidden prompt, or set %s for a non-interactive run.</error>', self::PASSWORD_ENV));

                return Command::INVALID;
            }
        }

        $output->writeln(\sprintf('Connecting to %s:%d (%s) as %s', $host, $port, $implicitTls ? 'implicit TLS' : 'STARTTLS', $user));

        try {
            ($this->prober)($host, $port, $implicitTls, $user, $pass);
        } catch (\Throwable $e) {
            $output->writeln('<error>Connection failed: '.$e->getMessage().'</error>');

            return Command::FAILURE;
        }

        $output->writeln('<info>OK: connected over TLS and authenticated.</info>');

        return Command::SUCCESS;
    }
}
