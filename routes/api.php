<?php

use App\Http\Controllers\Api\AuthController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->group(function () {
    //Logout Route to sign the user out
    Route::post('/logout', [AuthController::class, 'logout']);
    //Get the details of the currently authenticated user
    Route::get('/me', [AuthController::class, 'me']);
});
//Login Route to sign the user in
Route::post('/login', [AuthController::class, 'login']);
//Register Route to create a new user
Route::post('/register', [AuthController::class, 'register']);
//refreshing the token
Route::post('/refresh', [AuthController::class, 'refresh']);


//Route for home page test only
Route::get('/', function () {
    return 'Home Page';
});
