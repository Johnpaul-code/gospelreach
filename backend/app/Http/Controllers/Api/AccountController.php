<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\EmailDelivery;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password as PasswordBroker;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class AccountController extends Controller
{
    public function verify(Request $request, string $id, string $hash)
    {
        $user = User::findOrFail($id);
        abort_unless(hash_equals(sha1($user->getEmailForVerification()), $hash), 403);
        if (! $user->hasVerifiedEmail() && $user->markEmailAsVerified()) {
            event(new Verified($user));
        }
        return redirect()->away(rtrim(config('app.frontend_url'), '/').'/email-verified');
    }

    public function resend(Request $request)
    {
        if (! $request->user()->hasVerifiedEmail()) {
            if (! app(EmailDelivery::class)->attempt(fn () => $request->user()->sendEmailVerificationNotification())) {
                return response()->json(['message' => 'Verification email could not be sent. Please try again later.'], 503);
            }
        }
        return response()->json(['message' => 'If verification is needed, an email has been queued.']);
    }

    public function forgot(Request $request)
    {
        $request->merge(['email' => mb_strtolower(trim((string) $request->input('email')))]);
        $data = $request->validate(['email' => ['required', 'email', 'max:255']]);
        app(EmailDelivery::class)->attempt(fn () => PasswordBroker::sendResetLink($data));
        return response()->json(['message' => 'If an account exists, a reset link may be sent. If it does not arrive, please try again later.']);
    }

    public function reset(Request $request)
    {
        $request->merge(['email' => mb_strtolower(trim((string) $request->input('email')))]);
        $data = $request->validate(['token' => ['required', 'string'], 'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'confirmed', 'max:72', Password::min(8)]]);
        $status = PasswordBroker::reset($data, function (User $user, string $password) {
            DB::transaction(function () use ($user, $password) {
                $user->forceFill(['password' => Hash::make($password), 'remember_token' => Str::random(60)])->save();
                $user->tokens()->delete();
            });
            event(new PasswordReset($user));
        });
        if ($status !== PasswordBroker::PASSWORD_RESET) {
            return response()->json(['message' => 'The reset link is invalid or expired.'], 422);
        }
        return response()->json(['message' => 'Password reset. Please log in.']);
    }

    public function update(Request $request, AuthController $auth)
    {
        $user = $request->user();
        if ($request->has('email')) {
            $request->merge(['email' => mb_strtolower(trim((string) $request->input('email')))]);
        }
        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'email' => ['sometimes', 'required', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'current_password' => ['required', 'current_password'],
            'password' => ['sometimes', 'required', 'confirmed', 'max:72', Password::min(8)],
        ]);
        $emailChanged = isset($data['email']) && $data['email'] !== $user->email;
        $passwordChanged = isset($data['password']);
        DB::transaction(function () use ($user, $data, $emailChanged, $passwordChanged) {
            if ($emailChanged || $passwordChanged) PasswordBroker::broker()->deleteToken($user);
            $user->fill(collect($data)->only(['name', 'email', 'password'])->all());
            if ($emailChanged) $user->email_verified_at = null;
            $user->save();
            if ($passwordChanged || $emailChanged) $user->tokens()->delete();
        });
        $emailSent = ! $emailChanged || app(EmailDelivery::class)->attempt(fn () => $user->sendEmailVerificationNotification());
        if ($emailChanged || $passwordChanged) {
            return response()->json(['message' => 'Account updated. Please log in again.', 'reauthenticate' => true, 'verification_email_queued' => $emailSent]);
        }
        return response()->json($auth->account($user));
    }
}
