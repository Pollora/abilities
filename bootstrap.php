<?php

declare(strict_types=1);

/*
 * Version arbitration: with several copies of this package on one site (plugins that
 * each bundle their own, plus the one a Composer project installs), the newest serves
 * every class, whatever the order the plugins load in.
 *
 * Each copy runs this file and offers its version; the first one also sets up the
 * resolver. Composer runs a `files` entry once per package whatever the number of
 * copies, so a plugin that bundles the package requires this file itself:
 *
 *     require_once __DIR__ . '/vendor/pollora/abilities/bootstrap.php';
 *
 * No named function or class here: a second copy would redeclare it. The two globals
 * are a protocol between copies of different versions, so their shape must not change.
 */

// Keyed by path: a copy that arrives twice counts once. A test ties the number to the CHANGELOG.
$GLOBALS['pollora_abilities_copies'][__DIR__.'/src/'] = '1.1.0';

if (! isset($GLOBALS['pollora_abilities_resolver'])) {
    $GLOBALS['pollora_abilities_resolver'] = static function (): void {
        $copies = $GLOBALS['pollora_abilities_copies'];
        uasort($copies, 'version_compare');
        $newest = array_key_last($copies);

        // A class already loaded settles the matter: switching now would mix two versions.
        foreach ([...get_declared_classes(), ...get_declared_interfaces()] as $declared) {
            if (! str_starts_with($declared, 'Pollora\\Abilities\\')) {
                continue;
            }

            $file = (string) (new ReflectionClass($declared))->getFileName();

            if (! str_starts_with($file, (string) realpath($newest)) && defined('WP_DEBUG') && WP_DEBUG) {
                error_log(sprintf(
                    'pollora/abilities %s is bundled on this site, but classes were already loaded from %s before plugins_loaded.',
                    $copies[$newest],
                    dirname($file),
                ));
            }

            return;
        }

        // Prepended after every plugin has loaded, so it answers before their Composer loaders.
        spl_autoload_register(static function (string $class) use ($newest): void {
            if (! str_starts_with($class, 'Pollora\\Abilities\\')) {
                return;
            }

            $file = $newest.str_replace('\\', '/', substr($class, strlen('Pollora\\Abilities\\'))).'.php';

            if (is_file($file)) {
                require $file;
            }
        }, true, true);
    };

    if (function_exists('add_action')) {
        add_action('plugins_loaded', $GLOBALS['pollora_abilities_resolver'], PHP_INT_MIN);
    } else {
        // Composer autoloaders of Bedrock and Pollora run before WordPress: it picks this up when it starts.
        $GLOBALS['wp_filter']['plugins_loaded'][PHP_INT_MIN]['pollora_abilities'] = [
            'function' => $GLOBALS['pollora_abilities_resolver'],
            'accepted_args' => 0,
        ];
    }
}
