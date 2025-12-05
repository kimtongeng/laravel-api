<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Kreait\Firebase\Auth as FirebaseAuth;
use Illuminate\Validation\ValidationException;

class FirebaseAuthController extends Controller
{
    protected FirebaseAuth $auth;

    public function __construct(FirebaseAuth $auth)
    {
        $this->auth = $auth;
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'idToken' => 'required|string',
        ]);

        try {
            // 1. Verify Firebase ID token
            $verifiedIdToken = $this->auth->verifyIdToken($data['idToken']);
        } catch (\Throwable $e) {
            throw ValidationException::withMessages([
                'idToken' => ['Invalid or expired Firebase token.'],
            ]);
        }

        $uid = $verifiedIdToken->claims()->get('sub');

        // 2. Get Firebase user
        $firebaseUser = $this->auth->getUser($uid);

        $email = $firebaseUser->email;
        $name  = $firebaseUser->displayName ?? 'Firebase User';

        // 3. Find or create local user
        $user = User::where('firebase_uid', $uid)
            ->orWhere('email', $email)
            ->first();

        if (! $user) {
            $user = User::create([
                'name'         => $name,
                'email'        => $email,
                'firebase_uid' => $uid,
                'password'     => bcrypt(Str::random(32)), // random password
            ]);
        } else {
            if (! $user->firebase_uid) {
                $user->firebase_uid = $uid;
                $user->save();
            }
        }

        // 4. Issue Sanctum token
        $user->tokens()->delete(); // optional: single session
        $token = $user->createToken('api-token')->plainTextToken;

        return response()->json([
            'user'  => $user,
            'token' => $token,
        ]);
    }
}
