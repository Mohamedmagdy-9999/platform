<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

class Admin extends Authenticatable
{
    use HasFactory, Notifiable;
    protected $guarded=[];
    protected $hidden = [
        'password',
        'salary',
    ];
    protected $casts = ['is_team' => 'boolean'];

    /**
     * What a position can be given: page (also its translation) => action => route names.
     * A stored permission reads "page.action". Anything not listed here is for the owner accounts only.
     */
    const PERMISSIONS = [
        'platform' => [
            'view' => ['admin.platform.index'],
            'edit' => ['admin.platform.update'],
            'status' => ['admin.platform.toggle'],
        ],
        'members' => [
            'view' => ['admin.member.index', 'admin.member.show'],
            'add' => ['admin.member.grant'],
            'edit' => ['admin.member.update'],
            'status' => ['admin.member.toggle'],
            'delete' => ['admin.member.destroy'],
        ],
        'plans' => [
            'view' => ['admin.plan.index'],
            'add' => ['admin.plan.store'],
            'edit' => ['admin.plan.edit', 'admin.plan.update'],
            'delete' => ['admin.plan.destroy'],
        ],
        'subscriptions' => [
            'view' => ['admin.subscription.index', 'admin.subscription.receipt'],
            'status' => ['admin.subscription.approve', 'admin.subscription.reject'],
            'cancel' => ['admin.subscription.cancel'],
        ],
        'site_templates' => [
            'view' => ['admin.site-template.index', 'admin.site-template.preview'],
            'add' => ['admin.site-template.store'],
            'edit' => ['admin.site-template.edit', 'admin.site-template.update', 'admin.site-template.design', 'admin.site-template.page_*', 'admin.site-template.theme', 'admin.site-template.upload'],
            'delete' => ['admin.site-template.destroy'],
        ],
        'my_team' => [
            'view' => ['admin.team.index'],
            'add' => ['admin.team.store'],
            'edit' => ['admin.team.edit', 'admin.team.update'],
            'delete' => ['admin.team.destroy'],
        ],
        'team_logs' => ['view' => ['admin.team_log.*']],
        'positions' => [
            'view' => ['admin.position.index'],
            'add' => ['admin.position.store'],
            'edit' => ['admin.position.edit', 'admin.position.update'],
            'delete' => ['admin.position.destroy'],
        ],
        'permissions' => [
            'view' => ['admin.permission.index'],
            'edit' => ['admin.permission.update'],
        ],
    ];

    // Column order on the Permissions page
    const ACTIONS = ['view', 'add', 'edit', 'delete', 'status', 'cancel'];

    // Open to every signed-in admin
    const ALWAYS = ['admin.logout_admin', 'admin.switch_language', 'admin.no_access'];

    public function position()
    {
        return $this->belongsTo(Position::class);
    }

    // Accounts that were not added under "My team" can do everything
    public function isOwner()
    {
        return !$this->is_team;
    }

    // The position's permissions as "page.action". Any action on a page also lets it be seen.
    public static function normalizePermissions(array $permissions)
    {
        $grants = [];
        foreach ($permissions as $permission) {
            [$page, $action] = array_pad(explode('.', $permission, 2), 2, 'view');
            if (isset(self::PERMISSIONS[$page][$action])) {
                $grants[] = $page . '.view';
                $grants[] = $page . '.' . $action;
            }
        }

        return array_values(array_unique($grants));
    }

    public function grants()
    {
        return self::normalizePermissions((array) optional($this->position)->permissions);
    }

    // Team members can never hand out more than they were given
    public function covers(array $permissions)
    {
        return $this->isOwner() || !array_diff(self::normalizePermissions($permissions), $this->grants());
    }

    // Changing permissions: never of one's own position, nor of a position above one's own
    public function canChangePosition(Position $position)
    {
        return $this->isOwner() || ((int) $position->id !== (int) $this->position_id && $this->covers((array) $position->permissions));
    }

    // Editing or removing a member: never oneself, nor someone with more access
    public function canManageMember(Admin $member)
    {
        return $this->isOwner() || ((int) $member->id !== (int) $this->id && $this->covers((array) optional($member->position)->permissions));
    }

    public function canRoute($route)
    {
        if ($this->isOwner() || in_array($route, self::ALWAYS, true)) {
            return true;
        }

        foreach ($this->grants() as $grant) {
            [$page, $action] = explode('.', $grant);
            if (Str::is(self::PERMISSIONS[$page][$action], (string) $route)) {
                return true;
            }
        }

        return false;
    }

    // The first page this account may open
    public function homeRoute()
    {
        $routes = [
            'platform' => 'admin.platform.index', 'members' => 'admin.member.index', 'plans' => 'admin.plan.index',
            'subscriptions' => 'admin.subscription.index', 'site_templates' => 'admin.site-template.index',
            'my_team' => 'admin.team.index', 'team_logs' => 'admin.team_log.index',
            'positions' => 'admin.position.index', 'permissions' => 'admin.permission.index',
        ];

        if ($this->isOwner()) {
            return 'admin.platform.index';
        }

        foreach ($routes as $page => $route) {
            if (in_array($page . '.view', $this->grants(), true)) {
                return $route;
            }
        }

        return 'admin.no_access';
    }

    public function getImageUrlAttribute()
    {
        return $this->image ? asset('team_photos/' . $this->image) : null;
    }
}
