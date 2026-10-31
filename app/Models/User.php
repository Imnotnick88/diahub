<?php

namespace App\Models;

use App\Support\RolePreview;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * A DiaHub account.
 *
 * @property int         $id
 * @property string|null $firebase_uid
 * @property string      $name
 * @property string      $email
 * @property string      $role
 * @property string|null $photo_url
 * @property bool        $notify_bell
 * @property bool        $notify_email
 * @property \Illuminate\Support\Carbon|null $suspended_at
 * @property string|null $suspension_reason
 * @property int|null    $suspended_by
 */
class User extends Authenticatable
{
    use HasFactory, Notifiable;

    /**
     * Roles a visitor may choose for themselves when registering.
     *
     * @var list<string>
     */
    public const SELECTABLE_ROLES = ['user', 'tutor'];

    /**
     * Every role recognised by the system.
     *
     * @var list<string>
     */
    public const ROLES = ['user', 'tutor', 'admin'];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'firebase_uid',
        'name',
        'email',
        'role',
        'photo_url',
        'notify_bell',
        'notify_email',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'firebase_uid',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'suspended_at' => 'datetime',
            'suspicion_cleared_at' => 'datetime',
            'notify_bell' => 'boolean',
            'notify_email' => 'boolean',
            'password' => 'hashed',
        ];
    }

    // Role helpers

    /**
     * Readable names for the roles, used wherever one is shown.
     *
     * @var array<string, string>
     */
    public const ROLE_LABELS = [
        'user' => 'Normal user',
        'tutor' => 'Tutor',
        'admin' => 'Administrator',
    ];

    /** What this account really is. */
    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isTutor(): bool
    {
        return $this->role === 'tutor';
    }

    /** Whether an administrator has suspended this account (FR29). */
    public function isSuspended(): bool
    {
        return $this->suspended_at !== null;
    }

    /** The administrator who suspended this account, if any. */
    public function suspender(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(self::class, 'suspended_by');
    }

    /** Message shown to a suspended person, with the reason if one was given. */
    public function suspensionMessage(): string
    {
        $message = 'This account has been suspended.';

        if (filled($this->suspension_reason)) {
            $message .= ' Reason: '.$this->suspension_reason;
        }

        return $message.' Please contact an administrator if you think this is a mistake.';
    }

    /** A readable label for the role, e.g. "Tutor". */
    public function getRoleLabelAttribute(): string
    {
        return self::labelFor($this->role);
    }

    public static function labelFor(?string $role): string
    {
        return self::ROLE_LABELS[$role] ?? ucfirst((string) $role);
    }

    // Display helpers

    /** The role the interface should currently be drawn for. */
    public function displayRole(): string
    {
        return RolePreview::displayRoleFor($this) ?? $this->role;
    }

    /** Whether the interface is currently being drawn for a given role. */
    public function displaysAs(string $role): bool
    {
        return $this->displayRole() === $role;
    }

    /** Whether an admin role preview is running. */
    public function previewing(): bool
    {
        return RolePreview::activeRole($this) !== null;
    }

    /** The role being previewed, or null when none is. */
    public function previewRole(): ?string
    {
        return RolePreview::activeRole($this);
    }

    /** A readable label for whichever role the interface is drawn for. */
    public function getDisplayRoleLabelAttribute(): string
    {
        return self::labelFor($this->displayRole());
    }

    /** The initials shown in the avatar when no photo is available. */
    public function getInitialsAttribute(): string
    {
        $parts = preg_split('/\s+/', trim((string) $this->name)) ?: [];
        $initials = '';

        foreach (array_slice($parts, 0, 2) as $part) {
            $initials .= mb_strtoupper(mb_substr($part, 0, 1));
        }

        return $initials !== '' ? $initials : '?';
    }
}
