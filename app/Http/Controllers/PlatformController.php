<?php

namespace App\Http\Controllers;

use App\Helper\ApkBuilder;
use App\Models\Member;
use App\Models\PlatformSetting;
use App\Models\Project;
use App\Models\Subscription;
use Illuminate\Http\Request;

/** Admin overview of the platform: numbers, all projects and payment instructions. */
class PlatformController extends Controller
{
    use Concerns\WritesAdminLog;

    public function index()
    {
        return view('admin.platform.index', [
            'cards' => [
                'members' => Member::count(),
                'st_active_subs' => Subscription::running()->where('price', '>', 0)->count(),
                'st_pending_subs' => Subscription::where('status', 'pending')->count(),
                'st_revenue' => number_format(Subscription::whereIn('status', ['active', 'replaced'])->sum('price'), 2),
                'st_projects' => Project::count(),
                'st_published_count' => Project::where('is_published', true)->count(),
            ],
            'projects' => Project::with('member')->latest('id')->get(),
            'payment_ar' => PlatformSetting::value('payment_ar'),
            'payment_en' => PlatformSetting::value('payment_en'),
            'missing' => ApkBuilder::missing(),
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate(['payment_ar' => 'nullable|string|max:2000', 'payment_en' => 'nullable|string|max:2000']);
        foreach ($data as $key => $value) {
            PlatformSetting::updateOrCreate(['key' => $key], ['value' => $value]);
        }
        $this->log('تعديل بيانات الدفع للمنصة');

        return back()->with('message', trans('main.updated_successfully'));
    }

    // Takes a project offline (or allows it again)
    public function toggle($id)
    {
        $project = Project::findOrFail($id);
        $project->update(['is_blocked' => !$project->is_blocked]);
        $this->log(($project->is_blocked ? 'حجب المشروع ' : 'إلغاء حجب المشروع ') . $project->name);

        return back()->with('message', trans('main.updated_successfully'));
    }
}
