<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use App\Models\JobSeeker;
use Illuminate\Support\Facades\Hash;

class RegistrationController extends Controller
{
    //Registration API
    public function register(Request $request)
    {
        //Validate Registration Data
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:100',
            'email' => 'required|email|max:150|unique:job_seekers,email',
            'mobile' => 'required|string|max:15',
            'password' => 'required|string|min:8|max:255',
            'profile_photo' => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
            'resume_pdf' => 'nullable|file|mimes:pdf',
        ]);
        //Check Validation Errors
        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        //Get Uploaded Profile Photo
        $profilePhoto = $request->file('profile_photo');

        //Get Uploaded Resume PDF
        $resumePdf = $request->file('resume_pdf');

        //Store Resume PDF in Laravel Storage
        $resumePath = $resumePdf
            ? $resumePdf->store('resumes', 'local')
            : null;


        //Save Registration Data 
        $jobSeeker = JobSeeker::create([
            'name' => $request->name,
            'email' => $request->email,
            'mobile' => $request->mobile,

            //Securely Hash Password
            'password' => Hash::make($request->password),

            //Store Actual Image Binary Data
            'profile_photo' => $profilePhoto
                ? file_get_contents($profilePhoto->getRealPath())
                : null,

            //Store Image Information
            'profile_photo_mime_type' => $profilePhoto
                ? $profilePhoto->getMimeType()
                : null,

            'profile_photo_size' => $profilePhoto
                ? $profilePhoto->getSize()
                : null,

            //Store Resume PDF Path in Database
            'resume_pdf' => $resumePath,
        ]);

        //Generate Dynamic 6 Digit OTP
        $otp = random_int(100000, 999999);

        //temporay OTP testing response(1)
        // return response()->json([
        //     'status' => true,
        //     'message' => 'OTP Generated successful',
        //     'otp' => $otp,
        // ]);

        //Store OTP in Database
        $jobSeeker->otp = $otp;

        //Set OTP Expiry Time (5 Minutes)
        $jobSeeker->otp_expires_at = now()->addMinutes(5);

        //Save OTP Details
        $jobSeeker->save();


        //Return Success Response

        return response()->json([
            'status' => true,
            'message' => 'Registration successful',
            'job_seeker_id' => $jobSeeker->id,
        ]);
    }


    //Verify OTP API
    public function verifyOtp(Request $request)
    {
        //Validate Email and OTP
        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
            'otp' => 'required|digits:6',
        ]);

        //Check Validation Errors
        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        //Find Job seeker by Email
        $jobSeeker = JobSeeker::where('email', $request->email)->first();

        //Check user Exists
        if (!$jobSeeker) {
            return response()->json([
                'status' => false,
                'message' => 'User not found',
            ], 404);
        }

        //Check OTP Match 
        if ($jobSeeker->otp != $request->otp) {
            return response()->json([
                'status' => false,
                'message' => 'Invalid OTP',
            ], 400);
        }

        //Check OTP Expiry
        if (now()->greaterThan($jobSeeker->otp_expires_at)) {
            return response()->json([
                'status' => false,
                'message' => 'OTP has expired',
            ], 400);
        }

        //Mark User as Verified 
        $jobSeeker->is_verified = true;

        //Clear OTP After Successful verification
        $jobSeeker->otp = null;
        $jobSeeker->otp_expires_at = null;

        //Save Verification status
        $jobSeeker->save();

        //Return Success Response
        return response()->json([
            'status' => true,
            'message' => 'OTP verified successfully',
            'job_seeker_id' => $jobSeeker->id,
        ]);
    }

    //Login API
    public function login(Request $request)
    {
        //Validate Login Data
        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
            'password' => 'required|string|min:8|max:255',
        ]);

        //Check Validation Errors
        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        //Find Job Seeker by Email
        $jobSeeker = JobSeeker::where('email', $request->email)->first();
        //Check User Exists
        if (!$jobSeeker) {
            return response()->json([
                'status' => false,
                'message' => 'Invalid email or password',
            ], 401);
        }

        //Check Password
        if (!Hash::check($request->password, $jobSeeker->password)) {
            return response()->json([
                'status' => false,
                'message' => 'Invalid email or password',
            ], 401);
        }
        //Check User verification status

        if (!$jobSeeker->is_verified) {
            return response()->json([
                'status' => false,
                'message' => 'Please verify your email first',
            ], 403);
        }

        //Generate Custom MD5 Token
        $token = md5(uniqid(mt_rand(), true));

        //Set Custom Token 
        $jobSeeker->custom_token = $token;

        //Set Token Expiry(7 Days)
        $jobSeeker->token_expires_at = now()->addDays(7);

        //Save Token in Database
        $jobSeeker->save();

        //Return Login Success Response
        return response()->json([
            'status' => true,
            'message' => 'Login successful',
            'job_seeker_id' => $jobSeeker->id,
            'name' => $jobSeeker->name,
            'email' => $jobSeeker->email,
            'token' => $token,
            'token_expires_at' => $jobSeeker->token_expires_at,
        ]);
    }

    //Logout API
    public function logout(Request $request) {
        //Get Custom Token
        $token = $request->header('Authorization');

        //Remove Bearer Text and Extra Spaces
        $token = trim(str_replace('Bearer','', $token ?? ''));
        if (empty($token)){
            return response()->json([
                'status' => false,
                'message' => 'Authorization token is required',
            ], 401);       
         }

         //Find Job Seeker by Custom Token
         $jobSeeker = JobSeeker::where('custom_token', $token)->first();

         //Check Token Valid
         if (!$jobSeeker) {
            return response()->json([
                'status' => false,
                'message' => 'Invalid authorization token',
            ], 401);
         }

         //Check Token Expiry
         if (!$jobSeeker->token_expires_at || now()->greaterThan($jobSeeker->token_expires_at)) {
            return response()->json([
                'status' => false,
                'message' => 'Token has Expired', 
            ], 401);
         }

         //Clear Custom Token
         $jobSeeker->custom_token = null;
         $jobSeeker->token_expires_at = null;
         $jobSeeker->save();

         //Logout Success Response
         return response()->json([
            'status' => true,
            'message' => 'Logout successful',
         ]);
    }
}
