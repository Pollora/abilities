<?php

declare(strict_types=1);

use Pollora\Abilities\Domain\Exception\InvalidAbilityException;
use Pollora\Abilities\Domain\Model\Behaviour;
use Pollora\Abilities\Domain\Model\Input;
use Pollora\Abilities\Domain\Model\NamespacedExposure;

describe('what a site exposes', function (): void {
    it('prefixes ability names and category slugs with the namespace', function (): void {
        $policy = new NamespacedExposure('wp-mcp');

        expect($policy->name('get-posts'))->toBe('wp-mcp/get-posts')
            ->and($policy->category('media'))->toBe('wp-mcp-media');
    });

    it('refuses a namespace WordPress would refuse', function (string $namespace): void {
        new NamespacedExposure($namespace);
    })->with(['', 'WP', 'a_b', 'a-', "a\n"])->throws(InvalidAbilityException::class);

    it('publishes everything unless the site is read-only', function (): void {
        $readOnly = new NamespacedExposure('acme', readOnly: true);

        foreach (Behaviour::cases() as $behaviour) {
            expect((new NamespacedExposure('acme'))->publishes($behaviour))->toBeTrue()
                ->and($readOnly->publishes($behaviour))->toBe($behaviour === Behaviour::Reads);
        }
    });
});

describe('the permission a site registers', function (): void {
    it('leaves a read alone, whatever the gate says', function (): void {
        $permission = static fn (Input $input): bool => true;
        $policy = new NamespacedExposure('acme', readOnly: true, writeGate: static fn (): bool => false);

        expect($policy->guard(Behaviour::Reads, $permission))->toBe($permission);
    });

    it('leaves a write alone without a gate', function (): void {
        $permission = static fn (Input $input): bool => true;

        expect((new NamespacedExposure('acme'))->guard(Behaviour::Creates, $permission))->toBe($permission);
    });

    it('asks the ability once the gate answers true', function (): void {
        $policy = new NamespacedExposure('acme', writeGate: static fn (): bool => true);
        $guarded = $policy->guard(Behaviour::Updates, static fn (Input $input): mixed => $input->string('title'));

        expect($guarded(Input::wrap(['title' => 'mine'])))->toBe('mine');
    });

    it('returns the gate refusal without asking the ability', function (mixed $refusal): void {
        $asked = false;
        $guarded = (new NamespacedExposure('acme', writeGate: static fn (): mixed => $refusal))->guard(
            Behaviour::Deletes,
            static function (Input $input) use (&$asked): bool {
                return $asked = true;
            },
        );

        expect($guarded(Input::wrap([])))->toBe($refusal)->and($asked)->toBeFalse();
    })->with(['false' => [false], 'truthy but not true' => [1], 'an error object' => [new stdClass]]);

    it('refuses a write registered on a read-only site', function (): void {
        $guarded = (new NamespacedExposure('acme', readOnly: true))->guard(
            Behaviour::Creates,
            static fn (Input $input): bool => true,
        );

        expect($guarded(Input::wrap([])))->toBeFalse();
    });
});
