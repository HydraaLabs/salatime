<?php

namespace App\Http\Controllers\Quran\Auth;

use App\Exceptions\GeneralException;
use App\Http\Controllers\Controller;
use App\Mail\Auth\PasswordResetMail;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Symfony\Component\Mailer\Exception\TransportException;

class ForgotPasswordController extends Controller
{
    public function index()
    {
        return view('auth.forgot-password');
    }

    /**
     * @throws GeneralException
     */
    public function store(Request $request): \Illuminate\Http\JsonResponse
    {
        if (env('IS_DEMO')){
            return response()->json([
                'status' => true,
                'message' => 'In demo version not available'
            ],403);
        }

        $request->validate([
            'email' => 'required|email'
        ]);

        // Same answer whether or not the address belongs to an account.
        $sent = response()->json([
            'status' => true,
            'message' => 'If this email belongs to an account, a password reset link has been sent.'
        ]);

        try {
            DB::beginTransaction();

            $user = User::query()->where('email', $request->email)->first();

            if (!$user) {
                DB::rollBack();
                return $sent;
            }

            $existingToken = DB::table('password_reset_tokens')
                ->where('email', $user->email)
                ->first();

            if ($existingToken) {
                $createdAt = Carbon::parse($existingToken->created_at);
                $currentTime = Carbon::now();

                $createdAt->addMinutes(15);

                if ($currentTime->lessThan($createdAt)) {
                    DB::rollBack();
                    return $sent;
                }
            }

            // Random token mailed to the user; only its hash is stored.
            $createToken = Str::random(64);

            DB::table('password_reset_tokens')->updateOrInsert(
                ['email' => $user->email],
                [
                    'token' => hash('sha256', $createToken),
                    'created_at' => Carbon::now()
                ]
            );

            Mail::to($user->email)
                ->send(
                    (new PasswordResetMail($user, $createToken))
                        ->onQueue('high')
                        ->delay(5)
                );

            DB::commit();

            return $sent;

        } catch (TransportException $exception) {
            DB::rollBack();
            throw new GeneralException('Email setup has been incorrect! Please contact with admin');
        } catch (\Exception $exception) {
            DB::rollBack();
            throw new GeneralException('Forgot password send has been failed!');
        }
    }


}
