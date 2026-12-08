<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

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
}
