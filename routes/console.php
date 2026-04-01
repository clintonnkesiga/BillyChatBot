<?php

use App\Services\GitHub\GitHubPullRequestService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Symfony\Component\Console\Command\Command;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('billy:github-app:check {--repo=* : Specific repositories to validate}', function (GitHubPullRequestService $gitHub): int {
    $this->components->info('Billy GitHub App validation');

    $mode = $gitHub->authMode();
    $this->line('GitHub auth mode: '.$mode['mode']);

    if ($mode['mode'] !== 'github_app') {
        $this->components->error('GitHub App credentials are not active. Set GITHUB_APP_ID and GITHUB_APP_PRIVATE_KEY.');

        return Command::FAILURE;
    }

    $app = $gitHub->getAuthenticatedApp();
    $this->line(sprintf(
        'Authenticated app: %s (%s)',
        (string) ($app['name'] ?? $app['slug'] ?? 'unknown'),
        (string) ($app['slug'] ?? 'unknown')
    ));

    $repositories = $this->option('repo');

    if (! is_array($repositories) || $repositories === []) {
        $repositories = array_values(array_filter(array_map(
            'trim',
            explode(',', (string) config('services.github.allowed_repositories', ''))
        )));
    }

    if ($repositories === []) {
        $this->components->warn('No repositories supplied. Use --repo=owner/name or set GITHUB_ALLOWED_REPOSITORIES.');

        return Command::SUCCESS;
    }

    $failures = 0;

    foreach ($repositories as $repository) {
        try {
            $installation = $gitHub->getRepositoryInstallation($repository);
            $repo = $gitHub->getRepository($repository);

            $this->line(sprintf(
                'Repository OK: %s | installation=%s | private=%s | default_branch=%s',
                $repository,
                (string) ($installation['id'] ?? 'unknown'),
                ((bool) ($repo['private'] ?? false)) ? 'yes' : 'no',
                (string) ($repo['default_branch'] ?? 'unknown'),
            ));
        } catch (\Throwable $exception) {
            $failures++;
            $this->components->error("Repository failed: {$repository}");
            $this->line('  '.$exception->getMessage());
        }
    }

    if ($failures > 0) {
        $this->components->error("Billy found {$failures} repository validation failure(s).");

        return Command::FAILURE;
    }

    $this->components->info('Billy GitHub App validation passed.');

    return Command::SUCCESS;
})->purpose('Validate Billy GitHub App credentials and repository installations');
