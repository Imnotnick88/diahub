<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Contracts\Session\Session;

/** Lets an admin view DiaHub as a member or tutor without a second account. */
class RolePreview
{
    /** Where the chosen role is kept. */
    public const SESSION_KEY = 'diahub.role_preview';

    /**
     * The roles an administrator may preview.
     *
     * @var list<string>
     */
    public const PREVIEWABLE_ROLES = ['user', 'tutor'];

    /** Whether the preview control should be offered at all. */
    public static function isOfferedTo(?User $user): bool
    {
        return $user !== null && $user->role === 'admin';
    }

    /** Begin previewing a role. */
    public static function start(?User $user, string $role): bool
    {
        if (! self::isOfferedTo($user) || ! in_array($role, self::PREVIEWABLE_ROLES, true)) {
            return false;
        }

        self::session()?->put(self::SESSION_KEY, $role);

        return self::session() !== null;
    }

    /** Return to the administrator interface. */
    public static function stop(): void
    {
        self::session()?->forget(self::SESSION_KEY);
    }

    /** The role being previewed, or null when none is. */
    public static function activeRole(?User $user): ?string
    {
        if (! self::isOfferedTo($user)) {
            return null;
        }

        $role = self::session()?->get(self::SESSION_KEY);

        return is_string($role) && in_array($role, self::PREVIEWABLE_ROLES, true)
            ? $role
            : null;
    }

    /** The role to draw the interface for: the previewed role, or the account's own. */
    public static function displayRoleFor(?User $user): ?string
    {
        if ($user === null) {
            return null;
        }

        return self::activeRole($user) ?? $user->role;
    }

    /**
     * The session store, or null where there is none, such as inside an artisan command.
     */
    private static function session(): ?Session
    {
        $request = request();

        return $request->hasSession() ? $request->session() : null;
    }
}
