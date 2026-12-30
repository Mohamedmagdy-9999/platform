<?php

namespace App\Http\Controllers;

use App\Models\Member;
use App\Models\Plan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

/** Admin management of platform members. */
class MemberController extends Controller
{
    use Concerns\WritesAdminLog;

    public function index()
    {
        $members = Member::withCount('projects')->latest('id')->get();

        return view('admin.member.index', compact('members'));
    }

    public function show($id)
    {
        $member = Member::with('projects', 'subscriptions.plan')->findOrFail($id);

        return view('admin.member.show', [
            'member' => $member,
            'current' => $member->activeSubscription(),
            'plans' => Plan::where('price', '>', 0)->get(),
        ]);
    }

    public function update(Request $request, $id)
    {
        $member = Member::findOrFail($id);
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'email' => ['required', 'email', 'max:190', Rule::unique('members')->ignore($member->id)],
            'phone' => 'nullable|string|max:30',
            'password' => 'nullable|string|min:8|max:72',
        ]);

        $member->fill(['name' => $data['name'], 'email' => $data['email'], 'phone' => $data['phone']]);
        if ($request->filled('password')) {
            $member->password = Hash::make($data['password']);
            $member->remember_token = null;
        }
        $member->save();
        $this->log('تعديل العضو ' . $member->name);

        return back()->with('message', trans('main.updated_successfully'));
    }

    public function toggle($id)
    {
        $member = Member::findOrFail($id);
        $member->update(['status' => $member->status === 'active' ? 'suspended' : 'active']);
        $this->log(($member->status === 'active' ? 'تفعيل العضو ' : 'إيقاف العضو ') . $member->name);

        return back()->with('message', trans('main.updated_successfully'));
    }

    // Gives a plan without a payment request (paid in cash, a gift, a correction)
    public function grant(Request $request, $id)
    {
        $member = Member::findOrFail($id);
        $data = $request->validate(['plan_id' => 'required|integer', 'price' => 'required|numeric|min:0|max:1000000']);
        $plan = Plan::where('price', '>', 0)->findOrFail($data['plan_id']);

        DB::transaction(function () use ($member, $plan, $data) {
            $member->subscriptions()->create(['plan_id' => $plan->id, 'price' => $data['price'], 'payment_method' => 'admin'])
                ->activate(auth()->guard('admin')->id());
        });
        $this->log('إضافة اشتراك ' . $plan->name_ar . ' للعضو ' . $member->name);

        return back()->with('message', trans('main.inserted_successfully'));
    }

    public function destroy($id)
    {
        $member = Member::findOrFail($id);

        // Payment records must stay
        if ($member->subscriptions()->whereIn('status', ['active', 'replaced'])->where('price', '>', 0)->exists()) {
            return back()->with('error', trans('main.cannot_delete_used'));
        }

        $this->log('حذف العضو ' . $member->name);
        $member->projects->each->purge();
        $member->subscriptions()->delete();
        $member->delete();

        return redirect()->route('admin.member.index')->with('message', trans('main.deleted_successfully'));
    }
}
