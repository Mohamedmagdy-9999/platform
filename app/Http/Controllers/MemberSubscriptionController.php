<?php

namespace App\Http\Controllers;

use App\Models\Subscription;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Admin review of subscription payments. */
class MemberSubscriptionController extends Controller
{
    use Concerns\WritesAdminLog;

    public function index()
    {
        $subscriptions = Subscription::with('member', 'plan')->orderByRaw("status = 'pending' desc")->latest('id')->get();

        return view('admin.subscription.index', compact('subscriptions'));
    }

    public function receipt($id)
    {
        $receipt = basename((string) Subscription::findOrFail($id)->receipt);
        $path = storage_path('app/studio/receipts/' . $receipt);
        abort_unless($receipt && is_file($path), 404);

        $types = ['pdf' => 'application/pdf', 'jpg' => 'image/jpeg', 'png' => 'image/png', 'gif' => 'image/gif', 'webp' => 'image/webp'];

        return response()->file($path, [
            'Content-Type' => $types[pathinfo($path, PATHINFO_EXTENSION)] ?? 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function approve($id)
    {
        $subscription = DB::transaction(function () use ($id) {
            $subscription = Subscription::where('status', 'pending')->lockForUpdate()->findOrFail($id);
            $subscription->activate(auth()->guard('admin')->id());

            return $subscription;
        });
        $this->log('قبول اشتراك العضو ' . $subscription->member->name);

        return back()->with('message', trans('main.updated_successfully'));
    }

    public function reject(Request $request, $id)
    {
        $data = $request->validate(['note' => 'nullable|string|max:500']);
        $subscription = Subscription::where('status', 'pending')->findOrFail($id);
        $subscription->update([
            'status' => 'rejected', 'note' => $data['note'] ?? null, 'reviewed_by' => auth()->guard('admin')->id(),
        ]);
        $this->log('رفض اشتراك العضو ' . $subscription->member->name);

        return back()->with('message', trans('main.updated_successfully'));
    }

    public function cancel($id)
    {
        $subscription = Subscription::where('status', 'active')->findOrFail($id);
        $subscription->update(['status' => 'cancelled', 'reviewed_by' => auth()->guard('admin')->id()]);
        $this->log('إلغاء اشتراك العضو ' . $subscription->member->name);

        return back()->with('message', trans('main.updated_successfully'));
    }
}
