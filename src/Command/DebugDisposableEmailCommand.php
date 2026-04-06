<?php

declare(strict_types=1);

/*
 *  This file is part of the nalabdou/disposable-email-bundle package.
 *
 *  (c) Nadim AL ABDOU <nadim.alabdou@gmail.com>
 *
 *  For the full copyright and license information, please view
 *  the LICENSE file that was distributed with this source code.
 *
 */

namespace Nalabdou\DisposableEmailBundle\Command;

use Nalabdou\DisposableEmailBundle\Loader\ChainDomainLoader;
use Nalabdou\DisposableEmailBundle\Provider\ChainWhitelistProvider;
use Nalabdou\DisposableEmailBundle\Service\DisposableEmailChecker;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Developer tool for inspecting the bundle's runtime state:
 *   - Check whether a specific email or domain is disposable
 *   - List all registered loaders and whitelist providers
 *   - Show total domain count per loader
 *
 * @author Nadim AL ABDOU <nadim.alabdou@gmail.com>
 */
#[AsCommand(
    name: 'disposable-email:debug',
    description: 'Debug the disposable email bundle: check emails, inspect loaders, search domains.',
)]
final class DebugDisposableEmailCommand extends Command
{
    public function __construct(
        private readonly DisposableEmailChecker $checker,
        private readonly ChainDomainLoader $chainLoader,
        private readonly ChainWhitelistProvider $whitelistProvider,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument(
                'email',
                InputArgument::OPTIONAL,
                'Email address or domain to check.',
            )
            ->addOption(
                'loaders',
                'l',
                InputOption::VALUE_NONE,
                'List all registered domain loaders and whitelist providers.',
            )
            ->addOption(
                'search',
                's',
                InputOption::VALUE_REQUIRED,
                'Search for a domain substring in the loaded domain map.',
            )
            ->addOption(
                'count',
                'c',
                InputOption::VALUE_NONE,
                'Show the total number of loaded disposable domains.',
            )
            ->setHelp(
                <<<'HELP'
                    The <info>%command.name%</info> command helps you inspect and debug the
                    DisposableEmailBundle configuration at runtime.

                    Check a specific email:

                      <info>php %command.full_name% test@mailinator.com</info>

                    List all registered loaders and providers:

                      <info>php %command.full_name% --loaders</info>

                    Search for domains containing a substring:

                      <info>php %command.full_name% --search=mailinator</info>

                    Show the total number of loaded domains:

                      <info>php %command.full_name% --count</info>
                    HELP,
            );
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $email = $input->getArgument('email');

        $io->title('Disposable Email Bundle — Debug');

        if (null !== $email) {
            return $this->checkEmail($io, (string) $email);
        }

        if ($input->getOption('loaders')) {
            $this->showLoaders($io);

            return Command::SUCCESS;
        }

        $search = $input->getOption('search');

        if (null !== $search) {
            return $this->searchDomains($io, (string) $search);
        }

        if ($input->getOption('count')) {
            $io->success(\sprintf(
                'Total disposable domains loaded: %s',
                \number_format($this->checker->count()),
            ));

            return Command::SUCCESS;
        }

        // Default: show overview
        $this->showOverview($io);

        return Command::SUCCESS;
    }

    private function checkEmail(SymfonyStyle $io, string $email): int
    {
        $result = $this->checker->check($email);

        $io->section(\sprintf('Checking: %s', $email));

        $io->table(
            ['Field', 'Value'],
            [
                ['Input', $result->input],
                ['Domain', $result->domain],
                ['Disposable', $result->isDisposable() ? '<info> YES </info>' : '<info>NO</info>'],
                ['Whitelisted', $result->isWhitelisted() ? '<info>YES </info>' : 'NO'],
                ['From cache', $result->fromCache ? 'Yes' : 'No'],
                ['Detected by', $result->detectedBy ?? '—'],
            ],
        );

        if ($result->isDisposable()) {
            $io->error(\sprintf('"%s" is a DISPOSABLE email address.', $email));

            return Command::FAILURE;
        }

        $io->success(\sprintf('"%s" is a valid (non-disposable) email address.', $email));

        return Command::SUCCESS;
    }

    private function showLoaders(SymfonyStyle $io): void
    {
        $io->section('Registered Domain Loaders');

        $loaderRows = [];

        foreach ($this->chainLoader->getLoaders() as $loader) {
            $loaderRows[] = [
                $loader->getName(),
                $loader::class,
                $loader->isEnabled() ? '<info>enabled</info>' : '<comment>disabled</comment>',
            ];
        }

        if ([] === $loaderRows) {
            $io->warning('No domain loaders registered.');
        } else {
            $io->table(['Name', 'Class', 'Status'], $loaderRows);
        }

        $io->section('Registered Whitelist Providers');

        $providerRows = [];

        foreach ($this->whitelistProvider->getProviders() as $provider) {
            $providerRows[] = [
                $provider::class,
            ];
        }

        if ([] === $providerRows) {
            $io->note('No whitelist providers registered.');
        } else {
            $io->table(['Class'], $providerRows);
        }
    }

    private function searchDomains(SymfonyStyle $io, string $needle): int
    {
        $needle = \strtolower(\trim($needle));

        if ('' === $needle) {
            $io->error('Search term cannot be empty.');

            return Command::FAILURE;
        }

        $io->section(\sprintf('Searching for domains containing "%s"', $needle));

        $map = $this->checker->getDomainMap();
        $found = [];

        foreach ($map as $domain => $loader) {
            if (\str_contains($domain, $needle)) {
                $found[] = [$domain, $loader];
            }
        }

        if ([] === $found) {
            $io->warning(\sprintf('No domains matching "%s" found.', $needle));

            return Command::SUCCESS;
        }

        $io->table(['Domain', 'Source Loader'], \array_slice($found, 0, 100));

        if (\count($found) > 100) {
            $io->note(\sprintf('Showing 100 of %d matching domains.', \count($found)));
        }

        return Command::SUCCESS;
    }

    private function showOverview(SymfonyStyle $io): void
    {
        $io->section('Bundle Overview');

        $io->table(
            ['Property', 'Value'],
            [
                ['Total domains loaded', \number_format($this->checker->count())],
                ['Registered loaders', \count($this->chainLoader->getLoaders())],
                ['Registered whitelist providers', \count($this->whitelistProvider->getProviders())],
            ],
        );

        $io->note('Use --loaders to list all loaders, --search=TERM to search domains, or pass an email to check it.');
    }
}
