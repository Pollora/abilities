<?php

declare(strict_types=1);

/**
 * The error object of core, as far as the unit suite reads it.
 */
class WP_Error
{
    public function __construct(public string $code = '', public string $message = '') {}
}
