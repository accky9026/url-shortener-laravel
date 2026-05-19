<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return response()->json(['service' => 'URL Shortener API', 'version' => '1.0']);
});
// Route::get('/', function () {
//     return "URL Shortener API Running ✅";
// });