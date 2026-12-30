<?php

use Illuminate\Support\Facades\Route;

// Published projects. No session or cookies here: these pages are user content and run sandboxed.
Route::get('s/{slug}/{page?}', 'PublishedSiteController@show')->name('site.show');
Route::post('s/{slug}/form', 'PublishedSiteController@submit')->middleware('throttle:5,1,st-form')->name('site.submit');
