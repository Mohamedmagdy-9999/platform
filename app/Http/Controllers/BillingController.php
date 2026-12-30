<?php

namespace App\Http\Controllers;

use App\Helper\Upload;
use App\Models\Plan;
use App\Models\PlatformSetting;
use App\Models\Subscription;
use Illuminate\Http\Request;

/** A member's plan. Payments are sent outside the site and approved by the admin. */
class BillingController extends Controller
{
    public function index()
    {
        $member = auth()->guard('member')->user();

        return view('studio.billing', [
            'current' => $member->activeSubscription(),
            'plans' => Plan::where('is_active', true)->orderBy('price')->get(),
            'history' => $member->subscriptions()->with('plan')->latest('id')->get(),
            'instructions' => PlatformSetting::value('payment_' . app()->getLocale()),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'plan_id' => 'required|integer',
            'payment_method' => 'required|in:' . implode(',', config('platform.payment_methods')),
            'reference' => 'nullable|string|max:100',
            'receipt' => 'required|file|max:4096',
        ]);
        $member = auth()->guard('member')->user();

        if ($member->subscriptions()->where('status', 'pending')->exists()) {
            return back()->with('error', trans('main.st_request_pending'));
        }
        // The price always comes from the plan, never from the form
        $plan = Plan::where('is_active', true)->where('price', '>', 0)->findOrFail($data['plan_id']);

        Subscription::create([
            'member_id' => $member->id,
            'plan_id' => $plan->id,
            'price' => $plan->price,
            'payment_method' => $data['payment_method'],
            'reference' => $data['reference'] ?? null,
            'receipt' => Upload::receipt($request->file('receipt'), storage_path('app/studio/receipts')),
        ]);

        return back()->with('message', trans('main.st_request_sent'));
    }

    public function destroy($id)
    {
        auth()->guard('member')->user()->subscriptions()->where('status', 'pending')->findOrFail($id)
            ->update(['status' => 'cancelled']);

        return back()->with('message', trans('main.updated_successfully'));
    }
}
