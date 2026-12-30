<?php

use Illuminate\Support\Facades\Route;


// Admin sign in. The rest of the panel is in routes/admin.php, the platform in routes/studio.php.
Route::view('admin/login', 'admin.login')->name('signin');
Route::post('admin/log', 'AdminAuthController@login')->middleware('throttle:10,1,admin-login')->name('log');
