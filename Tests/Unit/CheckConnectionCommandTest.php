<?php

declare(strict_types=1);

namespace MauticPlugin\MauticBulkoBundle\Tests\Unit;

use MauticPlugin\MauticBulkoBundle\Command\CheckConnectionCommand;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Exception\InvalidOptionException;
use Symfony\Component\Console\Tester\CommandTester;

final class CheckConnectionCommandTest extends TestCase
{
    /** @var list<array{string, int, bool, string, string}> */
    private array $calls = [];

    private function tester(?string $dsn, ?string $typedPassword = null, ?\Throwable $fail = null): CommandTester
    {
        $this->calls = [];
        $prober      = function (string $h, int $p, bool $tls, string $u, string $pw) use ($fail): void {
            $this->calls[] = [$h, $p, $tls, $u, $pw];
            if (null !== $fail) {
                throw $fail;
            }
        };

        return new CommandTester(new CheckConnectionCommand($dsn, $prober, static fn (): ?string => $typedPassword));
    }

    public function testUsesWholeSavedDsnImplicitTls(): void
    {
        $t = $this->tester('bulko+smtps://smtp_a:pw@default');

        self::assertSame(Command::SUCCESS, $t->execute([]));
        self::assertSame([['smtp.bulko.io', 465, true, 'smtp_a', 'pw']], $this->calls);
    }

    public function testUsesSavedStarttlsPortAndMode(): void
    {
        $t = $this->tester('bulko+smtp://smtp_a:pw@default:2525');

        self::assertSame(Command::SUCCESS, $t->execute([]));
        self::assertSame([['smtp.bulko.io', 2525, false, 'smtp_a', 'pw']], $this->calls);
    }

    public function testSavedHostIsKept(): void
    {
        $t = $this->tester('bulko+smtp://smtp_a:pw@relay.example.net:587');

        $t->execute([]);
        self::assertSame([['relay.example.net', 587, false, 'smtp_a', 'pw']], $this->calls);
    }

    public function testDifferentDestinationDoesNotReuseSavedCredentials(): void
    {
        $t = $this->tester('bulko+smtps://smtp_a:savedpw@default');

        self::assertSame(Command::INVALID, $t->execute(['--host' => 'other.example.net']));
        self::assertSame([], $this->calls);
        self::assertStringContainsString('saved credentials are not used', $t->getDisplay());
    }

    public function testDifferentDestinationWithOwnCredentials(): void
    {
        $t = $this->tester('bulko+smtps://smtp_a:savedpw@default', 'typed');

        self::assertSame(Command::SUCCESS, $t->execute(['--host' => 'other.example.net', '--user' => 'smtp_b']));
        self::assertSame([['other.example.net', 465, true, 'smtp_b', 'typed']], $this->calls);
    }

    public function testStarttlsOptionSwitchesModeAndPort(): void
    {
        $t = $this->tester('bulko+smtps://smtp_a:savedpw@default', 'typed');

        $t->execute(['--starttls' => true, '--user' => 'smtp_a']);
        self::assertSame([['smtp.bulko.io', 587, false, 'smtp_a', 'typed']], $this->calls);
    }

    public function testExplicitUserAsksForPasswordEvenOnSameDestination(): void
    {
        $t = $this->tester('bulko+smtps://smtp_a:savedpw@default', 'typed');

        $t->execute(['--user' => 'smtp_c']);
        self::assertSame([['smtp.bulko.io', 465, true, 'smtp_c', 'typed']], $this->calls);
    }

    public function testNoDsnDefaultsToImplicitTlsAndNeedsUser(): void
    {
        $t = $this->tester(null, 'typed');

        self::assertSame(Command::INVALID, $t->execute([]));

        $t->execute(['--user' => 'smtp_a']);
        self::assertSame([['smtp.bulko.io', 465, true, 'smtp_a', 'typed']], $this->calls);
    }

    public function testMissingPasswordIsAnError(): void
    {
        $t = $this->tester(null, null);

        self::assertSame(Command::INVALID, $t->execute(['--user' => 'smtp_a']));
        self::assertSame([], $this->calls);
        self::assertStringContainsString('hidden prompt', $t->getDisplay());
    }

    public function testPasswordCannotBePassedAsOption(): void
    {
        $t = $this->tester(null, 'typed');

        $this->expectException(InvalidOptionException::class);
        $t->execute(['--user' => 'smtp_a', '--password' => 'secret']);
    }

    public function testNonBulkoDsnIsIgnored(): void
    {
        $t = $this->tester('smtp://x:y@smtp.example.com:25', 'typed');

        $t->execute(['--user' => 'smtp_a']);
        self::assertSame([['smtp.bulko.io', 465, true, 'smtp_a', 'typed']], $this->calls);
    }

    public function testFailureIsReported(): void
    {
        $t = $this->tester('bulko+smtps://smtp_a:pw@default', null, new \RuntimeException('535 Authentication credentials invalid'));

        self::assertSame(Command::FAILURE, $t->execute([]));
        self::assertStringContainsString('535', $t->getDisplay());
    }
}
