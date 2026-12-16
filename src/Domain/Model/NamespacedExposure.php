<?php

declare(strict_types=1);

namespace Pollora\Abilities\Domain\Model;

use Closure;
use Pollora\Abilities\Domain\Contracts\ExposurePolicy;
use Pollora\Abilities\Domain\Exception\InvalidAbilityException;

/**
 * A namespace, a read-only switch and an optional gate on writes.
 *
 *     new NamespacedExposure('acme', readOnly: false, writeGate: fn () => $token->canWrite() ?: $refusal);
 *
 * Instances are immutable.
 */
final readonly class NamespacedExposure implements ExposurePolicy
{
    /**
     * @param  string  $namespace  Lowercase alphanumerics separated by single dashes.
     * @param  bool  $readOnly  Publish only the abilities that change nothing.
     * @param  (Closure(): mixed)|null  $writeGate  Asked before each write. Only `true` lets the call
     *                                              through; anything else, such as a `WP_Error`, is
     *                                              returned as the refusal.
     *
     * @throws InvalidAbilityException When the namespace is malformed.
     */
    public function __construct(
        private string $namespace,
        private bool $readOnly = false,
        private ?Closure $writeGate = null,
    ) {
        if (preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', $namespace) !== 1) {
            throw InvalidAbilityException::malformedName(
                $namespace,
                'a namespace must be lowercase alphanumerics separated by single dashes',
            );
        }
    }

    public function name(string $slug): string
    {
        return $this->namespace.'/'.$slug;
    }

    public function category(string $slug): string
    {
        return $this->namespace.'-'.$slug;
    }

    public function publishes(Behaviour $behaviour): bool
    {
        return ! $this->readOnly || $behaviour->isReadOnly();
    }

    public function guard(Behaviour $behaviour, Closure $permission): Closure
    {
        $gate = $this->writeGate;
        $published = $this->publishes($behaviour);

        if ($behaviour->isReadOnly() || ($published && ! $gate instanceof Closure)) {
            return $permission;
        }

        // Fails closed: a write registered in spite of the read-only switch is refused.
        return static function (Input $input) use ($gate, $permission, $published): mixed {
            if (! $published) {
                return false;
            }

            $verdict = $gate instanceof Closure ? $gate() : true;

            return $verdict === true ? $permission($input) : $verdict;
        };
    }
}
