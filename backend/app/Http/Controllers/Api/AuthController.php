<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Church;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)],
            'church_name' => ['required', 'string', 'max:255'],
            'country' => ['required', 'string', 'max:255'],
            'terms' => ['accepted'],
        ]);

        return DB::transaction(function () use ($data) {
            $user = User::create(['name' => $data['name'], 'email' => $data['email'], 'password' => $data['password']]);
            $church = Church::create(['name' => $data['church_name'], 'country' => $data['country']]);
            $church->users()->attach($user->id, ['role' => 'owner']);
            return response()->json($this->payload($user), 201);
        });
    }

    public function login(Request $request)
    {
        $data = $request->validate(['email' => ['required', 'email'], 'password' => ['required', 'string']]);
        $user = User::where('email', $data['email'])->first();
        if (! $user || ! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages(['email' => ['The provided credentials are incorrect.']]);
        }
        return response()->json($this->payload($user));
    }

    public function me(Request $request)
    {
        return response()->json(['user' => $request->user()->only('id', 'name', 'email'), 'churches' => $request->user()->churches()->get(['churches.id', 'name', 'country'])]);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();
        return response()->noContent();
    }

    private function payload(User $user): array
    {
        return ['token' => $user->createToken('web', ['*'], now()->addDay())->plainTextToken,
            'user' => $user->only('id', 'name', 'email'),
            'churches' => $user->churches()->get(['churches.id', 'name', 'country'])];
    }
}
