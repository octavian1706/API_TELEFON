<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\StoreApiTokenRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Laravel\Sanctum\PersonalAccessToken;

class ApiTokenController extends Controller
{
    public function index(Request $request): Response
    {
        $tokens = $request->user()
            ->tokens()
            ->latest('id')
            ->get()
            ->map(fn (PersonalAccessToken $token): array => [
                'id' => $token->id,
                'name' => $token->name,
                'use_count' => (int) $token->getAttribute('use_count'),
                'last_used_at' => $token->last_used_at?->format('d.m.Y H:i'),
                'created_at' => $token->created_at?->format('d.m.Y H:i') ?? '',
            ])
            ->all();

        return Inertia::render('settings/ApiTokens', [
            'tokens' => $tokens,
            'plainTextToken' => $request->session()->get('plainTextToken'),
        ]);
    }

    public function store(StoreApiTokenRequest $request): RedirectResponse
    {
        $token = $request->user()->createToken($request->string('name')->toString());

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Cheia API a fost generată. Copiaz-o acum.',
        ]);

        return to_route('api-tokens.index')->with('plainTextToken', $token->plainTextToken);
    }

    public function destroy(Request $request, int $token): RedirectResponse
    {
        $deleted = $request->user()->tokens()->whereKey($token)->delete();

        abort_unless($deleted === 1, 404);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Cheia API a fost revocată.',
        ]);

        return to_route('api-tokens.index');
    }
}
