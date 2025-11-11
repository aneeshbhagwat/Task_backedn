<?php
namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\SignupRequest;
use App\Http\Requests\LoginRequest;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;

class AuthController extends Controller {
    public function signup(SignupRequest $request) {
        $data = $request->validated();

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password']
        ]);

        // send verification (mocked via log)
        $verificationToken = Str::random(40);
        $verificationLink = url("/api/auth/verify?token={$verificationToken}&email={$user->email}");
        Log::info("Verification link for {$user->email}: $verificationLink");

        return response()->json(['message' => 'User created. Check logs for verification link.'], 201);
    }
    
    public function verify(Request $request) {
        $request->validate([
            'token' => 'required|string',
            'email' => 'required|email'
        ]);
        
        $user = User::where('email', $request->email)->first();
        
        if (!$user) {
            return response()->json(['message' => 'Invalid verification link.'], 400);
        }
        
        if ($user->email_verified_at) {
            return response()->json(['message' => 'Email already verified.'], 200);
        }
        
        $user->email_verified_at = now();
        $user->save();
        
        return response()->json(['message' => 'Email verified successfully!'], 200);
    }

    public function login(LoginRequest $request) {
        $credentials = $request->validated();

        // quick debug logging (DO NOT log raw passwords)
        $user = User::where('email', $credentials['email'])->first();
        if ($user) {
            $match = Hash::check($credentials['password'], $user->password);
            Log::info('Auth login attempt', ['email' => $credentials['email'], 'user_id' => $user->id, 'password_matches' => $match]);
        } else {
            Log::info('Auth login attempt - user not found', ['email' => $credentials['email']]);
        }

        // rate limiting handled by middleware on route
        if (!Auth::attempt($credentials)) {
            throw ValidationException::withMessages(['email' => ['Invalid credentials.']]);
        }

        $user = Auth::user();

        // Option: check email_verified_at?
        if (!$user->email_verified_at) {
            // let them login but warn or block based on requirements
        }

        // create token
        $token = $user->createToken('api-token')->plainTextToken;

        $user->last_login_at = now();
        $user->save();

        return response()->json([
            'token' => $token,
            'user' => $user->only(['id','name','email','is_admin','last_login_at'])
        ]);
    }

    public function profile(Request $request) {
        return response()->json($request->user());
    }

    public function logout(Request $request) {
        $request->user()->currentAccessToken()->delete();
        return response()->json(['message'=>'Logged out']);
    }
}
