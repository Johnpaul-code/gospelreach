<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ChurchController extends Controller
{
    // Always resolve through the current user's memberships, never a global ID lookup.
    public function show(Request $request, string $church)
    {
        return response()->json($request->user()->churches()->where('churches.id', $church)->firstOrFail(['churches.id', 'name', 'country']));
    }

    public function update(Request $request, string $church)
    {
        $workspace = $request->user()->churches()->where('churches.id', $church)->firstOrFail();
        abort_unless(in_array($workspace->pivot->role, ['owner', 'admin'], true), 403);
        $data = $request->validate(['name' => ['sometimes', 'required', 'string', 'max:255'], 'country' => ['sometimes', 'required', 'string', 'max:255']]);
        $workspace->update($data);
        return response()->json($workspace->only('id', 'name', 'country'));
    }
    public function completeOnboarding(Request $request, string $church)
    {
        $workspace = $request->user()->churches()->where('churches.id', $church)->firstOrFail();
        abort_unless(in_array($workspace->pivot->role, ['owner', 'admin'], true), 403);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'country' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'location' => ['nullable', 'string', 'max:255'],
            'website' => ['nullable', 'url:http,https', 'max:255'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);
        $oldLogo = $workspace->logo_path;
        $newLogo = null;
        if ($request->hasFile('logo')) {
            $newLogo = $request->file('logo')->store('church-logos', 'local');
            abort_if($newLogo === false, 500);
        }
        unset($data['logo']);
        if ($newLogo) $data['logo_path'] = $newLogo;
        $data['onboarding_completed_at'] = now();
        try {
            $workspace->update($data);
        } catch (\Throwable $error) {
            if ($newLogo) Storage::disk('local')->delete($newLogo);
            throw $error;
        }
        if ($newLogo && $oldLogo) Storage::disk('local')->delete($oldLogo);
        return response()->json($workspace->only('id', 'name', 'country', 'description', 'location', 'website', 'onboarding_completed_at'));
    }

    public function logo(Request $request, string $church)
    {
        $workspace = $request->user()->churches()->where('churches.id', $church)->firstOrFail();
        abort_unless($workspace->logo_path && Storage::disk('local')->exists($workspace->logo_path), 404);
        return Storage::disk('local')->response($workspace->logo_path, null, ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }

}
