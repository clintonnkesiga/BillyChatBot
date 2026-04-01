<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class GitHubAppCheckCommandTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function it_validates_github_app_configuration_for_allowed_repositories(): void
    {
        config()->set('services.github.app_id', '123456');
        config()->set('services.github.app.private_key', "-----BEGIN RSA PRIVATE KEY-----\nmock\n-----END RSA PRIVATE KEY-----");
        config()->set('services.github.allowed_repositories', 'acme/billing,acme/platform');

        $this->partialMock(\App\Services\GitHub\GitHubPullRequestService::class, function ($mock): void {
            $mock->shouldReceive('authMode')->andReturn([
                'mode' => 'github_app',
                'app_id' => '123456',
            ]);
            $mock->shouldReceive('getAuthenticatedApp')->andReturn([
                'slug' => 'billy',
                'name' => 'Billy',
                'id' => 999,
            ]);
            $mock->shouldReceive('getRepositoryInstallation')->with('acme/billing')->andReturn([
                'id' => 111,
                'account' => ['login' => 'acme'],
            ]);
            $mock->shouldReceive('getRepository')->with('acme/billing')->andReturn([
                'full_name' => 'acme/billing',
                'private' => true,
                'default_branch' => 'main',
            ]);
            $mock->shouldReceive('getRepositoryInstallation')->with('acme/platform')->andReturn([
                'id' => 222,
                'account' => ['login' => 'acme'],
            ]);
            $mock->shouldReceive('getRepository')->with('acme/platform')->andReturn([
                'full_name' => 'acme/platform',
                'private' => true,
                'default_branch' => 'main',
            ]);
        });

        $this->artisan('billy:github-app:check')
            ->expectsOutputToContain('GitHub auth mode: github_app')
            ->expectsOutputToContain('Repository OK: acme/billing')
            ->expectsOutputToContain('Repository OK: acme/platform')
            ->assertExitCode(0);
    }
}
