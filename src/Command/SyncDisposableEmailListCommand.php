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

use Nalabdou\DisposableEmailBundle\Contract\SyncResult;
use Nalabdou\DisposableEmailBundle\Service\DisposableEmailChecker;
use Nalabdou\DisposableEmailBundle\Service\DomainListSyncer;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Downloads the latest domain lists from all configured remote sources
 * and saves them to the blacklist directory. After syncing, the in-memory
 * cache (and optional PSR-6 pool) are invalidated automatically.
 *
 * @author Nadim AL ABDOU <nadim.alabdou@gmail.com>
 */
#[AsCommand(
    name: 'disposable-email:sync',
    description: 'Sync the disposable email domain list from configured remote source(s).',
)]
final class SyncDisposableEmailListCommand extends Command
{
    public function __construct(
        private readonly DomainListSyncer $syncer,
        private readonly DisposableEmailChecker $checker,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption(
                'stats',
                null,
                InputOption::VALUE_NONE,
                'Show detailed per-source statistics after syncing.',
            )
            ->setHelp(
                <<<'HELP'
                    The <info>%command.name%</info> command downloads the latest disposable-email
                    domain lists from all URLs configured under <comment>remote_sources</comment>
                    in <comment>config/packages/disposable_email.yaml</comment>.

                      <info>php %command.full_name%</info>

                    Use <comment>--stats</comment> to display a per-source table after syncing:

                      <info>php %command.full_name% --stats</info>

                    Schedule automatic sync using Symfony Scheduler or a cron entry:

                      # crontab -e
                      0 3 * * * /var/www/html/bin/console disposable-email:sync >> /var/log/disposable-email-sync.log 2>&1
                    HELP,
            );
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $stats = (bool) $input->getOption('stats');

        $io->title('Disposable Email Bundle — Domain List Sync');

        $results = $this->syncer->sync();

        $this->renderResults($io, $results, $stats);

        $hasFailures = \array_filter($results, static fn (SyncResult $r): bool => !$r->isSuccess());

        if ($hasFailures) {
            $io->warning(\sprintf(
                '%d source(s) failed to sync. The previously synced list (if any) remains in place.',
                \count($hasFailures),
            ));
        }

        $totalDomains = \array_sum(\array_map(static fn (SyncResult $r): int => $r->domainsLoaded, $results));

        $io->success(\sprintf(
            'Sync complete. %d domain(s) loaded from %d source(s).  Total known disposable domains: %s.',
            $totalDomains,
            \count($results),
            \number_format($this->checker->count()),
        ));

        return $hasFailures ? Command::FAILURE : Command::SUCCESS;
    }

    /** @param SyncResult[] $results */
    private function renderResults(SymfonyStyle $io, array $results, bool $verbose): void
    {
        if (!$verbose) {
            foreach ($results as $result) {
                if ($result->isSuccess()) {
                    $io->writeln(\sprintf(
                        '  <info>✔</info> %s — <comment>%s domains</comment> in %sms',
                        $result->url,
                        \number_format($result->domainsLoaded),
                        \round($result->durationMs, 1),
                    ));
                } else {
                    $io->writeln(\sprintf(
                        '  <error>✘</error> %s — %s',
                        $result->url,
                        $result->error,
                    ));
                }
            }

            return;
        }

        $rows = [];

        foreach ($results as $result) {
            $rows[] = [
                $result->url,
                $result->isSuccess() ? '<info>OK</info>' : '<error>FAIL</error>',
                \number_format($result->domainsLoaded),
                \round($result->durationMs, 1).' ms',
                $result->error ?? '—',
            ];
        }

        $io->table(['URL', 'Status', 'Domains', 'Duration', 'Error'], $rows);
    }
}
