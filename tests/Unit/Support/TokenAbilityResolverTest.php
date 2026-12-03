<?php

use App\Support\TokenAbilityResolver;

it('defaults to read abilities when mode is null', function () {
    $resolver = new TokenAbilityResolver;

    expect($resolver->resolve())->toBe(['blogs:read']);
});

it('resolves token abilities for each supported mode', function (string $mode, array $expectedAbilities) {
    $resolver = new TokenAbilityResolver;

    expect($resolver->resolve($mode))->toBe($expectedAbilities);
})->with([
    'read mode' => ['read', ['blogs:read']],
    'edit mode' => ['edit', ['blogs:read', 'blogs:update']],
    'delete mode' => ['delete', ['blogs:read', 'blogs:delete']],
    'manage mode' => ['manage', ['blogs:read', 'blogs:create', 'blogs:update', 'blogs:delete']],
]);

it('throws an exception for an unsupported mode', function () {
    $resolver = new TokenAbilityResolver;

    expect(fn () => $resolver->resolve('superadmin'))
        ->toThrow(InvalidArgumentException::class, 'Mode token tidak valid: superadmin');
});

it('checks whether a mode is valid and lists available modes', function () {
    $resolver = new TokenAbilityResolver;

    expect($resolver->isValidMode('manage'))->toBeTrue()
        ->and($resolver->isValidMode('unknown'))->toBeFalse()
        ->and($resolver->availableModes())->toBe(['read', 'edit', 'delete', 'manage']);
});

it('evaluates granted abilities including wildcard tokens', function () {
    $resolver = new TokenAbilityResolver;

    expect($resolver->grantsAbility(['blogs:read', 'blogs:update'], 'blogs:update'))->toBeTrue()
        ->and($resolver->grantsAbility(['blogs:read'], 'blogs:delete'))->toBeFalse()
        ->and($resolver->grantsAbility(['*'], 'blogs:delete'))->toBeTrue();
});
