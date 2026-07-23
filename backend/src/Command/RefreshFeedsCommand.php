<?php

namespace App\Command;

use App\Repository\SourceRepository;
use App\Service\Feed\FeedImporter;
use Psr\Log\LoggerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Contracts\Cache\TagAwareCacheInterface;

#[AsCommand(
    name: 'app:feeds:refresh',
    description: 'Fetch all active sources and import new articles',
)]
class RefreshFeedsCommand extends Command
{
    public function __construct(
        private readonly SourceRepository $sourceRepository,
        private readonly FeedImporter $importer,
        private readonly LoggerInterface $logger,
        private readonly TagAwareCacheInterface $appArticlesCache,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $sources = $this->sourceRepository->findActive();

        if (0 === \count($sources)) {
            $io->warning('No active sources found. Load fixtures first (doctrine:fixtures:load).');

            return Command::SUCCESS;
        }

        $io->title(sprintf('Refreshing %d source(s)', \count($sources)));

        $rows = [];
        $totalNew = 0;
        $failures = 0;

        foreach ($sources as $source) {
            // Per-source isolation: one broken feed must not stop the others.
            try {
                $result = $this->importer->import($source);
                $rows[] = [$source->getName(), $result->new, $result->skipped, '<fg=green>ok</>'];
                $totalNew += $result->new;
            } catch (\Throwable $e) {
                ++$failures;
                $this->logger->error('Feed refresh failed', [
                    'source' => $source->getName(),
                    'feedUrl' => $source->getFeedUrl(),
                    'error' => $e->getMessage(),
                ]);
                $rows[] = [$source->getName(), '-', '-', '<fg=red>fail: '.$this->shorten($e->getMessage()).'</>'];
            }
        }

        $io->table(['Source', 'New', 'Skipped', 'Status'], $rows);

        // Data changed — drop cached API responses so clients see fresh content.
        if ($totalNew > 0) {
            $this->appArticlesCache->invalidateTags(['articles']);
            $io->writeln('<fg=gray>Cache geïnvalideerd (tag: articles).</>');
        }

        if ($failures > 0) {
            $io->warning(sprintf('%d new article(s) imported, %d source(s) failed (see logs).', $totalNew, $failures));

            return Command::FAILURE;
        }

        $io->success(sprintf('%d new article(s) imported.', $totalNew));

        return Command::SUCCESS;
    }

    private function shorten(string $message): string
    {
        $message = preg_replace('/\s+/', ' ', $message) ?? $message;

        return mb_strlen($message) > 60 ? mb_substr($message, 0, 57).'...' : $message;
    }
}
