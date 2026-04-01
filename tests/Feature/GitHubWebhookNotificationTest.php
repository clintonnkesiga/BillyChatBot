<?php

namespace Tests\Feature;

use App\Models\ChatSession;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class GitHubWebhookNotificationTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function it_notifies_chats_when_a_main_pull_request_is_opened(): void
    {
        config()->set('services.github.webhook_secret', 'github-secret');
        config()->set('services.telegram.bot_token', 'telegram-token');

        ChatSession::query()->create([
            'channel' => 'telegram',
            'external_chat_id' => '1001',
            'external_user_id' => '5001',
            'display_name' => 'Nate',
        ]);

        Http::fake([
            'https://api.telegram.org/*' => Http::response(['ok' => true], 200),
        ]);

        $payload = [
            'action' => 'opened',
            'repository' => ['full_name' => 'acme/billing'],
            'pull_request' => [
                'number' => 42,
                'title' => 'Promote develop to main',
                'base' => ['ref' => 'main'],
                'html_url' => 'https://github.com/acme/billing/pull/42',
            ],
        ];

        $response = $this->withHeaders([
            'X-GitHub-Event' => 'pull_request',
            'X-Hub-Signature-256' => 'sha256='.hash_hmac('sha256', json_encode($payload, JSON_THROW_ON_ERROR), 'github-secret'),
        ])->postJson('/webhooks/github', $payload);

        $response->assertOk();

        Http::assertSent(function ($request): bool {
            return str_contains($request->url(), 'api.telegram.org/bottelegram-token/sendMessage')
                && str_contains((string) ($request['text'] ?? ''), 'opened against main');
        });
    }

    #[Test]
    public function it_notifies_chats_when_a_status_check_fails(): void
    {
        config()->set('services.telegram.bot_token', 'telegram-token');

        ChatSession::query()->create([
            'channel' => 'telegram',
            'external_chat_id' => '1001',
            'external_user_id' => '5001',
            'display_name' => 'Nate',
        ]);

        Http::fake([
            'https://api.telegram.org/*' => Http::response(['ok' => true], 200),
        ]);

        $response = $this->withHeaders([
            'X-GitHub-Event' => 'status',
        ])->postJson('/webhooks/github', [
            'state' => 'failure',
            'sha' => 'abc123456789',
            'context' => 'ci/test',
            'description' => 'Tests failed',
            'target_url' => 'https://github.com/acme/billing/actions/runs/1',
            'repository' => ['full_name' => 'acme/billing'],
        ]);

        $response->assertOk();

        Http::assertSent(function ($request): bool {
            return str_contains($request->url(), 'api.telegram.org/bottelegram-token/sendMessage')
                && str_contains((string) ($request['text'] ?? ''), 'failing check on acme/billing');
        });
    }

    #[Test]
    public function it_notifies_chats_when_a_pull_request_is_merged(): void
    {
        config()->set('services.telegram.bot_token', 'telegram-token');

        ChatSession::query()->create([
            'channel' => 'telegram',
            'external_chat_id' => '1001',
            'external_user_id' => '5001',
            'display_name' => 'Nate',
        ]);

        Http::fake([
            'https://api.telegram.org/*' => Http::response(['ok' => true], 200),
        ]);

        $response = $this->withHeaders([
            'X-GitHub-Event' => 'pull_request',
        ])->postJson('/webhooks/github', [
            'action' => 'closed',
            'repository' => ['full_name' => 'acme/billing'],
            'pull_request' => [
                'number' => 42,
                'title' => 'Promote develop to main',
                'merged' => true,
                'html_url' => 'https://github.com/acme/billing/pull/42',
            ],
        ]);

        $response->assertOk();

        Http::assertSent(function ($request): bool {
            return str_contains($request->url(), 'api.telegram.org/bottelegram-token/sendMessage')
                && str_contains((string) ($request['text'] ?? ''), 'merged successfully');
        });
    }
}
