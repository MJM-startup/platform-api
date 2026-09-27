<?php
namespace App\Services\Auth;

use App\Models\RefreshToken;
use App\Models\User;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class TokenService
{
    public function createAccessToken(User $user)
    {
        $userName = $user->name;
        return $user->createToken('auth_token_for' . $userName, ['*'], now()->addMinutes(intval(config('sanctum.expiration',60))))->plainTextToken;
    }
    public function createRefreshToken(User $user, ?string $tokenFamily = null)
    {
        $token = Str::random(64);
        $tokenHash = hash('sha256', $token);
        $expiresAt = now()->addDays(intval(config('sanctum.refresh_token_ttl_days')));
        $refreshToken = RefreshToken::create([
            'user_id' => $user->id,
            'token_family' => $tokenFamily ?? Str::uuid()->toString(),
            'token_hash' => $tokenHash,
            'expires_at' => $expiresAt,
        ]);
        return $token;
    }
    public function validateRefreshToken(string $token)
    {
        $tokenHash = hash('sha256', $token);
        $refreshToken = RefreshToken::with('user')->where('token_hash', $tokenHash)->first();

        if (!$refreshToken) {
            throw new AuthenticationException('Invalid refresh token');

        }
        if ($refreshToken->revoked_at !== null || $refreshToken->replaced_by_token_id !== null) {
            $this->handleTokenReuse($refreshToken);
            throw new AuthenticationException('Refresh token has been revoked or replaced');
        }
        if ($refreshToken->expires_at->isPast()) {
            $this->revokeRefreshToken($refreshToken);
            throw new AuthenticationException('Refresh token has expired');
        }
        return $refreshToken;
    }
    public function rotateRefreshToken(RefreshToken $refreshToken)
    {
        return DB::transaction(function () use ($refreshToken) {
            $lockedRefreshTokenRecord = RefreshToken::where('id', $refreshToken->id)->lockForUpdate()->first();
            if (!$lockedRefreshTokenRecord || $lockedRefreshTokenRecord->revoked_at !== null) {
                throw new AuthenticationException('Authentication Failure');
            }
            $newRefreshTokenPlainText = $this->createRefreshToken($refreshToken->user, $refreshToken->token_family);
            $newRefreshTokenHash = hash('sha256', $newRefreshTokenPlainText);
            $newRefreshToken = RefreshToken::where('token_hash', $newRefreshTokenHash)->first();
            $newRefreshTokenId = $newRefreshToken->id;
            $lockedRefreshTokenRecord->update([
                'revoked_at' => now(),
                'last_used_at' => now(),
                'replaced_by_token_id' => $newRefreshTokenId,
            ]);
            return [
                'refresh_token' => $newRefreshTokenPlainText,
                'access_token' => $this->createAccessToken($refreshToken->user)
            ];
        });
    }
    public function handleTokenReuse(RefreshToken $refreshToken)
    {
        $refreshTokensInFamily = RefreshToken::where('token_family', $refreshToken->token_family)->whereNull('revoked_at')->get();
        foreach ($refreshTokensInFamily as $token) {
            $this->revokeRefreshToken($token);
        }
    }
    public function revokeRefreshToken(RefreshToken $refreshToken)
    {
        $refreshToken->update(['revoked_at' => now()]);
    }
    public function buildRefreshTokenCookie(string $refreshToken)
    {
        $expiresAfter = (int) config('sanctum.refresh_token_ttl_days');

        $minutes = $expiresAfter * 24 * 60; // Convert days to minutes
        return cookie(

            config('sanctum.cookie.name', 'refresh_token'),// Cookie name
            $refreshToken,// Cookie value
            $minutes,// Expiration in minutes
            config('session.domain'),//session domain
            config('sanctum.cookie.secure', false),// Secure
            true, // HttpOnly
            false, // Raw
            config('sanctum.cookie.same_site', 'lax')// SameSite
        );
    }
}