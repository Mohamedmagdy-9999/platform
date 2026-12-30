<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

/** A platform customer. Separate from the store's users. */
class Member extends Authenticatable
{
    protected $guarded = [];
    protected $hidden = ['password', 'remember_token'];

    public function projects()
    {
        return $this->hasMany(Project::class);
    }

    public function subscriptions()
    {
        return $this->hasMany(Subscription::class);
    }

    public function activeSubscription()
    {
        return $this->subscriptions()->running()->with('plan')->latest('ends_at')->first();
    }

    public function currentPlan()
    {
        return optional($this->activeSubscription())->plan ?: Plan::free();
    }
}
