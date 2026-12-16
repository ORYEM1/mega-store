<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\GoogleLoginCode;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Laravel\Socialite\Facades\Socialite;
use Illuminate\Support\Str;

class GoogleAuthController extends Controller
{
    /**
     * Redirect the customer to Google.
     */
    public function redirectToGoogle()
    {
        return Socialite::driver('google')->redirect();
    }

    /**
     * Handle Google's response.
     */
    public function handleGoogleCallback()
    {
        try {
            $googleUser = Socialite::driver('google')->user();

            $googleId = $googleUser->getId();
            $email = strtolower(trim($googleUser->getEmail() ?? ''));

            $emailVerified = $googleUser->user['email_verified'] ?? false;

            if (
                ! $googleId ||
                ! filter_var($email, FILTER_VALIDATE_EMAIL) ||
                $emailVerified !== true
            ) {
                return $this->googleErrorRedirect();
            }

            // First, look for an account already linked to this Google ID.
            $customer = Customer::where('google_id', $googleId)->first();

            // If not linked, look for an existing customer with this email.
            if (! $customer) {
                $customer = Customer::where('email', $email)->first();

                if ($customer) {
                    $customer->google_id = $googleId;
                    $customer->save();
                }
            }

            // Create a new customer if no matching account exists.
            if (! $customer) {
                $nameParts = preg_split(
                    '/\s+/',
                    trim($googleUser->getName() ?? 'Customer'),
                    2
                );

                $customer = Customer::create([
                    'first_name' => $nameParts[0] ?? 'Customer',
                    'last_name' => $nameParts[1] ?? '',
                    'email' => $email,
                    'google_id' => $googleId,
                    'phone' => null,
                    'password' => null,
                    'is_active' => true,
                ]);
            }

            // Do not allow inactive customer accounts to log in.
            if (! $customer->is_active) {
                return $this->googleErrorRedirect();
            }

            // Generate a short-lived, one-time login code.
            $plainCode = Str::random(64);

            GoogleLoginCode::create([
                'customer_id' => $customer->id,
                'code_hash' => hash('sha256', $plainCode),
                'expires_at' => now()->addMinute(),
            ]);

            $frontendUrl = rtrim(config('app.frontend_url'), '/');

            return redirect(
                $frontendUrl . '/auth/google/callback?code=' . urlencode($plainCode)
            );

        } catch (\Throwable $exception) {
            report($exception);

            return $this->googleErrorRedirect();
        }
    }

    /**
     * Exchange a one-time Google login code for a Sanctum token.
     */
    public function exchangeCode(Request $request)
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:100'],
        ]);

        $codeHash = hash('sha256', $validated['code']);

        $customer = DB::transaction(function () use ($codeHash) {
            $loginCode = GoogleLoginCode::where('code_hash', $codeHash)
                ->lockForUpdate()
                ->first();

            if (! $loginCode) {
                return null;
            }

            if ($loginCode->expires_at->isPast()) {
                $loginCode->delete();

                return null;
            }

            $customer = $loginCode->customer;

            // A login code can only be used once.
            $loginCode->delete();

            if (! $customer || ! $customer->is_active) {
                return null;
            }

            return $customer;
        });

        if (! $customer) {
            return response()->json([
                'message' => 'This Google login code is invalid or has expired. Please try again.',
            ], 422);
        }

        $token = $customer->createToken('customer-google-login')->plainTextToken;

        return response()->json([
            'message' => 'Google login successful.',
            'customer' => $customer,
            'token' => $token,
            'token_type' => 'Bearer',
        ]);
    }

    /**
     * Redirect back to the storefront when Google authentication fails.
     */
    private function googleErrorRedirect()
    {
        $frontendUrl = rtrim(config('app.frontend_url'), '/');

        return redirect(
            $frontendUrl . '/auth/google/callback?error=google_auth_failed'
        );
    }
}