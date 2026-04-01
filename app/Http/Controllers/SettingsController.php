<?php

namespace App\Http\Controllers;

use App\Models\IntegrationSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingsController extends Controller
{
    /**
     * @var array<string, array<int, string>>
     */
    private array $sections = [
        'github' => [
            'github_app_id',
            'github_app_private_key',
            'github_allowed_repositories',
        ],
        'telegram' => [
            'telegram_bot_token',
            'telegram_webhook_secret',
        ],
        'whatsapp' => [
            'whatsapp_token',
            'whatsapp_phone_number_id',
            'whatsapp_verify_token',
        ],
    ];

    /**
     * @var array<int, string>
     */
    private array $secretFields = [
        'github_app_private_key',
        'telegram_bot_token',
        'telegram_webhook_secret',
        'whatsapp_token',
        'whatsapp_verify_token',
    ];

    public function edit(): View
    {
        return view('settings.edit', [
            'settings' => IntegrationSetting::current(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $section = (string) $request->input('section');

        if (! array_key_exists($section, $this->sections)) {
            abort(404);
        }

        $validated = $request->validate([
            'github_app_id' => ['nullable', 'string', 'max:255'],
            'github_app_private_key' => ['nullable', 'string'],
            'github_allowed_repositories' => ['nullable', 'string'],
            'telegram_bot_token' => ['nullable', 'string'],
            'telegram_webhook_secret' => ['nullable', 'string', 'max:255'],
            'whatsapp_token' => ['nullable', 'string'],
            'whatsapp_phone_number_id' => ['nullable', 'string', 'max:255'],
            'whatsapp_verify_token' => ['nullable', 'string', 'max:255'],
        ]);

        $settings = IntegrationSetting::current();
        $payload = collect($validated)
            ->only($this->sections[$section])
            ->reject(function (mixed $value, string $key): bool {
                return in_array($key, $this->secretFields, true) && trim((string) $value) === '';
            })
            ->all();

        $settings->fill($payload)->save();

        if ($section === 'github') {
            config()->set('services.github.app_id', $validated['github_app_id'] ?: null);
            config()->set('services.github.app.private_key', $validated['github_app_private_key'] ?: null);
            config()->set('services.github.allowed_repositories', $validated['github_allowed_repositories'] ?: '');
        }

        if ($section === 'telegram') {
            config()->set('services.telegram.bot_token', $validated['telegram_bot_token'] ?: null);
            config()->set('services.telegram.webhook_secret', $validated['telegram_webhook_secret'] ?: null);
        }

        if ($section === 'whatsapp') {
            config()->set('services.whatsapp.token', $validated['whatsapp_token'] ?: null);
            config()->set('services.whatsapp.phone_number_id', $validated['whatsapp_phone_number_id'] ?: null);
            config()->set('services.whatsapp.verify_token', $validated['whatsapp_verify_token'] ?: null);
        }

        return redirect()
            ->route('settings.edit')
            ->with('status', ucfirst($section).' settings saved.');
    }
}
