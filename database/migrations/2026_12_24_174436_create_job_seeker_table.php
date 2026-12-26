<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('job_seekers', function (Blueprint $table) {
            //Primary Key
            $table->id();

            //Personal Information
            $table->string('name', 100);
            $table->string('email', 150)->unique();
            $table->string('mobile', 15);

            //Authentication
            $table->string('password', 255);

            //Profile Photo - Actual Binary Data
            // $table->longBlob('profile_photo')->nullable();
            // $table->binary('profile_photo', length:4294967295)->nullable();
            $table->string('profile_photo_mime_type', 100)->nullable();
            $table->unsignedBigInteger('profile_photo_size')->nullable();

            //Resume PDF - File Path
            $table->string('resume_pdf', 255)->nullable();

            //OTP Verification
            $table->string('otp', 255)->nullable();
            $table->timestamp('otp_expires_at')->nullable();
            $table->boolean('is_verified')->default(false);

            //Custom Login Token
            $table->string('custom_token', 255)->nullable();
            $table->timestamp('token_expires_at')->nullable();

            //Created At & Updated At
            $table->timestamps();
        });

        DB::statement("
        ALTER TABLE job_seekers
        ADD profile_photo LONGBLOB NULL
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('job_seekers');
    }
};
