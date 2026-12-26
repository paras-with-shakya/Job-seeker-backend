<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class RegistrationController extends Controller
{
    //
    public function register(Request $request)
    {
        return response()->json([
            'status' => true,
            'message' => 'Registration Controller is working',
        ]);
    }
}
