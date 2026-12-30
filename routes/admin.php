<?php

    Route::group(['middleware' => 'admin'], function () {
      // team.log records every change for the "Team logs" page
      Route::group(['middleware' => ['locale', 'team.log']], function () {

            Route::get('switch_language/{locale}', function ($locale) {
                session()->put('locale', $locale);
                \App::setLocale(session()->get('locale'));
                return redirect()->back();
            })->name('switch_language');
          Route::post('logout', 'AdminAuthController@logout')->name('logout_admin');

          // Owner accounts only unless given in Admin::PERMISSIONS
          Route::resource('position', 'PositionController')->except(['create', 'show']);
          Route::resource('team', 'TeamController')->except(['create', 'show']);
          Route::get('permissions', 'PermissionController@index')->name('permission.index');
          Route::put('permissions/{id}', 'PermissionController@update')->whereNumber('id')->name('permission.update');
          Route::get('team-logs', 'TeamLogController@index')->name('team_log.index');
          Route::view('no-access', 'admin.no-access')->name('no_access');

            // No-code platform
            Route::get('platform', 'PlatformController@index')->name('platform.index');
            Route::put('platform', 'PlatformController@update')->name('platform.update');
            Route::put('platform/projects/{id}/toggle', 'PlatformController@toggle')->name('platform.toggle');
            Route::resource('member', 'MemberController')->only(['index', 'show', 'update', 'destroy']);
            Route::put('member/{id}/toggle', 'MemberController@toggle')->name('member.toggle');
            Route::post('member/{id}/grant', 'MemberController@grant')->name('member.grant');
            Route::resource('plan', 'PlanController')->except(['create', 'show']);
            Route::get('subscriptions', 'MemberSubscriptionController@index')->name('subscription.index');
            Route::get('subscriptions/{id}/receipt', 'MemberSubscriptionController@receipt')->name('subscription.receipt');
            Route::put('subscriptions/{id}/approve', 'MemberSubscriptionController@approve')->name('subscription.approve');
            Route::put('subscriptions/{id}/reject', 'MemberSubscriptionController@reject')->name('subscription.reject');
            Route::put('subscriptions/{id}/cancel', 'MemberSubscriptionController@cancel')->name('subscription.cancel');
            Route::resource('site-template', 'SiteTemplateController')->except(['create', 'show']);
            Route::prefix('site-template/{id}')->name('site-template.')->group(function () {
                Route::get('design', 'SiteTemplateController@design')->name('design');
                Route::get('preview/{page?}', 'SiteTemplateController@preview')->name('preview');
                Route::post('pages', 'SiteTemplateController@addPage')->name('page_store');
                Route::put('pages/{page}', 'SiteTemplateController@updatePage')->whereNumber('page')->name('page_update');
                Route::delete('pages/{page}', 'SiteTemplateController@deletePage')->whereNumber('page')->name('page_destroy');
                Route::put('theme', 'SiteTemplateController@theme')->name('theme');
                Route::post('upload', 'SiteTemplateController@upload')->name('upload');
            });
      });
      
      
      

    });