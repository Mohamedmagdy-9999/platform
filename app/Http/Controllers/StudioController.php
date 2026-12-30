<?php

namespace App\Http\Controllers;

use App\Helper\PageRenderer;
use App\Models\Member;
use App\Models\Plan;
use App\Models\SiteTemplate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

/** Landing page and member accounts. */
class StudioController extends Controller
{
    public function landing()
    {
        $plans = Plan::where('is_active', true)->orderBy('price')->get();
        $templates = SiteTemplate::where('is_active', true)->where('locale', app()->getLocale())->take(6)->get();

        return view('studio.landing', compact('plans', 'templates'));
    }

    public function language($locale)
    {
        if (in_array($locale, ['ar', 'en'], true)) {
            session()->put('locale', $locale);
        }

        return back();
    }

    public function templatePreview($id, $page = null)
    {
        $template = SiteTemplate::where('is_active', true)->findOrFail($id);
        $pages = collect($template->pages);
        $current = $page ? $pages->firstWhere('slug', $page) : ($pages->firstWhere('is_home', true) ?: $pages->first());
        abort_unless($current, 404);

        $links = $pages->mapWithKeys(function ($p) use ($template) {
            return [$p['slug'] => route('studio.template.preview', [$template->id, $p['slug']])];
        })->all();

        return PageRenderer::response($current, $template->theme, $template->locale, $links);
    }

    public function showRegister()
    {
        return auth()->guard('member')->check() ? redirect()->route('studio.dashboard') : view('studio.auth.register');
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|max:190|unique:members,email',
            'phone' => 'nullable|string|max:30',
            'password' => 'required|string|min:8|max:72|confirmed',
        ]);
        $data['password'] = Hash::make($data['password']);

        auth()->guard('member')->login(Member::create($data));
        $request->session()->regenerate();

        return redirect()->route('studio.dashboard')->with('message', trans('main.st_welcome'));
    }

    public function showLogin()
    {
        return auth()->guard('member')->check() ? redirect()->route('studio.dashboard') : view('studio.auth.login');
    }

    public function login(Request $request)
    {
        $data = $request->validate(['email' => 'required|email', 'password' => 'required|string|max:72']);

        if (!auth()->guard('member')->attempt($data + ['status' => 'active'], $request->boolean('remember'))) {
            return back()->withInput($request->only('email'))->with('error', trans('main.st_wrong_login'));
        }
        $request->session()->regenerate();

        return redirect()->route('studio.dashboard');
    }

    public function logout()
    {
        auth()->guard('member')->logout();
        session()->regenerate();

        return redirect()->route('studio.home');
    }

    public function account()
    {
        return view('studio.account', ['member' => auth()->guard('member')->user()]);
    }

    public function updateAccount(Request $request)
    {
        $member = auth()->guard('member')->user();
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'email' => ['required', 'email', 'max:190', Rule::unique('members')->ignore($member->id)],
            'phone' => 'nullable|string|max:30',
            'current_password' => 'required_with:password|nullable|string',
            'password' => 'nullable|string|min:8|max:72|confirmed',
        ]);

        // Changing the sign-in details needs the current password
        if (($request->filled('password') || $data['email'] !== $member->email)
            && !Hash::check((string) $request->current_password, $member->password)) {
            return back()->with('error', trans('main.st_wrong_password'));
        }

        $member->fill(['name' => $data['name'], 'email' => $data['email'], 'phone' => $data['phone']]);
        if ($request->filled('password')) {
            $member->password = Hash::make($data['password']);
        }
        $member->save();

        return back()->with('message', trans('main.updated_successfully'));
    }
}
