<?php

declare(strict_types=1);

namespace Pollora\Abilities\Adapter\Out\WordPress;

use Closure;
use Pollora\Abilities\Domain\Model\Input;
use Pollora\Abilities\Domain\Model\Preview;
use WP_Ability;
use WP_Error;

/*
 * Outside src/ on purpose: the newest copy of the package is loaded in full on
 * every request, where a class extending one of core would be fatal on a
 * WordPress without the Abilities API. The registrar requires this file.
 */

/**
 * An ability WordPress holds that can say what it would change.
 *
 * Methods rather than registration metadata, which the REST API publishes. Only
 * an ability declared with a Preview is registered as one: a caller tells that a
 * write can be recorded by the presence of these methods.
 */
final class PreviewableAbility extends WP_Ability
{
    /** Given to the registration as `previewer`, which WordPress sets on the property of that name. */
    protected ?Preview $previewer = null;

    /**
     * What a call with this input would change. Writes nothing.
     */
    public function preview(mixed $input = null): mixed
    {
        return $this->previewer instanceof Preview ? ($this->previewer->changes)(Input::wrap($input)) : null;
    }

    /**
     * The given fields of an object as they are now, or null when it is gone.
     *
     * @param  list<array-key>  $fields
     * @return array<array-key, mixed>|null
     */
    public function state(string $type, string $id, array $fields): ?array
    {
        return $this->previewer instanceof Preview ? ($this->previewer->state)($type, $id, $fields) : null;
    }

    /**
     * The id of what a call created.
     */
    public function createdId(mixed $result): ?string
    {
        return $this->previewer instanceof Preview ? ($this->previewer->createdId)($result) : null;
    }

    /**
     * Whether what a call changed can be put back.
     */
    public function restorable(): bool
    {
        return $this->previewer?->restore instanceof Closure;
    }

    /**
     * Put back the values a call changed, or remove what it created.
     *
     * @param  array<array-key, mixed>|null  $before  Null for an object the call created.
     * @return mixed True, or a `WP_Error`.
     */
    public function restore(string $type, string $id, ?array $before): mixed
    {
        $restore = $this->previewer?->restore;

        return $restore instanceof Closure
            ? $restore($type, $id, $before)
            : new WP_Error('ability_not_restorable', 'This ability cannot put back what it changed.');
    }
}
