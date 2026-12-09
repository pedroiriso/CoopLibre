<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DemoActionController extends Controller
{
    public function __invoke(Request $request, string $action): RedirectResponse
    {
        $labels = [
            'member' => 'La modificación de asociados fue autorizada',
            'payment' => 'La registración de pagos fue autorizada',
            'users' => 'La administración de usuarios fue autorizada',
        ];

        abort_unless(isset($labels[$action]), 404);

        DB::table('audit_events')->insert([
            'aggregate_type' => 'demo_action',
            'aggregate_id' => $request->user()->id,
            'event_name' => "demo.{$action}.authorized",
            'actor_legacy_user_id' => $request->user()->legacy_user_id,
            'metadata_json' => json_encode(['synthetic' => true], JSON_THROW_ON_ERROR),
            'occurred_at' => now(),
            'created_at' => now(),
        ]);

        return back()->with('status', $labels[$action].'. No se alteraron datos operativos.');
    }
}
