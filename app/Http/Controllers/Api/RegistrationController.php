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

}
