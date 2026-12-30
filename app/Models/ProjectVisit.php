<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProjectVisit extends Model
{
    public $timestamps = false;
    protected $guarded = [];

    public static function count_view($projectId)
    {
        $key = ['project_id' => $projectId, 'day' => now()->toDateString()];
        static::query()->insertOrIgnore($key + ['views' => 0]);
        static::where($key)->increment('views');
    }

    // Views of the given projects in the last 30 days, as project id => views
    public static function recent($projectIds)
    {
        return static::whereIn('project_id', $projectIds)->where('day', '>', now()->subDays(30)->toDateString())
            ->groupBy('project_id')->selectRaw('project_id, sum(views) as total')->pluck('total', 'project_id');
    }
}
