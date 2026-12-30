<?php

use Illuminate\Support\Facades\Route;

// The no-code platform: landing page and member dashboard (at the site root, names studio.*)
Route::get('', 'StudioController@landing')->name('home');
Route::get('language/{locale}', 'StudioController@language')->name('language');
Route::get('templates/{id}/preview/{page?}', 'StudioController@templatePreview')->whereNumber('id')->name('template.preview');

Route::get('register', 'StudioController@showRegister')->name('register');
Route::post('register', 'StudioController@register')->middleware('throttle:5,1,st-register')->name('register.store');
Route::get('login', 'StudioController@showLogin')->name('login');
Route::post('login', 'StudioController@login')->middleware('throttle:10,1,st-login')->name('login.store');

Route::middleware('member')->group(function () {
    Route::post('logout', 'StudioController@logout')->name('logout');
    Route::get('dashboard', 'DashboardController@index')->name('dashboard');
    Route::get('account', 'StudioController@account')->name('account');
    Route::put('account', 'StudioController@updateAccount')->name('account.update');

    Route::get('billing', 'BillingController@index')->name('billing');
    Route::post('billing', 'BillingController@store')->middleware('throttle:6,1,st-billing')->name('billing.store');
    Route::delete('billing/{id}', 'BillingController@destroy')->whereNumber('id')->name('billing.destroy');

    Route::get('projects', 'ProjectController@index')->name('project.index');
    Route::post('projects', 'ProjectController@store')->name('project.store');

    Route::prefix('projects/{project}')->group(function () {
        Route::get('', 'ProjectController@show')->name('project.show');
        Route::put('', 'ProjectController@update')->name('project.update');
        Route::delete('', 'ProjectController@destroy')->name('project.destroy');
        Route::post('publish', 'ProjectController@publish')->name('project.publish');
        Route::post('unpublish', 'ProjectController@unpublish')->name('project.unpublish');
        Route::get('pages', 'ProjectController@pages')->name('project.pages');
        Route::get('messages', 'ProjectController@messages')->name('project.messages');
        Route::get('messages/export', 'ProjectController@export')->name('project.export');
        Route::get('settings', 'ProjectController@settings')->name('project.settings');
        Route::post('duplicate', 'ProjectController@duplicate')->name('project.duplicate');
        Route::delete('messages/{message}', 'ProjectController@destroyMessage')->name('project.message.destroy');
        Route::post('builds', 'ProjectController@build')->middleware('throttle:4,1,st-build')->name('project.build');
        Route::get('builds/{build}', 'ProjectController@download')->name('project.download');

        Route::get('editor', 'BuilderController@edit')->name('editor');
        Route::get('preview/{page?}', 'BuilderController@preview')->name('preview');
        Route::post('pages', 'BuilderController@addPage')->name('page.store');
        Route::put('pages/{page}', 'BuilderController@updatePage')->name('page.update');
        Route::put('pages/{page}/home', 'BuilderController@setHome')->name('page.home');
        Route::delete('pages/{page}', 'BuilderController@deletePage')->name('page.destroy');
        Route::put('theme', 'BuilderController@theme')->name('theme');
        Route::post('upload', 'BuilderController@upload')->middleware('throttle:30,1,st-upload')->name('upload');
    });
});
