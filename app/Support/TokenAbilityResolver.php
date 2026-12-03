<?php

namespace App\Support;

use InvalidArgumentException;

class TokenAbilityResolver
{
    public const MODE_READ = 'read';

    public const MODE_EDIT = 'edit';

    public const MODE_DELETE = 'delete';

    public const MODE_MANAGE = 'manage';

    /**
     * Map of login modes to Sanctum token abilities.
     *
     * @var array<string, list<string>>
     */
    private const MODE_ABILITIES = [
        self::MODE_READ => ['blogs:read'],
        self::MODE_EDIT => ['blogs:read', 'blogs:update'],
        self::MODE_DELETE => ['blogs:read', 'blogs:delete'],
        self::MODE_MANAGE => ['blogs:read', 'blogs:create', 'blogs:update', 'blogs:delete'],
    ];

    /**
     * Resolve the Sanctum token abilities for the given mode.
     *
     * @return list<string>
     */
    public function resolve(?string $mode = null): array
    {
        $normalizedMode = $mode ?? self::MODE_READ;

        if (! $this->isValidMode($normalizedMode)) {
            throw new InvalidArgumentException("Mode token tidak valid: {$normalizedMode}");
        }

        return self::MODE_ABILITIES[$normalizedMode];
    }

    /**
     * Determine whether the provided mode is supported.
     */
    public function isValidMode(string $mode): bool
    {
        return array_key_exists($mode, self::MODE_ABILITIES);
    }

    /**
     * Return all supported token modes.
     *
     * @return list<string>
     */
    public function availableModes(): array
    {
        return array_keys(self::MODE_ABILITIES);
    }

    /**
     * Check if a list of granted abilities satisfies a required ability.
     *
     * @param  list<string>  $grantedAbilities
     */
    public function grantsAbility(array $grantedAbilities, string $requiredAbility): bool
    {
        if (in_array('*', $grantedAbilities, true)) {
            return true;
        }

        return in_array($requiredAbility, $grantedAbilities, true);
    }
}
