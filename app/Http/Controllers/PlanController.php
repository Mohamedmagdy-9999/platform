<?php

namespace App\Http\Controllers;

use App\Models\Plan;
use Illuminate\Http\Request;

class PlanController extends Controller
{
    use Concerns\WritesAdminLog;

    public function index()
    {
        $plans = Plan::orderBy('price')->get();

        return view('admin.plan.index', compact('plans'));
    }

    public function store(Request $request)
    {
        $plan = Plan::create($this->data($request));
        $this->log('اضافة الباقة ' . $plan->name_ar);

        return back()->with('message', trans('main.inserted_successfully'));
    }

    public function edit($id)
    {
        $plan = Plan::findOrFail($id);

        return view('admin.plan.edit', compact('plan'));
    }

    public function update(Request $request, $id)
    {
        $plan = Plan::findOrFail($id);
        $plan->update($this->data($request));
        $this->log('تعديل الباقة ' . $plan->name_ar);

        return redirect()->route('admin.plan.index')->with('message', trans('main.updated_successfully'));
    }

    public function destroy($id)
    {
        $plan = Plan::findOrFail($id);
        if ($plan->subscriptions()->exists()) {
            return back()->with('error', trans('main.cannot_delete_used'));
        }
        $this->log('حذف الباقة ' . $plan->name_ar);
        $plan->delete();

        return back()->with('message', trans('main.deleted_successfully'));
    }

    private function data(Request $request)
    {
        $data = $request->validate([
            'name_ar' => 'required|string|max:100',
            'name_en' => 'required|string|max:100',
            'desc_ar' => 'nullable|string|max:500',
            'desc_en' => 'nullable|string|max:500',
            'price' => 'required|numeric|min:0|max:1000000',
            'period_days' => 'required|integer|min:1|max:3650',
            'max_projects' => 'required|integer|min:0|max:1000',
            'max_pages' => 'required|integer|min:1|max:200',
        ]);

        return $data + ['allow_apk' => $request->boolean('allow_apk'), 'is_active' => $request->boolean('is_active')];
    }
}
