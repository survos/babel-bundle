<?php

declare(strict_types=1);

namespace Survos\BabelBundle\Command;

use Survos\BabelBundle\Runtime\BabelSchema;
use Survos\BabelBundle\Service\BabelStats;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand('babel:stats', 'Show translation statistics for Babel STR/STR_TR (per-locale coverage + engine breakdown).')]
final class BabelStatsCommand
{
    public function __construct(
        private readonly BabelStats $stats,
    ) {
    }

    public function __invoke(
        SymfonyStyle $io,
        #[Option('Filter stats to a specific target locale (e.g. "es").')]
        ?string $locale = null,
        #[Option('Filter stats to rows produced by one engine (e.g. "lecto"). Default: all rows.')]
        string $engine = '(all)',
        #[Option('Disable ASCII coverage bars in the output.')]
        bool $noBars = false,
    ): int {
        $io->title('Babel translation stats');

        $totalStr = $this->stats->strCount();
        $io->writeln(sprintf('STR rows (%s): <info>%d</info>', BabelSchema::STR_TABLE, $totalStr));

        $engineFilter = '(all)' !== $engine ? $engine : null;
        $locales = $this->stats->locales($locale, $engineFilter);

        $io->writeln(sprintf(
            'STR_TR rows (%s%s%s): <info>%d</info>',
            BabelSchema::STR_TR_TABLE,
            $locale ? sprintf(', target_locale="%s"', $locale) : '',
            $engineFilter ? sprintf(', engine="%s"', $engineFilter) : '',
            array_sum(array_column($locales, 'rows')),
        ));
        $io->newLine();

        $io->section('Per-locale coverage');
        if ([] === $locales) {
            $io->warning('No STR_TR rows match the current filters.');

            return Command::SUCCESS;
        }

        $header = ['Locale', 'Rows', 'With text', 'Missing', 'Coverage vs STR'];
        if (!$noBars) {
            $header[] = 'Bar';
        }
        $io->table($header, array_map(function (array $r) use ($totalStr, $noBars): array {
            $coverage = $totalStr > 0 ? 100.0 * $r['withText'] / $totalStr : 0.0;
            $row = [$r['locale'], (string) $r['rows'], (string) $r['withText'], (string) $r['missing'], sprintf('%.1f%%', $coverage)];
            if (!$noBars) {
                $row[] = $this->coverageBar($coverage);
            }

            return $row;
        }, $locales));

        $io->section('Engine breakdown');
        $this->breakdown($io, $this->stats->engines($locale), 'engine', 'Engine');

        $io->section('Marking breakdown');
        $this->breakdown($io, $this->stats->markings($locale), 'marking', 'Marking');

        return Command::SUCCESS;
    }

    private function breakdown(SymfonyStyle $io, array $rows, string $key, string $label): void
    {
        if ([] === $rows) {
            return;
        }
        $io->table(
            ['Locale', $label, 'Rows', 'With text', 'Missing'],
            array_map(static fn (array $r): array => [$r['locale'], $r[$key], (string) $r['rows'], (string) $r['withText'], (string) $r['missing']], $rows),
        );
    }

    private function coverageBar(float $pct, int $width = 24): string
    {
        $pct = max(0.0, min(100.0, $pct));
        $filled = (int) round($pct / 100 * $width);

        return '['.str_repeat('#', $filled).str_repeat('.', $width - $filled).']';
    }
}
