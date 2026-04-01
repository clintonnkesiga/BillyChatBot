<?php

namespace Tests\Feature;

use App\Services\Deployment\ProductionDeploymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class BotWebhookTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function telegram_webhook_sets_default_repository_and_replies(): void
    {
        config()->set('services.github.app_id', '');
        config()->set('services.github.app.private_key', '');
        config()->set('services.github.allowed_repositories', '');
        config()->set('services.telegram.bot_token', 'telegram-token');
        config()->set('services.telegram.webhook_secret', 'shared-secret');

        Http::fake([
            'https://api.telegram.org/*' => Http::response(['ok' => true], 200),
        ]);

        $response = $this->postJson('/webhooks/telegram', [
            'message' => [
                'text' => 'use acme/billing',
                'chat' => ['id' => '1001'],
                'from' => ['id' => '5001', 'first_name' => 'Nate'],
            ],
        ], [
            'X-Telegram-Bot-Api-Secret-Token' => 'shared-secret',
        ]);

        $response->assertOk();

        $this->assertDatabaseHas('repository_connections', [
            'full_name' => 'acme/billing',
        ]);

        $this->assertDatabaseHas('chat_sessions', [
            'channel' => 'telegram',
            'external_chat_id' => '1001',
        ]);

        $this->assertDatabaseHas('command_logs', [
            'channel' => 'telegram',
            'action' => 'use_repository',
            'status' => 'success',
        ]);
    }

    #[Test]
    public function telegram_webhook_can_show_pull_request_details_from_github(): void
    {
        config()->set('services.github.token', 'github-token');
        config()->set('services.github.app_id', '');
        config()->set('services.github.app.private_key', '');
        config()->set('services.github.allowed_repositories', '');
        config()->set('services.telegram.bot_token', 'telegram-token');
        config()->set('services.telegram.webhook_secret', 'shared-secret');

        Http::fake([
            'https://api.github.com/repos/acme/billing/pulls/42' => Http::response([
                'title' => 'Add PR bot workflow',
                'state' => 'open',
                'mergeable' => true,
                'html_url' => 'https://github.com/acme/billing/pull/42',
                'body' => 'Implements the first PR bot slice.',
                'user' => ['login' => 'octocat'],
                'head' => ['ref' => 'feature/pr-bot', 'sha' => 'abc123'],
                'base' => ['ref' => 'main'],
            ], 200),
            'https://api.github.com/repos/acme/billing/pulls/42/files' => Http::response([
                ['filename' => 'app/Services/Bot/BotCommandHandler.php', 'status' => 'modified'],
                ['filename' => 'app/Services/GitHub/GitHubPullRequestService.php', 'status' => 'added'],
            ], 200),
            'https://api.github.com/repos/acme/billing/commits/abc123/status' => Http::response([
                'state' => 'success',
                'total_count' => 1,
                'statuses' => [
                    ['context' => 'ci/test', 'state' => 'success'],
                ],
            ], 200),
            'https://api.telegram.org/*' => Http::response(['ok' => true], 200),
        ]);

        $this->postJson('/webhooks/telegram', [
            'message' => [
                'text' => 'use acme/billing',
                'chat' => ['id' => '1001'],
                'from' => ['id' => '5001', 'first_name' => 'Nate'],
            ],
        ], [
            'X-Telegram-Bot-Api-Secret-Token' => 'shared-secret',
        ])->assertOk();

        $response = $this->postJson('/webhooks/telegram', [
            'message' => [
                'text' => 'show #42',
                'chat' => ['id' => '1001'],
                'from' => ['id' => '5001', 'first_name' => 'Nate'],
            ],
        ], [
            'X-Telegram-Bot-Api-Secret-Token' => 'shared-secret',
        ]);

        $response->assertOk();

        $this->assertDatabaseHas('command_logs', [
            'channel' => 'telegram',
            'action' => 'show_pull_request',
            'pull_request_number' => 42,
            'status' => 'success',
        ]);
    }

    #[Test]
    public function telegram_webhook_can_list_open_pull_requests(): void
    {
        config()->set('services.github.token', 'github-token');
        config()->set('services.github.app_id', '');
        config()->set('services.github.app.private_key', '');
        config()->set('services.github.allowed_repositories', '');
        config()->set('services.telegram.bot_token', 'telegram-token');
        config()->set('services.telegram.webhook_secret', 'shared-secret');

        Http::fake([
            'https://api.github.com/repos/acme/billing/pulls*' => Http::response([
                [
                    'number' => 42,
                    'title' => 'Add PR bot workflow',
                    'html_url' => 'https://github.com/acme/billing/pull/42',
                    'user' => ['login' => 'octocat'],
                ],
                [
                    'number' => 41,
                    'title' => 'Fix webhook handling',
                    'html_url' => 'https://github.com/acme/billing/pull/41',
                    'user' => ['login' => 'hubot'],
                ],
            ], 200),
            'https://api.telegram.org/*' => Http::response(['ok' => true], 200),
        ]);

        $this->postJson('/webhooks/telegram', [
            'message' => [
                'text' => 'use acme/billing',
                'chat' => ['id' => '1001'],
                'from' => ['id' => '5001', 'first_name' => 'Nate'],
            ],
        ], [
            'X-Telegram-Bot-Api-Secret-Token' => 'shared-secret',
        ])->assertOk();

        $response = $this->postJson('/webhooks/telegram', [
            'message' => [
                'text' => 'check prs',
                'chat' => ['id' => '1001'],
                'from' => ['id' => '5001', 'first_name' => 'Nate'],
            ],
        ], [
            'X-Telegram-Bot-Api-Secret-Token' => 'shared-secret',
        ]);

        $response->assertOk();

        $this->assertDatabaseHas('command_logs', [
            'channel' => 'telegram',
            'action' => 'list_pull_requests',
            'status' => 'success',
        ]);
    }

    #[Test]
    public function telegram_webhook_can_list_open_pull_requests_for_a_target_branch(): void
    {
        config()->set('services.github.token', 'github-token');
        config()->set('services.github.app_id', '');
        config()->set('services.github.app.private_key', '');
        config()->set('services.github.allowed_repositories', '');
        config()->set('services.telegram.bot_token', 'telegram-token');
        config()->set('services.telegram.webhook_secret', 'shared-secret');

        Http::fake([
            'https://api.github.com/repos/acme/billing/pulls*' => Http::response([
                [
                    'number' => 50,
                    'title' => 'Promote develop to main',
                    'html_url' => 'https://github.com/acme/billing/pull/50',
                    'user' => ['login' => 'release-bot'],
                ],
            ], 200),
            'https://api.telegram.org/*' => Http::response(['ok' => true], 200),
        ]);

        $this->postJson('/webhooks/telegram', [
            'message' => [
                'text' => 'use acme/billing',
                'chat' => ['id' => '1001'],
                'from' => ['id' => '5001', 'first_name' => 'Nate'],
            ],
        ], [
            'X-Telegram-Bot-Api-Secret-Token' => 'shared-secret',
        ])->assertOk();

        $response = $this->postJson('/webhooks/telegram', [
            'message' => [
                'text' => 'check prs main',
                'chat' => ['id' => '1001'],
                'from' => ['id' => '5001', 'first_name' => 'Nate'],
            ],
        ], [
            'X-Telegram-Bot-Api-Secret-Token' => 'shared-secret',
        ]);

        $response->assertOk();

        Http::assertSent(function ($request): bool {
            return str_contains($request->url(), '/repos/acme/billing/pulls')
                && $request['base'] === 'main';
        });
    }

    #[Test]
    public function telegram_webhook_can_open_a_pull_request(): void
    {
        config()->set('services.github.token', 'github-token');
        config()->set('services.github.app_id', '');
        config()->set('services.github.app.private_key', '');
        config()->set('services.github.allowed_repositories', '');
        config()->set('services.telegram.bot_token', 'telegram-token');
        config()->set('services.telegram.webhook_secret', 'shared-secret');

        Http::fake([
            'https://api.github.com/repos/acme/billing/pulls' => Http::response([
                'number' => 51,
                'html_url' => 'https://github.com/acme/billing/pull/51',
                'title' => 'Promote develop to main',
            ], 201),
            'https://api.telegram.org/*' => Http::response(['ok' => true], 200),
        ]);

        $this->postJson('/webhooks/telegram', [
            'message' => [
                'text' => 'use acme/billing',
                'chat' => ['id' => '1001'],
                'from' => ['id' => '5001', 'first_name' => 'Nate'],
            ],
        ], [
            'X-Telegram-Bot-Api-Secret-Token' => 'shared-secret',
        ])->assertOk();

        $response = $this->postJson('/webhooks/telegram', [
            'message' => [
                'text' => 'open pr main from develop Promote develop to main',
                'chat' => ['id' => '1001'],
                'from' => ['id' => '5001', 'first_name' => 'Nate'],
            ],
        ], [
            'X-Telegram-Bot-Api-Secret-Token' => 'shared-secret',
        ]);

        $response->assertOk();

        $this->assertDatabaseHas('command_logs', [
            'channel' => 'telegram',
            'action' => 'create_pull_request',
            'pull_request_number' => 51,
            'status' => 'success',
        ]);
    }

    #[Test]
    public function telegram_webhook_can_check_pull_request_conflicts(): void
    {
        config()->set('services.github.token', 'github-token');
        config()->set('services.github.app_id', '');
        config()->set('services.github.app.private_key', '');
        config()->set('services.github.allowed_repositories', '');
        config()->set('services.telegram.bot_token', 'telegram-token');
        config()->set('services.telegram.webhook_secret', 'shared-secret');

        Http::fake([
            'https://api.github.com/repos/acme/billing/pulls/42' => Http::response([
                'number' => 42,
                'title' => 'Promote develop to main',
                'state' => 'open',
                'mergeable' => false,
                'mergeable_state' => 'dirty',
                'html_url' => 'https://github.com/acme/billing/pull/42',
                'head' => ['ref' => 'develop'],
                'base' => ['ref' => 'main'],
            ], 200),
            'https://api.telegram.org/*' => Http::response(['ok' => true], 200),
        ]);

        $this->postJson('/webhooks/telegram', [
            'message' => [
                'text' => 'use acme/billing',
                'chat' => ['id' => '1001'],
                'from' => ['id' => '5001', 'first_name' => 'Nate'],
            ],
        ], [
            'X-Telegram-Bot-Api-Secret-Token' => 'shared-secret',
        ])->assertOk();

        $response = $this->postJson('/webhooks/telegram', [
            'message' => [
                'text' => 'check conflicts #42',
                'chat' => ['id' => '1001'],
                'from' => ['id' => '5001', 'first_name' => 'Nate'],
            ],
        ], [
            'X-Telegram-Bot-Api-Secret-Token' => 'shared-secret',
        ]);

        $response->assertOk();

        $this->assertDatabaseHas('command_logs', [
            'channel' => 'telegram',
            'action' => 'check_pull_request_conflicts',
            'pull_request_number' => 42,
            'status' => 'success',
        ]);
    }

    #[Test]
    public function telegram_webhook_can_check_pull_request_status_checks(): void
    {
        config()->set('services.github.token', 'github-token');
        config()->set('services.github.app_id', '');
        config()->set('services.github.app.private_key', '');
        config()->set('services.github.allowed_repositories', '');
        config()->set('services.telegram.bot_token', 'telegram-token');
        config()->set('services.telegram.webhook_secret', 'shared-secret');

        Http::fake([
            'https://api.github.com/repos/acme/billing/pulls/42' => Http::response([
                'number' => 42,
                'title' => 'Promote develop to main',
                'mergeable_state' => 'clean',
                'head' => ['ref' => 'develop', 'sha' => 'abc123'],
                'base' => ['ref' => 'main'],
            ], 200),
            'https://api.github.com/repos/acme/billing/commits/abc123/status' => Http::response([
                'state' => 'pending',
                'total_count' => 2,
                'statuses' => [
                    ['context' => 'ci/test', 'state' => 'success'],
                    ['context' => 'ci/lint', 'state' => 'pending'],
                ],
            ], 200),
            'https://api.telegram.org/*' => Http::response(['ok' => true], 200),
        ]);

        $this->postJson('/webhooks/telegram', [
            'message' => [
                'text' => 'use acme/billing',
                'chat' => ['id' => '1001'],
                'from' => ['id' => '5001', 'first_name' => 'Nate'],
            ],
        ], [
            'X-Telegram-Bot-Api-Secret-Token' => 'shared-secret',
        ])->assertOk();

        $response = $this->postJson('/webhooks/telegram', [
            'message' => [
                'text' => 'checks #42',
                'chat' => ['id' => '1001'],
                'from' => ['id' => '5001', 'first_name' => 'Nate'],
            ],
        ], [
            'X-Telegram-Bot-Api-Secret-Token' => 'shared-secret',
        ]);

        $response->assertOk();

        $this->assertDatabaseHas('command_logs', [
            'channel' => 'telegram',
            'action' => 'check_pull_request_checks',
            'pull_request_number' => 42,
            'status' => 'success',
        ]);
    }

    #[Test]
    public function telegram_webhook_can_approve_and_merge_a_clean_pull_request(): void
    {
        config()->set('services.github.token', 'github-token');
        config()->set('services.github.app_id', '');
        config()->set('services.github.app.private_key', '');
        config()->set('services.github.allowed_repositories', '');
        config()->set('services.telegram.bot_token', 'telegram-token');
        config()->set('services.telegram.webhook_secret', 'shared-secret');

        Http::fake([
            'https://api.github.com/repos/acme/billing/pulls/42' => Http::response([
                'number' => 42,
                'title' => 'Promote develop to main',
                'draft' => false,
                'mergeable_state' => 'clean',
                'head' => ['ref' => 'develop', 'sha' => 'abc123'],
                'base' => ['ref' => 'main'],
            ], 200),
            'https://api.github.com/repos/acme/billing/commits/abc123/status' => Http::response([
                'state' => 'success',
                'total_count' => 1,
                'statuses' => [
                    ['context' => 'ci/test', 'state' => 'success'],
                ],
            ], 200),
            'https://api.github.com/repos/acme/billing/pulls/42/reviews' => Http::response([
                'id' => 9001,
                'state' => 'APPROVED',
            ], 200),
            'https://api.github.com/repos/acme/billing/pulls/42/merge' => Http::response([
                'merged' => true,
                'message' => 'Pull Request successfully merged',
            ], 200),
            'https://api.telegram.org/*' => Http::response(['ok' => true], 200),
        ]);

        $this->postJson('/webhooks/telegram', [
            'message' => [
                'text' => 'use acme/billing',
                'chat' => ['id' => '1001'],
                'from' => ['id' => '5001', 'first_name' => 'Nate'],
            ],
        ], [
            'X-Telegram-Bot-Api-Secret-Token' => 'shared-secret',
        ])->assertOk();

        $response = $this->postJson('/webhooks/telegram', [
            'message' => [
                'text' => 'approve and merge #42 squash',
                'chat' => ['id' => '1001'],
                'from' => ['id' => '5001', 'first_name' => 'Nate'],
            ],
        ], [
            'X-Telegram-Bot-Api-Secret-Token' => 'shared-secret',
        ]);

        $response->assertOk();

        $this->assertDatabaseHas('command_logs', [
            'channel' => 'telegram',
            'action' => 'approve_and_merge_pull_request',
            'pull_request_number' => 42,
            'status' => 'success',
        ]);
    }

    #[Test]
    public function telegram_webhook_rejects_approve_and_merge_when_checks_are_pending(): void
    {
        config()->set('services.github.token', 'github-token');
        config()->set('services.github.app_id', '');
        config()->set('services.github.app.private_key', '');
        config()->set('services.github.allowed_repositories', '');
        config()->set('services.telegram.bot_token', 'telegram-token');
        config()->set('services.telegram.webhook_secret', 'shared-secret');

        Http::fake([
            'https://api.github.com/repos/acme/billing/pulls/42' => Http::response([
                'number' => 42,
                'title' => 'Promote develop to main',
                'draft' => false,
                'mergeable_state' => 'clean',
                'head' => ['ref' => 'develop', 'sha' => 'abc123'],
                'base' => ['ref' => 'main'],
            ], 200),
            'https://api.github.com/repos/acme/billing/commits/abc123/status' => Http::response([
                'state' => 'pending',
                'total_count' => 1,
                'statuses' => [
                    ['context' => 'ci/test', 'state' => 'pending'],
                ],
            ], 200),
            'https://api.telegram.org/*' => Http::response(['ok' => true], 200),
        ]);

        $this->postJson('/webhooks/telegram', [
            'message' => [
                'text' => 'use acme/billing',
                'chat' => ['id' => '1001'],
                'from' => ['id' => '5001', 'first_name' => 'Nate'],
            ],
        ], [
            'X-Telegram-Bot-Api-Secret-Token' => 'shared-secret',
        ])->assertOk();

        $response = $this->postJson('/webhooks/telegram', [
            'message' => [
                'text' => 'approve and merge #42',
                'chat' => ['id' => '1001'],
                'from' => ['id' => '5001', 'first_name' => 'Nate'],
            ],
        ], [
            'X-Telegram-Bot-Api-Secret-Token' => 'shared-secret',
        ]);

        $response->assertOk();

        $this->assertDatabaseHas('command_logs', [
            'channel' => 'telegram',
            'action' => 'failed',
            'status' => 'failed',
        ]);
    }

    #[Test]
    public function telegram_webhook_can_request_pull_request_branch_update_to_resolve_conflicts(): void
    {
        config()->set('services.github.token', 'github-token');
        config()->set('services.github.app_id', '');
        config()->set('services.github.app.private_key', '');
        config()->set('services.github.allowed_repositories', '');
        config()->set('services.telegram.bot_token', 'telegram-token');
        config()->set('services.telegram.webhook_secret', 'shared-secret');

        Http::fake([
            'https://api.github.com/repos/acme/billing/pulls/42/update-branch' => Http::response([
                'message' => 'Branch update queued.',
            ], 202),
            'https://api.telegram.org/*' => Http::response(['ok' => true], 200),
        ]);

        $this->postJson('/webhooks/telegram', [
            'message' => [
                'text' => 'use acme/billing',
                'chat' => ['id' => '1001'],
                'from' => ['id' => '5001', 'first_name' => 'Nate'],
            ],
        ], [
            'X-Telegram-Bot-Api-Secret-Token' => 'shared-secret',
        ])->assertOk();

        $response = $this->postJson('/webhooks/telegram', [
            'message' => [
                'text' => 'resolve conflicts #42',
                'chat' => ['id' => '1001'],
                'from' => ['id' => '5001', 'first_name' => 'Nate'],
            ],
        ], [
            'X-Telegram-Bot-Api-Secret-Token' => 'shared-secret',
        ]);

        $response->assertOk();

        Http::assertSent(function ($request): bool {
            return $request->method() === 'PUT'
                && str_contains($request->url(), '/repos/acme/billing/pulls/42/update-branch');
        });

        $this->assertDatabaseHas('command_logs', [
            'channel' => 'telegram',
            'action' => 'resolve_pull_request_conflicts',
            'pull_request_number' => 42,
            'status' => 'success',
        ]);
    }

    #[Test]
    public function telegram_webhook_can_assign_reviewers(): void
    {
        config()->set('services.github.token', 'github-token');
        config()->set('services.github.app_id', '');
        config()->set('services.github.app.private_key', '');
        config()->set('services.github.allowed_repositories', '');
        config()->set('services.telegram.bot_token', 'telegram-token');
        config()->set('services.telegram.webhook_secret', 'shared-secret');

        Http::fake([
            'https://api.github.com/repos/acme/billing/pulls/42/requested_reviewers' => Http::response([
                'requested_reviewers' => [
                    ['login' => 'alice'],
                    ['login' => 'bob'],
                ],
            ], 201),
            'https://api.telegram.org/*' => Http::response(['ok' => true], 200),
        ]);

        $this->postJson('/webhooks/telegram', [
            'message' => [
                'text' => 'use acme/billing',
                'chat' => ['id' => '1001'],
                'from' => ['id' => '5001', 'first_name' => 'Nate'],
            ],
        ], [
            'X-Telegram-Bot-Api-Secret-Token' => 'shared-secret',
        ])->assertOk();

        $this->postJson('/webhooks/telegram', [
            'message' => [
                'text' => 'assign #42 alice,bob',
                'chat' => ['id' => '1001'],
                'from' => ['id' => '5001', 'first_name' => 'Nate'],
            ],
        ], [
            'X-Telegram-Bot-Api-Secret-Token' => 'shared-secret',
        ])->assertOk();

        $this->assertDatabaseHas('command_logs', [
            'channel' => 'telegram',
            'action' => 'assign_reviewers',
            'pull_request_number' => 42,
            'status' => 'success',
        ]);
    }

    #[Test]
    public function telegram_webhook_can_apply_labels(): void
    {
        config()->set('services.github.token', 'github-token');
        config()->set('services.github.app_id', '');
        config()->set('services.github.app.private_key', '');
        config()->set('services.github.allowed_repositories', '');
        config()->set('services.telegram.bot_token', 'telegram-token');
        config()->set('services.telegram.webhook_secret', 'shared-secret');

        Http::fake([
            'https://api.github.com/repos/acme/billing/issues/42/labels' => Http::response([
                ['name' => 'release'],
                ['name' => 'urgent'],
            ], 200),
            'https://api.telegram.org/*' => Http::response(['ok' => true], 200),
        ]);

        $this->postJson('/webhooks/telegram', [
            'message' => [
                'text' => 'use acme/billing',
                'chat' => ['id' => '1001'],
                'from' => ['id' => '5001', 'first_name' => 'Nate'],
            ],
        ], [
            'X-Telegram-Bot-Api-Secret-Token' => 'shared-secret',
        ])->assertOk();

        $this->postJson('/webhooks/telegram', [
            'message' => [
                'text' => 'label #42 release,urgent',
                'chat' => ['id' => '1001'],
                'from' => ['id' => '5001', 'first_name' => 'Nate'],
            ],
        ], [
            'X-Telegram-Bot-Api-Secret-Token' => 'shared-secret',
        ])->assertOk();

        $this->assertDatabaseHas('command_logs', [
            'channel' => 'telegram',
            'action' => 'label_pull_request',
            'pull_request_number' => 42,
            'status' => 'success',
        ]);
    }

    #[Test]
    public function telegram_webhook_requires_deploy_confirmation_for_authorized_chats(): void
    {
        config()->set('services.github.app_id', '');
        config()->set('services.github.app.private_key', '');
        config()->set('services.github.allowed_repositories', '');
        config()->set('services.telegram.bot_token', 'telegram-token');
        config()->set('services.telegram.webhook_secret', 'shared-secret');
        config()->set('billy.deploy.allowed_chats', ['telegram:1001']);

        $this->mock(ProductionDeploymentService::class, function ($mock): void {
            $mock->shouldReceive('run')->once()->andReturn([
                'command' => '/var/www/billy/scripts/deploy-production.sh',
                'exit_code' => 0,
                'output' => '[billy-production-deploy] Billy production deploy completed successfully',
                'error_output' => '',
            ]);
        });

        Http::fake([
            'https://api.telegram.org/*' => Http::response(['ok' => true], 200),
        ]);

        $response = $this->postJson('/webhooks/telegram', [
            'message' => [
                'text' => 'deploy production',
                'chat' => ['id' => '1001'],
                'from' => ['id' => '5001', 'first_name' => 'Nate'],
            ],
        ], [
            'X-Telegram-Bot-Api-Secret-Token' => 'shared-secret',
        ]);

        $response->assertOk();

        $this->assertDatabaseHas('command_logs', [
            'channel' => 'telegram',
            'action' => 'deploy_production',
            'status' => 'success',
        ]);

        $confirmResponse = $this->postJson('/webhooks/telegram', [
            'message' => [
                'text' => 'confirm deploy',
                'chat' => ['id' => '1001'],
                'from' => ['id' => '5001', 'first_name' => 'Nate'],
            ],
        ], [
            'X-Telegram-Bot-Api-Secret-Token' => 'shared-secret',
        ]);

        $confirmResponse->assertOk();

        $this->assertDatabaseHas('command_logs', [
            'channel' => 'telegram',
            'action' => 'confirm_deploy_production',
            'status' => 'success',
        ]);
    }

    #[Test]
    public function telegram_webhook_reports_merge_blockers_when_pull_request_cannot_merge(): void
    {
        config()->set('services.github.token', 'github-token');
        config()->set('services.github.app_id', '');
        config()->set('services.github.app.private_key', '');
        config()->set('services.github.allowed_repositories', '');
        config()->set('services.telegram.bot_token', 'telegram-token');
        config()->set('services.telegram.webhook_secret', 'shared-secret');

        Http::fake([
            'https://api.github.com/repos/acme/billing/pulls/42/merge' => Http::response([
                'message' => 'Pull Request is not mergeable',
            ], 405),
            'https://api.github.com/repos/acme/billing/pulls/42' => Http::response([
                'number' => 42,
                'title' => 'Promote develop to main',
                'mergeable_state' => 'dirty',
                'draft' => false,
                'head' => ['ref' => 'develop', 'sha' => 'abc123'],
                'base' => ['ref' => 'main'],
            ], 200),
            'https://api.github.com/repos/acme/billing/commits/abc123/status' => Http::response([
                'state' => 'failure',
                'total_count' => 1,
                'statuses' => [
                    ['context' => 'ci/test', 'state' => 'failure'],
                ],
            ], 200),
            'https://api.telegram.org/*' => Http::response(['ok' => true], 200),
        ]);

        $this->postJson('/webhooks/telegram', [
            'message' => [
                'text' => 'use acme/billing',
                'chat' => ['id' => '1001'],
                'from' => ['id' => '5001', 'first_name' => 'Nate'],
            ],
        ], [
            'X-Telegram-Bot-Api-Secret-Token' => 'shared-secret',
        ])->assertOk();

        $response = $this->postJson('/webhooks/telegram', [
            'message' => [
                'text' => 'merge #42 squash',
                'chat' => ['id' => '1001'],
                'from' => ['id' => '5001', 'first_name' => 'Nate'],
            ],
        ], [
            'X-Telegram-Bot-Api-Secret-Token' => 'shared-secret',
        ]);

        $response->assertOk();

        Http::assertSent(function ($request): bool {
            if (! str_contains($request->url(), 'api.telegram.org/bottelegram-token/sendMessage')) {
                return false;
            }

            $text = (string) ($request['text'] ?? '');

            return str_contains($text, 'Billy could not merge acme/billing#42')
                && str_contains($text, 'unresolved merge conflicts')
                && str_contains($text, 'status checks are failing');
        });

        $this->assertDatabaseHas('command_logs', [
            'channel' => 'telegram',
            'action' => 'failed',
            'status' => 'failed',
        ]);
    }

    #[Test]
    public function telegram_webhook_notifies_chats_when_deploy_confirmation_fails(): void
    {
        config()->set('services.github.app_id', '');
        config()->set('services.github.app.private_key', '');
        config()->set('services.github.allowed_repositories', '');
        config()->set('services.telegram.bot_token', 'telegram-token');
        config()->set('services.telegram.webhook_secret', 'shared-secret');
        config()->set('billy.deploy.allowed_chats', ['telegram:1001']);

        $this->mock(ProductionDeploymentService::class, function ($mock): void {
            $mock->shouldReceive('run')->once()->andReturn([
                'command' => '/var/www/billy/scripts/deploy-production.sh',
                'exit_code' => 1,
                'output' => '',
                'error_output' => 'deploy script failed',
            ]);
        });

        Http::fake([
            'https://api.telegram.org/*' => Http::response(['ok' => true], 200),
        ]);

        $this->postJson('/webhooks/telegram', [
            'message' => [
                'text' => 'deploy production',
                'chat' => ['id' => '1001'],
                'from' => ['id' => '5001', 'first_name' => 'Nate'],
            ],
        ], [
            'X-Telegram-Bot-Api-Secret-Token' => 'shared-secret',
        ])->assertOk();

        $this->postJson('/webhooks/telegram', [
            'message' => [
                'text' => 'confirm deploy',
                'chat' => ['id' => '1001'],
                'from' => ['id' => '5001', 'first_name' => 'Nate'],
            ],
        ], [
            'X-Telegram-Bot-Api-Secret-Token' => 'shared-secret',
        ])->assertOk();

        Http::assertSent(function ($request): bool {
            return str_contains($request->url(), 'api.telegram.org/bottelegram-token/sendMessage')
                && str_contains((string) ($request['text'] ?? ''), 'Billy deployment failed.');
        });
    }
}
