# Changelog

## [Unreleased]

## [1.3.0] - 2026-12-29

### Added

- `Preview`: a write ability can say what it would change, without writing. It is then registered as a `PreviewableAbility`, so that a caller such as pollora/adi can record each write, and undo it when the `Preview` can restore (see the README).

## [1.2.0] - 2026-12-16

### Added

- `ExposurePolicy` and `NamespacedExposure`: how a site exposes abilities shipped by a library. The policy gives their namespace, holds back the writing ones on a read-only site, and can refuse a write at the moment of the call (see the README).

## [1.1.0] - 2026-12-16

### Added

- Version arbitration: when several copies of the package are on one site, such as plugins that each bundle their own, the newest one serves every class, whatever the order the plugins load in. A plugin that bundles the package requires `vendor/pollora/abilities/bootstrap.php` from its main file (see the README). A project that installs the package with Composer has nothing to do; on Pollora, its own copy is loaded before plugins and stays in charge, so update it with the project.

## [1.0.4] - 2026-12-10

### Changed

- Development only, nothing to do on a project: require Patchwork 2.2.6, which fixes directory iteration (antecedent/patchwork#235), so a mutation score is not computed from broken test runs.
- Development only, nothing to do on a project: the category slug is typed `lowercase-string`, as `wp_register_ability_category()` expects it since `php-stubs/wordpress-stubs` 7.2.0 (#43). No behaviour change: the slug was already validated as lowercase.

## [1.0.3] - 2026-11-23

### Fixed

- An ability that declares no `input()`, or only optional properties, can now be run without any input (#30). WordPress validates the `null` of a call without input against the object schema and refused it with "input is not of type object"; the schema is now published with `default: []`, as the core abilities do. It is left out when a property is required, so a missing required property is still reported, and a default the schema already declares is kept. **BREAKING**: the input schema published to WordPress, and so listed by REST and MCP, now carries `"default": []` for such abilities.

### Documentation

- The README says that WordPress runs an ability by the method derived from its hints, and that `->updates()` is run by `DELETE` like `->deletes()` (#30): this is the Abilities API mapping of destructive and idempotent abilities, and the hint is kept because an update overwrites data. The integration suite asserts it.

### Added

- An integration suite (`tests/Integration`, `composer test:integration`) that registers abilities and categories with the Abilities API of a real WordPress and runs them. It is kept out of the default test run and out of the Composer archive.

## [1.0.2] - 2026-11-19

### Security

- Ability names and category slugs are validated with the `D` modifier, so `$`
  can no longer tolerate a trailing line break. Defence in depth: values were
  already trimmed before validation.
