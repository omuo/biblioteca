<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Support\Audit;
use App\Support\MailSettings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Throwable;

class SettingsController extends Controller
{
    public function edit()
    {
        return view('admin.settings', ['s' => [
            'host' => Setting::get('mail_host'), 'port' => Setting::get('mail_port', '587'),
            'scheme' => Setting::get('mail_scheme', 'smtp'), 'username' => Setting::get('mail_username'),
            'has_password' => Setting::get('mail_password') !== null,
            'password_length' => MailSettings::storedPasswordLength(),
            'from_address' => Setting::get('mail_from_address'), 'from_name' => Setting::get('mail_from_name', config('app.name')),
            'totp_required_readers' => Setting::bool('totp_required_readers', true),
        ]]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'mail_host' => ['nullable', 'string', 'max:255'],
            'mail_port' => ['nullable', 'integer', 'between:1,65535'],
            'mail_scheme' => ['required', Rule::in(['smtp', 'smtps'])],
            'mail_username' => ['nullable', 'string', 'max:255'],
            'mail_password' => ['nullable', 'string', 'max:1024'],
            'mail_from_address' => ['nullable', 'email', 'max:255'],
            'mail_from_name' => ['nullable', 'string', 'max:255'],
        ]);
        foreach (['mail_host', 'mail_port', 'mail_scheme', 'mail_username', 'mail_from_address', 'mail_from_name'] as $key) {
            Setting::put($key, $data[$key] ?? null);
        }
        if (! empty($data['mail_password'])) {
            Setting::put('mail_password', Crypt::encryptString($data['mail_password']));
        }
        Setting::put('totp_required_readers', $request->boolean('totp_required_readers') ? '1' : '0');
        Audit::log('settings.updated', null, ['smtp_host' => $data['mail_host'] ?? null, 'totp_required_readers' => $request->boolean('totp_required_readers')]);

        return back()->with('status', __('app.saved'));
    }

    public function testMail(Request $request)
    {
        MailSettings::apply();
        Mail::purge();
        try {
            Mail::raw(__('app.settings.test_body'), fn ($m) => $m->to($request->user()->email)->subject(__('app.settings.test_subject')));
        } catch (Throwable $e) {
            report($e);

            return back()->withErrors(['mail' => __('app.settings.test_failed').' '.MailSettings::describe($e).' — '.MailSettings::summary()]);
        }
        Audit::log('settings.mail_tested');

        return back()->with('status', __('app.settings.test_sent'));
    }
}
