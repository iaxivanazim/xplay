<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Collection;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'username',
        'password',
        'role_id',
        'card_id',
        'status',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
    ];

    public function getAuthIdentifierName()
    {
        return 'id';
    }

    public function username()
    {
        return 'username';
    }

    public function role()
    {
        return $this->belongsTo(Role::class);
    }

    public function roles()
    {
        return $this->belongsToMany(Role::class);
    }

    public function isActive(): bool
    {
        return (int) $this->status === 1;
    }

    /**
     * Return a collection of permission slugs for this user.
     * Combines the primary `role` and any many-to-many `roles`.
     */
    public function permissions(): Collection
    {
        $permissions = collect();

        $primaryRole = $this->relationLoaded('role') ? $this->getRelation('role') : $this->role()->with('permissions')->first();
        if ($primaryRole) {
            $primaryRole->loadMissing('permissions');
            $permissions = $permissions->merge($primaryRole->permissions->pluck('slug'));
        }

        $pivotRoles = $this->relationLoaded('roles') ? $this->getRelation('roles') : $this->roles()->with('permissions')->get();
        foreach ($pivotRoles as $role) {
            $role->loadMissing('permissions');
            $permissions = $permissions->merge($role->permissions->pluck('slug'));
        }

        return $permissions->unique()->values();
    }

    public function hasPermission(string $permission): bool
    {
        return $this->hasAnyPermission([$permission]);
    }

    /**
     * Check whether the user holds at least one of the given permission slugs.
     *
     * @param  array<int, string>  $permissions
     */
    public function hasAnyPermission(array $permissions): bool
    {
        $slugs = array_values(array_filter(array_map('trim', $permissions)));
        if (empty($slugs)) {
            return false;
        }

        if ($this->role && $this->role->permissions()->whereIn('slug', $slugs)->exists()) {
            return true;
        }

        return $this->roles()->whereHas('permissions', function ($q) use ($slugs) {
            $q->whereIn('slug', $slugs);
        })->exists();
    }

    /**
     * Determine the first accessible route name for post-login landing.
     */
    public function defaultLandingRoute(): string
    {
        $held = $this->permissions()->all();

        $candidates = [
            'view-dashboard'    => 'dashboard',
            'view-tabs'         => 'tabs.index',
            'view-game_configs' => 'game_configs.index',
            'view-chips'        => 'chips.index',
            'view-history'      => 'history.index',
            'view-ledger'       => 'ledger.index',
            'view-reports'      => 'reports.index',
            'view-meters'       => 'meters.index',
            'view-roles'        => 'roles.index',
            'view-users'        => 'users.index',
            'manage-resets'     => 'utilities.reset',
        ];

        foreach ($candidates as $permission => $routeName) {
            if (in_array($permission, $held, true)) {
                return $routeName;
            }
        }

        return 'profile.edit';
    }
}
