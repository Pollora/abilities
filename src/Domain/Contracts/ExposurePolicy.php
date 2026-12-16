<?php

declare(strict_types=1);

namespace Pollora\Abilities\Domain\Contracts;

use Closure;
use Pollora\Abilities\Domain\Model\Behaviour;
use Pollora\Abilities\Domain\Model\Input;

/**
 * How a site exposes a set of abilities that it did not write itself.
 *
 * A library ships abilities under unprefixed slugs; the application that
 * publishes them decides their namespace, whether anything that writes is
 * published at all, and who may write at the moment of a call.
 */
interface ExposurePolicy
{
    /**
     * @return string The full ability name, `namespace/slug`.
     */
    public function name(string $slug): string;

    /**
     * Category slugs are global to the install, so they are namespaced too.
     *
     * @return string The full category slug.
     */
    public function category(string $slug): string;

    /**
     * An ability that is not published is never listed, so it cannot be called by mistake.
     */
    public function publishes(Behaviour $behaviour): bool;

    /**
     * Put the policy's own check in front of an ability's permission callback.
     *
     * @param  Closure(Input): mixed  $permission  The ability's own check.
     * @return Closure(Input): mixed The check to register.
     */
    public function guard(Behaviour $behaviour, Closure $permission): Closure;
}
