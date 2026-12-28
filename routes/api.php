<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\RegistrationController;

//Register Form->
route::post('/register', [RegistrationController::class, 'register']);

//Verify OTP<->
Route::post('/verify-otp', [RegistrationController::class, 'verifyOtp']);
