<?php

declare(strict_types=1);

namespace Survos\BabelBundle\Service;

use Doctrine\DBAL\Connection;
use Survos\BabelBundle\Runtime\BabelSchema as S;

/**
 * Read-only counts over STR / STR_TR, shared by `babel:stats` and any admin page.
 *
 * "With text" means a non-blank text, whatever the marking says: a marking is only as good as
 * whatever last moved the row, and the counts here are for spotting exactly that kind of drift.
 */
final readonly class BabelStats
{
    public function __construct(private Connection $connection)
    {
    }

    public function strCount(): int
    {
        return (int) $this->connection->fetchOne('SELECT COUNT(*) FROM '.S::STR_TABLE);
    }

    /**
     * Per target locale: rows, distinct source strings and rows with text.
     *
     * rows > strings means duplicate STR_TR rows for the same (string, locale).
     *
     * @return list<array{locale:string, rows:int, strings:int, withText:int, missing:int}>
     */
    public function locales(?string $locale = null, ?string $engine = null): array
    {
        [$where, $params] = $this->filters($locale, $engine);
        $rows = $this->connection->fetchAllAssociative(
            'SELECT '.S::STR_TR_TARGET_LOCALE.' AS locale, COUNT(*) AS rows_n, COUNT(DISTINCT '.S::STR_TR_STR_CODE.') AS strings_n, '
            .$this->withText().' AS with_text FROM '.S::STR_TR_TABLE." {$where} GROUP BY ".S::STR_TR_TARGET_LOCALE.' ORDER BY '.S::STR_TR_TARGET_LOCALE,
            $params,
        );

        return array_map(static fn (array $r): array => [
            'locale' => (string) $r['locale'],
            'rows' => (int) $r['rows_n'],
            'strings' => (int) $r['strings_n'],
            'withText' => (int) $r['with_text'],
            'missing' => max(0, (int) $r['rows_n'] - (int) $r['with_text']),
        ], $rows);
    }

    /** @return list<array{locale:string, engine:string, rows:int, withText:int, missing:int}> */
    public function engines(?string $locale = null): array
    {
        return $this->breakdown(S::STR_TR_ENGINE, 'engine', $locale);
    }

    /** @return list<array{locale:string, marking:string, rows:int, withText:int, missing:int}> */
    public function markings(?string $locale = null): array
    {
        return $this->breakdown(S::STR_TR_MARKING, 'marking', $locale);
    }

    private function breakdown(string $column, string $key, ?string $locale): array
    {
        [$where, $params] = $this->filters($locale, null);
        $rows = $this->connection->fetchAllAssociative(
            'SELECT '.S::STR_TR_TARGET_LOCALE.' AS locale, COALESCE('.$column.", '(null)') AS k, COUNT(*) AS rows_n, "
            .$this->withText().' AS with_text FROM '.S::STR_TR_TABLE." {$where} GROUP BY ".S::STR_TR_TARGET_LOCALE.', '.$column
            .' ORDER BY '.S::STR_TR_TARGET_LOCALE.', k',
            $params,
        );

        return array_map(static fn (array $r): array => [
            'locale' => (string) $r['locale'],
            $key => (string) $r['k'],
            'rows' => (int) $r['rows_n'],
            'withText' => (int) $r['with_text'],
            'missing' => max(0, (int) $r['rows_n'] - (int) $r['with_text']),
        ], $rows);
    }

    private function withText(): string
    {
        return 'SUM(CASE WHEN '.S::STR_TR_TEXT.' IS NOT NULL AND '.S::STR_TR_TEXT." <> '' THEN 1 ELSE 0 END)";
    }

    /** @return array{0:string, 1:array<string,string>} */
    private function filters(?string $locale, ?string $engine): array
    {
        $where = [];
        $params = [];
        if (null !== $locale && '' !== $locale) {
            $where[] = S::STR_TR_TARGET_LOCALE.' = :locale';
            $params['locale'] = $locale;
        }
        if (null !== $engine && '' !== $engine) {
            $where[] = S::STR_TR_ENGINE.' = :engine';
            $params['engine'] = $engine;
        }

        return [$where ? 'WHERE '.implode(' AND ', $where) : '', $params];
    }
}
