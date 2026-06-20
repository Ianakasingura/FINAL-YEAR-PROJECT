<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use PragmaRX\Google2FA\Google2FA;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

class MfaController extends Controller
{
    public function index(Request $request)
    {
        // If they are already verified, send them to dashboard
        if ($request->session()->get('mfa_verified') === true) {
            return redirect()->route('icis.dashboard');
        }

        // Verify flow
        return view('staff.mfa.verify');
    }

    public function verify(Request $request)
    {
        $request->validate([
            'totp_code' => ['required', 'string', 'size:6']
        ]);

        $user = $request->user();
        $google2fa = new Google2FA();

        $secretFile = base_path('MFA_SECRET.txt');
        if (!file_exists($secretFile)) {
            return back()->withErrors(['totp_code' => 'Global MFA secret not found on server.']);
        }

        $secret = trim(file_get_contents($secretFile));

        $valid = $google2fa->verifyKey($secret, $request->input('totp_code'));

        if ($valid) {
            $request->session()->put('mfa_verified', true);
            
            \App\Models\AuditLog::record($user, 'MFA_SUCCESS', null, [], $request->ip(), $request->userAgent());

            return redirect()->intended(route('icis.dashboard'));
        }

        \App\Models\AuditLog::record($user, 'MFA_FAILED', null, [], $request->ip(), $request->userAgent());

        return back()->withErrors(['totp_code' => 'Invalid authentication code. Please try again.']);
    }
}
