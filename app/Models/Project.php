<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\File;

class Project extends Model
{
    protected $guarded = [];
    protected $casts = ['theme' => 'array', 'is_published' => 'boolean', 'is_blocked' => 'boolean', 'published_at' => 'datetime'];

    public function member()
    {
        return $this->belongsTo(Member::class);
    }

    public function pages()
    {
        return $this->hasMany(ProjectPage::class)->orderByDesc('is_home')->orderBy('id');
    }

    public function messages()
    {
        return $this->hasMany(FormMessage::class);
    }

    public function builds()
    {
        return $this->hasMany(AppBuild::class);
    }

    public function getUrlAttribute()
    {
        return url('s/' . $this->slug);
    }

    // Online only while the owner is active and the plan still covers it (oldest projects first)
    public function isLive()
    {
        $member = $this->member;
        if (!$this->is_published || $this->is_blocked || !$member || $member->status !== 'active') {
            return false;
        }

        return static::where('member_id', $this->member_id)->where('id', '<', $this->id)->count() < $member->currentPlan()->max_projects;
    }

    // Removes the project with its pages, messages and files
    public function purge()
    {
        File::deleteDirectory(public_path('studio/uploads/' . $this->id));
        File::deleteDirectory(storage_path('app/studio/apps/' . $this->id));
        $this->pages()->delete();
        $this->messages()->delete();
        ProjectVisit::where('project_id', $this->id)->delete();
        $this->builds()->delete();
        $this->delete();
    }
}
