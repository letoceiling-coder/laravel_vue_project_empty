<?php


use Illuminate\Support\Facades\Route;


Route::group([ 'middleware' => ['locale.set']], function () {


    Route::get('{any?}', function () {

        return view('layouts.app');
    })->where('any', '.*');
});
