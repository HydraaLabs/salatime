<?php

namespace App\Http\Controllers\Quran\Auth;

use App\Exceptions\GeneralException;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rules\Password;

class UserJoinController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'invitation_token' => 'required|string|max:200',
        ]);

        $user = $this->invitedUser($request->email, $request->invitation_token);

        if (!$user) {
            return abort(403, 'Unauthorized action.');
        }

        // The form posts back the token from the link, never the stored hash.
        $user = ['email' => $user->email, 'first_name' => $user->first_name, 'last_name' => $user->last_name, 'invitation_token' => (string) $request->invitation_token];

        return view('auth.join-user', compact('user'));
    }


    public function store(Request $request)
    {
        $request->validate([
            'email' => 'required|max:50|email',
            'invitation_token' => 'required|string|max:200',
            'password' => ['required', Password::min(8)
                ->letters()
                ->mixedCase()
                ->numbers()
                ->symbols()
                ->uncompromised()
            ],
            'confirm_password' => 'required_with:password|same:password'
        ]);

        $user = $this->invitedUser($request->input('email'), $request->input('invitation_token'));

        if ($user) {
            // Update user information
            $user->password = $request->password;
            $user->invitation_token = null; // Mark invitation token as used
            $user->save();

            return response()->json([
                'status' => true,
                'message' => 'User profile completed successfully.',
            ]);
        } else {
            return response()->json([
                'status' => false,
                'message' => 'Invalid or expired invitation.',
            ], 401);
        }
    }

    /**
     * Invitations are stored hashed and expire 7 days after they were sent.
     */
    private function invitedUser(?string $email, ?string $token): ?User
    {
        if (! is_string($email) || ! is_string($token) || $token === '') {
            return null;
        }

        $user = User::query()
            ->where('email', $email)
            ->where('invitation_token', hash('sha256', $token))
            ->first();

        if (! $user || Carbon::parse($user->created_at)->addDays(7)->isPast()) {
            return null;
        }

        return $user;
    }
}
