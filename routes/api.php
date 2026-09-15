<?php

use App\Http\Controllers\Api\AuthController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
//Login Route to sign the user in
Route::post('/login', [AuthController::class, 'login']);
//Logout Route to sign the user out
Route::middleware('auth:sanctum')->post('/logout', [AuthController::class, 'logout']);
//Register Route to create a new user
Route::post('/register', [AuthController::class, 'register']);
//Get the details of the currently authenticated user
Route::middleware('auth:sanctum')->get('/me', [AuthController::class, 'me']);
