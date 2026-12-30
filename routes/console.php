<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

/*
|--------------------------------------------------------------------------
| Console Routes
|--------------------------------------------------------------------------
|
| This file is where you may define all of your Closure based console
| commands. Each Closure is bound to a command instance allowing a
| simple approach to interacting with each command's IO methods.
|
*/

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Creates an owner account for the admin panel, or resets its password
Artisan::command('platform:admin {email} {--name=Admin}', function () {
    $password = $this->secret('Password (at least 8 characters)');
    if (strlen((string) $password) < 8 || !filter_var($this->argument('email'), FILTER_VALIDATE_EMAIL)) {
        return $this->error('A valid email and a password of 8 characters or more are needed.');
    }
    $admin = \App\Models\Admin::firstOrNew(['email' => $this->argument('email')]);
    $admin->name = $admin->name ?: $this->option('name');
    $admin->password = \Illuminate\Support\Facades\Hash::make($password);
    $admin->save();
    $this->info('Saved. Sign in at /admin/login');
})->purpose('Create an admin account');
