<?php

namespace App\Http\Controllers\Quran\Auth;

use App\Exceptions\GeneralException;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;

class ResetPasswordController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'token' => 'required|min:10',
            'email' => 'required|email'
        ]);

        ['user' => $user, 'token' => $reset] = $this->getUserAndToken($request->get('email'), $request->get('token'));

        throw_if(!($reset && $user), new GeneralException('Invalid or expired token'));

        // The form posts back the token from the link, never the stored hash.
        $token = ['email' => $user->email, 'token' => (string) $request->get('token')];

        return view('auth.reset-password', compact('token'));

    }

    public function update(Request $request): \Illuminate\Http\JsonResponse
    {
        $this->validate($request, [
            'password' => ['required', Password::min(8)
                ->letters()
                ->mixedCase()
                ->numbers()
                ->symbols()
                ->uncompromised()
            ],
            'confirm_password' => 'required_with:password|same:password'
        ]);

        ['user' => $user, 'token' => $token] = $this->getUserAndToken($request->get('email'), $request->get('token'));

        throw_if(!($token && $user), new GeneralException('Invalid or expired token'));

        $user->update([
            'password' => $request->get('password')
        ]);

        DB::table('password_reset_tokens')
            ->where('email', $user->email)
            ->delete();

        auth()->login($user);

        return response()->json([
            'status' => true,
            'message' => 'Password has been reset successfully',
            'redirectUrl' => route('dashboard')
        ]);
    }

    public function getUserAndToken($email, $token = null): array
    {
        $user = User::where('email', $email)
            ->first();

        $reset = null;

        if ($user && is_string($token) && $token !== '') {
            $reset = DB::table('password_reset_tokens')
                ->where('email', $user->email)
                ->first();

            // Tokens are stored hashed and expire after 20 minutes.
            if (! $reset
                || ! hash_equals((string) $reset->token, hash('sha256', $token))
                || Carbon::parse($reset->created_at)->addMinutes(20)->isPast()) {
                $reset = null;
            }
        }

        return ['user' => $user, 'token' => $reset];
    }

}
