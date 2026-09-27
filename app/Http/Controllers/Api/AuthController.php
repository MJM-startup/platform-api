<?php

namespace App\Http\Controllers\Api;

use App\Traits\ApiResponses;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\LoginRequest;
use App\Http\Requests\Api\RegisterRequest;
use App\Models\User;
use App\Services\Auth\TokenService;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    //
    use ApiResponses;
    public function __construct(protected TokenService $tokenService)
    {
    }
    public function login(LoginRequest $request)
    {
        //this is additional because the request is already validated by the LoginRequest class
        // $request->validated($request->all());
        $user = User::where('email', $request->email)->first();
        if (!$user || !Hash::check($request->password, $user->password)) {
            return $this->error('Invalid credentials', [], 401);
        }
        $accessToken = $this->tokenService->createAccessToken($user);
        $refreshToken = $this->tokenService->createRefreshToken($user);
        $cookie = $this->tokenService->buildRefreshTokenCookie($refreshToken);
        return $this->success('Login Successful', [
            'user' => $user->only('id', 'name', 'email'),
            'access_token' => $accessToken,
            'token_type' => 'Bearer',
            'expires_in' => (int) config('sanctum.access_token_ttl_seconds'), // in seconds
        ], 200)->withCookie($cookie);
    }
    public function logout(Request $request)
    {
        $cookie = Cookie::forget(config('sanctum.cookie.name', 'refresh_token'));
        $request->user()->tokens()->delete();
        return $this->success('Logout Successful', [], 200)->withCookie($cookie);
    }
    public function register(RegisterRequest $request)
    {
        return DB::transaction(function () use ($request) {

            // $request->validated($request->all());
            $user = User::create([
                'name' => $request->name,
                'email' => $request->email,
                // we aleready have the password hashed in the User Model
                'password' => $request->password,
            ]);
            $accessToken = $this->tokenService->createAccessToken($user);
            $refreshToken = $this->tokenService->createRefreshToken($user);
            $cookie = $this->tokenService->buildRefreshTokenCookie($refreshToken);
            return $this->success('Registration Successful', [
                'user' => $user->only('id', 'name', 'email'),
                'access_token' => $accessToken,
                'token_type' => 'Bearer',
                'expires_in' => (int) config('sanctum.access_token_ttl_seconds'), // in seconds
            ], 201)->withCookie($cookie);
        });
    }
    public function me(Request $request)
    {
        return $this->success('User Details', [
            'user' => $request->user()->only('id', 'name', 'email'),
        ], 200);
    }
    public function refresh(Request $request)
    {
        $cookieName = config('sanctum.cookie.name', 'refresh_token');
        $refreshToken = $request->cookie($cookieName) ?? $request->input('refresh_token');
        if (!$refreshToken) {
            return $this->error('Authentication Failure', [], 401);
        }
        try {
            $refreshTokenRecord = $this->tokenService->validateRefreshToken($refreshToken);
            $tokens = $this->tokenService->rotateRefreshToken($refreshTokenRecord);
            $cookie = $this->tokenService->buildRefreshTokenCookie($tokens['refresh_token']);
            return $this->success('Authentication successful', [
                'access_token' => $tokens['access_token'],
                'token_type' => 'Bearer',
                'expires_in' => (int) config('sanctum.access_token_ttl_seconds'), // in seconds
            ], 200)->withCookie($cookie);
        } catch (AuthenticationException $e) {
            return $this->error('Authentication Failure', [], 401);
        }
    }

}
