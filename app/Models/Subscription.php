<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Subscription extends Model
{
    protected $guarded = [];
    protected $casts = ['starts_at' => 'datetime', 'ends_at' => 'datetime', 'price' => 'float'];

    public function member()
    {
        return $this->belongsTo(Member::class);
    }

    public function plan()
    {
        return $this->belongsTo(Plan::class);
    }

    public function scopeRunning($query)
    {
        return $query->where('status', 'active')->where('starts_at', '<=', now())->where('ends_at', '>', now());
    }

    public function state()
    {
        return $this->status === 'active' && $this->ends_at && $this->ends_at->isPast() ? 'expired' : $this->status;
    }

    // Renewing the same plan adds to the time left; another plan replaces the current one
    public function activate($adminId = null)
    {
        $current = static::running()->where('member_id', $this->member_id)->where('id', '!=', $this->id)->latest('ends_at')->first();
        $from = $current && $current->plan_id == $this->plan_id ? $current->ends_at->copy() : now();

        static::where('member_id', $this->member_id)->where('status', 'active')->where('id', '!=', $this->id)
            ->update(['status' => 'replaced']);

        $this->update([
            'status' => 'active',
            'starts_at' => now(),
            'ends_at' => $from->addDays($this->plan->period_days),
            'reviewed_by' => $adminId,
        ]);
    }
}
