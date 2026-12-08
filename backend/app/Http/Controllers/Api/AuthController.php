<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Church;
use App\Models\User;
use App\Services\EmailDelivery;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    public function register(Request $request)
    {
        $request->merge(['email' => mb_strtolower(trim((string) $request->input('email')))]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', 'max:72', Password::min(8)],
            'church_name' => ['required', 'string', 'max:255'],
            'country' => ['required', 'string', 'max:255'],
            'terms' => ['accepted'],
        ]);

        $user = DB::transaction(function () use ($data) {
            $user = User::create(['name' => $data['name'], 'email' => $data['email'], 'password' => $data['password']]);
            $church = Church::create(['name' => $data['church_name'], 'country' => $data['country']]);
            $church->users()->attach($user->id, ['role' => 'owner']);
            return $user;
        });
        $sent = app(EmailDelivery::class)->attempt(fn () => $user->sendEmailVerificationNotification());
        return response()->json($this->payload($user) + ['verification_email_queued' => $sent], 201);
    }

    public function login(Request $request)
    {
        $request->merge(['email' => mb_strtolower(trim((string) $request->input('email')))]);
        $data = $request->validate(['email' => ['required', 'email', 'max:255'], 'password' => ['required', 'string', 'max:1024']]);
        $user = User::where('email', $data['email'])->first();
        // Check a valid dummy hash even if the account does not exist.
        $valid = Hash::check($data['password'], $user?->password ?? '$2y$12$LQv3c1yqBWVHxkd0LHAkCOYz6Ttx6VZmLVig8Y9q5eS4Tq6W6rq1K');
        if (! $user || ! $valid) {
            throw ValidationException::withMessages(['email' => ['The provided credentials are incorrect.']]);
        }
        return response()->json($this->payload($user));
    }

    public function me(Request $request)
    {
        return response()->json($this->account($request->user()));
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();
        return response()->noContent();
    }

    public function account(User $user): array
    {
        return ['user' => $user->only('id', 'name', 'email', 'email_verified_at'),
            'churches' => $user->hasVerifiedEmail()
                ? $user->churches()->get(['churches.id', 'name', 'country', 'description', 'location', 'website', 'onboarding_completed_at'])
                : []];
    }

    private function payload(User $user): array
    {
        return ['token' => $user->createToken('web', ['*'], now()->addDay())->plainTextToken] + $this->account($user);
    }
}
