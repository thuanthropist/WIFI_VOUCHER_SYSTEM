<?php

namespace App\Http\Controllers\Super;

use App\Http\Controllers\Controller;
use App\Models\SuperAuditLog;
use App\Support\Totp;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Set up the authenticator app once, then give a code every session. */
class TwoFactorController extends Controller
{
    public function setup(Request $request): View|RedirectResponse
    {
        $admin = Auth::guard('super')->user();

        if ($admin->hasTwoFactor()) {
            return redirect()->route('super.dashboard');
        }

        // The secret lives in the session until a code proves the app has it.
        $secret = $request->session()->get('super_2fa_pending') ?? tap(Totp::generateSecret(), fn ($s) => $request->session()->put('super_2fa_pending', $s));
        $uri = Totp::uri(config('app.name').' Control center', $admin->email, $secret);

        return view('super.two-factor-setup', [
            'secret' => trim(chunk_split($secret, 4, ' ')),
            'qr' => (new QRCode(new QROptions(['outputBase64' => false, 'svgAddXmlHeader' => false])))->render($uri),
        ]);
    }

    public function confirm(Request $request): View|RedirectResponse
    {
        $request->validate(['code' => 'required|string']);
        $admin = Auth::guard('super')->user();
        $secret = $request->session()->get('super_2fa_pending');

        if (! $secret || ! ($step = Totp::verify($secret, $request->input('code')))) {
            throw ValidationException::withMessages(['code' => 'That code is not right. Check the time on your phone and try the newest code.']);
        }

        $codes = $admin->enableTwoFactor($secret, $step);
        $request->session()->forget('super_2fa_pending');
        $request->session()->put('super_2fa_passed', true);
        SuperAuditLog::record('2fa.enabled');

        return view('super.two-factor-recovery', ['codes' => $codes]);
    }

    public function challenge(): View|RedirectResponse
    {
        return Auth::guard('super')->user()->hasTwoFactor() ? view('super.two-factor-challenge') : redirect()->route('super.2fa.setup');
    }

    public function verify(Request $request): RedirectResponse
    {
        $request->validate(['code' => 'required|string|max:20']);
        $admin = Auth::guard('super')->user();

        if (! $admin->hasTwoFactor() || ! $admin->passTwoFactor($request->input('code'))) {
            SuperAuditLog::record('2fa.failed');

            throw ValidationException::withMessages(['code' => 'That code is not right.']);
        }

        $request->session()->regenerate();
        $request->session()->put('super_2fa_passed', true);
        SuperAuditLog::record('2fa.passed');

        return redirect()->intended(route('super.dashboard'));
    }
}
