<?php

namespace App\Http\Controllers;

use App\Auth\LegacyAuthenticator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SessionController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(Request $request, LegacyAuthenticator $legacyAuthenticator): RedirectResponse
    {
        $credentials = $request->validate([
            'username' => ['required', 'string', 'max:80'],
            'password' => ['required', 'string', 'max:255'],
        ]);

        $identity = trim($credentials['username']);
        $localField = str_contains($identity, '@') ? 'email' : 'username';
        $authenticated = Auth::attempt([$localField => $identity, 'password' => $credentials['password']]);

        if (! $authenticated) {
            $legacyUser = $legacyAuthenticator->attempt($identity, $credentials['password']);
            if ($legacyUser !== null) {
                Auth::login($legacyUser);
                $authenticated = true;
            }
        }

        if (! $authenticated) {
            throw ValidationException::withMessages([
                'username' => 'El usuario o la contraseña no son correctos.',
            ]);
        }

        $request->session()->regenerate();
        $this->auditLogin($request);

        return redirect()->intended(route('demo.workflow'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'Sesión cerrada correctamente.');
    }

    private function auditLogin(Request $request): void
    {
        if (! Schema::hasTable('audit_events')) {
            return;
        }

        DB::table('audit_events')->insert([
            'aggregate_type' => 'user',
            'aggregate_id' => $request->user()->id,
            'event_name' => 'auth.login',
            'actor_legacy_user_id' => $request->user()->legacy_user_id,
            'metadata_json' => json_encode(['source' => $request->user()->is_demo ? 'synthetic-demo' : 'legacy-migration'], JSON_THROW_ON_ERROR),
            'occurred_at' => now(),
            'created_at' => now(),
        ]);
    }
}
