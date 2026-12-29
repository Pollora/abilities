<?php

declare(strict_types=1);

/**
 * What the unit suite needs of the class of core: its constructor sets the
 * properties a subclass declares. The integration suite uses the real one.
 */
class WP_Ability
{
    /**
     * @param  array<string, mixed>  $args
     */
    public function __construct(string $name, array $args)
    {
        foreach ($args as $property => $value) {
            if (property_exists($this, $property)) {
                $this->$property = $value;
            }
        }
    }
}
