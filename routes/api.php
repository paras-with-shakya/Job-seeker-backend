<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\RegistrationController;


route::post('/register', [RegistrationController::class,'register']);
