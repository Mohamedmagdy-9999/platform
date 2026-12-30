<?php

namespace App\Http\Controllers;

use App\Models\FormMessage;
use App\Models\ProjectVisit;

/** A member's home: their numbers, sites and latest messages. */
class DashboardController extends Controller
{
    public function index()
    {
        $member = auth()->guard('member')->user();
        $projects = $member->projects()->withCount(['pages', 'messages as unread_count' => function ($query) {
            $query->whereNull('read_at');
        }])->latest('updated_at')->get();
        $ids = $projects->pluck('id');

        return view('studio.dashboard', [
            'member' => $member,
            'projects' => $projects,
            'views' => ProjectVisit::recent($ids),
            'messages' => FormMessage::whereIn('project_id', $ids)->latest('id')->take(5)->get(),
            'subscription' => $member->activeSubscription(),
            'plan' => $member->currentPlan(),
            'pending' => $member->subscriptions()->where('status', 'pending')->exists(),
        ]);
    }
}
