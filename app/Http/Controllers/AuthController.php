<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;

class AuthController extends Controller
{
    // POST /auth/signup
    public function signup(Request $request)
    {
        // 1. Validate request
        $validator = Validator::make($request->all(), [
            'name'     => 'required|string|max:255',
            'email'    => 'required|email|unique:users,email',
            'password' => 'required|min:6',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => 'error',
                'message' => $validator->errors(),
            ], 422);
        }

        // 2. Create User
        $user = User::create([
            'name'     => $request->name,
            'email'    => $request->email,
            'password' => Hash::make($request->password), // hashed password
        ]);

        // 3. Mock Email Verification (log instead of sending real email)
        Log::info("Verification email sent to: " . $user->email);

        // 4. Return success response
        return response()->json([
            'status'  => 'success',
            'message' => 'User registered successfully. Verification email sent (mock).',
            'data'    => $user
        ], 201);
    }


    public function login(Request $request)
{
    // 1. Validate
    $validator = Validator::make($request->all(), [
        'email'    => 'required|email',
        'password' => 'required|min:6',
    ]);

    if ($validator->fails()) {
        return response()->json([
            'status'  => 'error',
            'message' => $validator->errors(),
        ], 422);
    }

    // 2. Find user
    $user = User::where('email', $request->email)->first();

    if (!$user || !Hash::check($request->password, $user->password)) {
        return response()->json([
            'status'  => 'error',
            'message' => 'Invalid email or password'
        ], 401);
    }

    // 3. Generate Sanctum token
    $token = $user->createToken('auth_token')->plainTextToken;

    // 4. Update last login time
    $user->last_login_at = now();
    $user->save();

    // 5. Return success response
    return response()->json([
        'status'  => 'success',
        'message' => 'Login successful',
        'token'   => $token,
        'data'    => $user
    ], 200);
}


public function profile(Request $request)
{
    return response()->json([
        'status' => 'success',
        'data'   => $request->user() // this comes from Sanctum
    ], 200);
}

}
