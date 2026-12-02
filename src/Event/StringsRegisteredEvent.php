<?php

declare(strict_types=1);

namespace Survos\BabelBundle\Event;

use Symfony\Contracts\EventDispatcher\Event;

/**
 * Babel registered source strings and ensured their STR_TR rows, after the flush committed.
 *
 * Babel writes those rows with raw SQL (one upsert per string, no entity hydration), so Doctrine's
 * lifecycle events never see them. This event is how anything that acts on new rows — lingua sending
 * them for translation — learns they exist. Babel itself does nothing with it.
 */
final class StringsRegisteredEvent extends Event
{
    /**
     * @param list<array{strCode:string, targetLocale:string}> $rows STR_TR rows ensured by this flush
     *                                                               (new, or already present)
     */
    public function __construct(public readonly array $rows)
    {
    }
}
