<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\Token;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TokenPrintController extends Controller
{
    public function show(Request $request, Token $token): View
    {
        $user = $request->user();

        if (! $user || ! $user->is_active || $user->role !== UserRole::ISSUER || $user->issuer_id !== $token->issuer_id) {
            abort(403, 'You are not authorized to print this token receipt.');
        }

        $token->load(['service', 'issuer']);

        return view('issuer.print', [
            'token' => $token,
            'autoPrint' => $request->boolean('autoprint'),
        ]);
    }
}
