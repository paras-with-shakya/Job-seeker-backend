<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\RegistrationController;

//Register Form->
Route::post('/register', [RegistrationController::class, 'register']);

//Verify OTP<->
Route::post('/verify-otp', [RegistrationController::class, 'verifyOtp']);

//login Api
Route::post('/login', [RegistrationController::class, 'login']);

//Logout API
Route::post('/logout',[RegistrationController::class, 'logout']);