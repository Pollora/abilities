<?php

declare(strict_types=1);

namespace Pollora\Abilities\Domain\Model;

use Closure;

/**
 * How a write ability tells what it would change, without writing anything.
 *
 * It lets a caller such as pollora/adi record each write, and undo it. A write
 * ability without one is taken for one that cannot be undone. The three go
 * together: a change that cannot be read back is not recorded at all.
 *
 * None of them checks who is asking: a caller checks the permission of the
 * ability before using them, as it does before running it.
 */
final readonly class Preview
{
    /**
     * @param  Closure(Input): mixed  $changes  What this call would change: a list of
     *                                          `['type', 'id', 'before', 'after', 'reversible']`, limited to
     *                                          the fields it touches, or a `WP_Error`. `id` is null for a
     *                                          creation, `after` for a removal.
     * @param  Closure(string, string, list<array-key>): ?array<array-key, mixed>  $state  The same
     *                                                                                     fields of an object as they are now, or null when it is gone.
     * @param  Closure(mixed): ?string  $createdId  The id of what a call created, from what it returned.
     */
    public function __construct(
        public Closure $changes,
        public Closure $state,
        public Closure $createdId,
    ) {}
}
