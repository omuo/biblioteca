<?php

namespace App\Http\Controllers;

use App\Models\RecoveryCode;
use App\Support\Audit;
use App\Support\Totp;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class TwoFactorController extends Controller
{
    public function challenge(Request $request)
    {
        $user = $request->user();
        if (! $user->hasTotp() || $request->session()->get('totp_ok')) {
            return redirect()->route('dashboard');
        }

        return view('auth.challenge');
    }

    public function verify(Request $request)
    {
        $user = $request->user();
        $data = $request->validate(['code' => ['required', 'string', 'max:32']]);
        $key = '2fa:'.$user->id;
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['code' => __('auth.throttle', ['seconds' => RateLimiter::availableIn($key)])]);
        }

        $step = Totp::verify($user->totp_secret, $data['code'], $user->totp_last_step);
        if ($step !== null) {
            $user->forceFill(['totp_last_step' => $step])->save();
            Audit::log('auth.totp_verified');
        } elseif (RecoveryCode::consume($user, $data['code'])) {
            Audit::log('auth.recovery_code_used');
        } else {
            RateLimiter::hit($key, 300);
            Audit::log('auth.totp_failed');
            throw ValidationException::withMessages(['code' => __('app.twofactor.invalid')]);
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();
        $request->session()->put('totp_ok', true);

        return redirect()->intended(route('dashboard'));
    }

    public function setup(Request $request)
    {
        $user = $request->user();
        if ($user->hasTotp()) {
            return redirect()->route('dashboard');
        }
        $secret = $request->session()->get('totp_pending_secret') ?? Totp::generateSecret();
        $request->session()->put('totp_pending_secret', $secret);
        $uri = Totp::uri(config('biblioteca.totp_issuer'), $user->email, $secret);
        $qr = (new Writer(new ImageRenderer(new RendererStyle(220, 1), new SvgImageBackEnd)))->writeString($uri);

        return view('auth.setup', ['secret' => $secret, 'qr' => $qr]);
    }

    public function confirm(Request $request)
    {
        $user = $request->user();
        abort_if($user->hasTotp(), 403);
        $data = $request->validate(['code' => ['required', 'string', 'max:10']]);
        $secret = $request->session()->get('totp_pending_secret');
        $step = $secret ? Totp::verify($secret, $data['code']) : null;
        if ($step === null) {
            throw ValidationException::withMessages(['code' => __('app.twofactor.invalid')]);
        }

        $user->forceFill(['totp_secret' => $secret, 'totp_confirmed_at' => now(), 'totp_last_step' => $step])->save();
        $codes = RecoveryCode::regenerate($user);
        $request->session()->forget('totp_pending_secret');
        $request->session()->regenerate();
        $request->session()->put('totp_ok', true);
        Audit::log('totp.enabled');

        return view('auth.recovery-codes', ['codes' => $codes]);
    }

    public function regenerateCodes(Request $request)
    {
        $user = $request->user();
        $request->validate(['password' => ['required', 'current_password']]);
        $codes = RecoveryCode::regenerate($user);
        Audit::log('totp.recovery_codes_regenerated');

        return view('auth.recovery-codes', ['codes' => $codes]);
    }
}
