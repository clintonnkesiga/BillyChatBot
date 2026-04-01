<?php

namespace App\Services\GitHub;

use Illuminate\Contracts\Cache\Repository as CacheRepository;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class GitHubPullRequestService
{
    public function __construct(
        private readonly CacheRepository $cache,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function getPullRequest(string $repository, int $pullRequestNumber): array
    {
        return $this->repositoryClient($repository)
            ->get("/repos/{$repository}/pulls/{$pullRequestNumber}")
            ->throw()
            ->json();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listOpenPullRequests(string $repository, int $limit = 5, ?string $baseBranch = null): array
    {
        $pullRequests = $this->repositoryClient($repository)
            ->get("/repos/{$repository}/pulls", [
                'state' => 'open',
                'sort' => 'updated',
                'direction' => 'desc',
                'per_page' => min(max($limit, 1), 20),
                'base' => $baseBranch,
            ])
            ->throw()
            ->json();

        return is_array($pullRequests) ? $pullRequests : [];
    }

    /**
     * @return array{mode:string,app_id:?string}
     */
    public function authMode(): array
    {
        return [
            'mode' => $this->usesGitHubApp() ? 'github_app' : 'token',
            'app_id' => $this->usesGitHubApp() ? (string) config('services.github.app_id') : null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function getAuthenticatedApp(): array
    {
        if (! $this->usesGitHubApp()) {
            throw new RuntimeException('GitHub App credentials are not configured.');
        }

        return $this->appClient()
            ->get('/app')
            ->throw()
            ->json();
    }

    /**
     * @return array<string, mixed>
     */
    public function getRepositoryInstallation(string $repository): array
    {
        if (! $this->usesGitHubApp()) {
            throw new RuntimeException('GitHub App credentials are not configured.');
        }

        return $this->appClient()
            ->get("/repos/{$repository}/installation")
            ->throw()
            ->json();
    }

    /**
     * @return array<string, mixed>
     */
    public function getRepository(string $repository): array
    {
        return $this->repositoryClient($repository)
            ->get("/repos/{$repository}")
            ->throw()
            ->json();
    }

    /**
     * @return array{pull_request: array<string, mixed>, files: array<int, array<string, mixed>>, checks: array<string, mixed>}
     */
    public function getPullRequestSummary(string $repository, int $pullRequestNumber): array
    {
        $pullRequest = $this->getPullRequest($repository, $pullRequestNumber);
        $files = $this->repositoryClient($repository)
            ->get("/repos/{$repository}/pulls/{$pullRequestNumber}/files")
            ->throw()
            ->json();

        $headSha = (string) data_get($pullRequest, 'head.sha', '');
        $checks = $headSha !== '' ? $this->getCommitChecks($repository, $headSha) : [
            'state' => 'unknown',
            'statuses' => [],
            'total_count' => 0,
        ];

        return [
            'pull_request' => $pullRequest,
            'files' => is_array($files) ? $files : [],
            'checks' => $checks,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function getPullRequestConflictStatus(string $repository, int $pullRequestNumber): array
    {
        $pullRequest = $this->getPullRequest($repository, $pullRequestNumber);
        $mergeableState = (string) ($pullRequest['mergeable_state'] ?? 'unknown');
        $mergeable = Arr::get($pullRequest, 'mergeable');

        return [
            'pull_request' => $pullRequest,
            'has_conflicts' => $mergeableState === 'dirty',
            'mergeable' => $mergeable,
            'mergeable_state' => $mergeableState,
        ];
    }

    /**
     * @return array{pull_request: array<string, mixed>, checks: array<string, mixed>}
     */
    public function getPullRequestChecks(string $repository, int $pullRequestNumber): array
    {
        $pullRequest = $this->getPullRequest($repository, $pullRequestNumber);
        $headSha = (string) data_get($pullRequest, 'head.sha', '');
        $checks = $headSha !== '' ? $this->getCommitChecks($repository, $headSha) : [
            'state' => 'unknown',
            'statuses' => [],
            'total_count' => 0,
        ];

        return [
            'pull_request' => $pullRequest,
            'checks' => $checks,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function submitReview(string $repository, int $pullRequestNumber, string $event, string $body = ''): array
    {
        return $this->repositoryClient($repository)
            ->post("/repos/{$repository}/pulls/{$pullRequestNumber}/reviews", [
                'event' => match ($event) {
                    'approve' => 'APPROVE',
                    'request-changes' => 'REQUEST_CHANGES',
                    default => 'COMMENT',
                },
                'body' => $body,
            ])
            ->throw()
            ->json();
    }

    /**
     * @return array<string, mixed>
     */
    public function addComment(string $repository, int $pullRequestNumber, string $body): array
    {
        return $this->repositoryClient($repository)
            ->post("/repos/{$repository}/issues/{$pullRequestNumber}/comments", [
                'body' => $body,
            ])
            ->throw()
            ->json();
    }

    /**
     * @return array<string, mixed>
     */
    public function merge(string $repository, int $pullRequestNumber, string $method): array
    {
        try {
            return $this->repositoryClient($repository)
                ->put("/repos/{$repository}/pulls/{$pullRequestNumber}/merge", [
                    'merge_method' => $method,
                ])
                ->throw()
                ->json();
        } catch (RequestException $exception) {
            $status = $exception->response?->status();

            if (in_array($status, [405, 409, 422], true)) {
                throw new RuntimeException($this->mergeFailureMessage($repository, $pullRequestNumber));
            }

            throw $exception;
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function createPullRequest(string $repository, string $title, string $headBranch, string $baseBranch, string $body = ''): array
    {
        return $this->repositoryClient($repository)
            ->post("/repos/{$repository}/pulls", array_filter([
                'title' => $title,
                'head' => $headBranch,
                'base' => $baseBranch,
                'body' => $body !== '' ? $body : null,
            ], static fn (mixed $value): bool => $value !== null))
            ->throw()
            ->json();
    }

    /**
     * @return array<string, mixed>
     */
    public function updatePullRequestBranch(string $repository, int $pullRequestNumber): array
    {
        try {
            $response = $this->repositoryClient($repository)
                ->put("/repos/{$repository}/pulls/{$pullRequestNumber}/update-branch", [])
                ->throw();
        } catch (RequestException $exception) {
            $status = $exception->response?->status();
            $message = (string) data_get($exception->response?->json(), 'message', $exception->getMessage());

            if ($status === 422) {
                throw new RuntimeException("Billy could not auto-resolve {$repository}#{$pullRequestNumber}. GitHub reported: {$message}");
            }

            throw $exception;
        }

        $payload = $response->json();

        return is_array($payload)
            ? $payload
            : ['message' => (string) $response->body()];
    }

    /**
     * @param  array<int, string>  $reviewers
     * @return array<string, mixed>
     */
    public function requestReviewers(string $repository, int $pullRequestNumber, array $reviewers): array
    {
        return $this->repositoryClient($repository)
            ->post("/repos/{$repository}/pulls/{$pullRequestNumber}/requested_reviewers", [
                'reviewers' => array_values($reviewers),
            ])
            ->throw()
            ->json();
    }

    /**
     * @param  array<int, string>  $labels
     * @return array<int, array<string, mixed>>
     */
    public function addLabels(string $repository, int $pullRequestNumber, array $labels): array
    {
        $payload = $this->repositoryClient($repository)
            ->post("/repos/{$repository}/issues/{$pullRequestNumber}/labels", [
                'labels' => array_values($labels),
            ])
            ->throw()
            ->json();

        return is_array($payload) ? $payload : [];
    }

    private function repositoryClient(string $repository): PendingRequest
    {
        $token = (string) config('services.github.token');

        if ($this->usesGitHubApp()) {
            return Http::withToken($this->installationTokenForRepository($repository))
                ->baseUrl('https://api.github.com')
                ->acceptJson()
                ->withHeaders([
                    'X-GitHub-Api-Version' => '2022-11-28',
                ]);
        }

        if ($token === '') {
            throw new RuntimeException('GitHub credentials are not configured. Set GITHUB_TOKEN or configure GITHUB_APP_ID and GITHUB_APP_PRIVATE_KEY.');
        }

        return $this->baseClient()->withToken($token);
    }

    /**
     * @return array<string, mixed>
     */
    private function getCommitChecks(string $repository, string $sha): array
    {
        try {
            $response = $this->repositoryClient($repository)
                ->get("/repos/{$repository}/commits/{$sha}/status")
                ->throw()
                ->json();

            return is_array($response) ? $response : [
                'state' => 'unknown',
                'statuses' => [],
                'total_count' => 0,
            ];
        } catch (RequestException) {
            return [
                'state' => 'unknown',
                'statuses' => [],
                'total_count' => 0,
            ];
        }
    }

    private function mergeFailureMessage(string $repository, int $pullRequestNumber): string
    {
        try {
            $diagnostics = $this->getPullRequestChecks($repository, $pullRequestNumber);
            $pullRequest = $diagnostics['pull_request'];
            $checks = $diagnostics['checks'];
            $mergeableState = (string) ($pullRequest['mergeable_state'] ?? 'unknown');
            $checkState = (string) ($checks['state'] ?? 'unknown');
            $reasons = [];

            if (($pullRequest['draft'] ?? false) === true) {
                $reasons[] = 'the pull request is still a draft';
            }

            if ($mergeableState === 'dirty') {
                $reasons[] = 'there are unresolved merge conflicts';
            }

            if ($mergeableState === 'behind') {
                $reasons[] = 'the branch is behind the base branch';
            }

            if (in_array($mergeableState, ['blocked', 'unstable'], true)) {
                $reasons[] = 'required checks or reviews are still blocking the merge';
            }

            if ($checkState === 'failure') {
                $reasons[] = 'one or more status checks are failing';
            }

            if ($checkState === 'pending') {
                $reasons[] = 'status checks are still pending';
            }

            if ($reasons === []) {
                $reasons[] = 'GitHub has not marked the pull request as mergeable yet';
            }

            $statusDetails = collect((array) ($checks['statuses'] ?? []))
                ->take(4)
                ->map(fn (array $status): string => sprintf(
                    '%s:%s',
                    (string) ($status['context'] ?? 'check'),
                    (string) ($status['state'] ?? 'unknown'),
                ))
                ->implode(', ');

            $message = sprintf(
                'Billy could not merge %s#%d because %s.',
                $repository,
                $pullRequestNumber,
                implode('; ', array_unique($reasons)),
            );

            $message .= sprintf(
                "\nMergeable state: %s | Checks: %s",
                $mergeableState !== '' ? strtoupper($mergeableState) : 'UNKNOWN',
                $checkState !== '' ? strtoupper($checkState) : 'UNKNOWN',
            );

            if ($statusDetails !== '') {
                $message .= "\nStatus details: ".$statusDetails;
            }

            return $message;
        } catch (\Throwable) {
            return "Billy could not merge {$repository}#{$pullRequestNumber} because GitHub reported it is not mergeable right now.";
        }
    }

    private function installationTokenForRepository(string $repository): string
    {
        $cacheKey = 'github.installation-token.'.$repository;

        /** @var array{token:string,expires_at:string}|null $cached */
        $cached = $this->cache->get($cacheKey);

        if (is_array($cached) && isset($cached['token'], $cached['expires_at'])) {
            $expiresAt = Carbon::parse($cached['expires_at']);

            if ($expiresAt->isFuture()) {
                return $cached['token'];
            }
        }

        $installationId = $this->installationIdForRepository($repository);
        $payload = $this->appClient()
            ->post("/app/installations/{$installationId}/access_tokens")
            ->throw()
            ->json();

        if (! is_array($payload) || ! isset($payload['token'], $payload['expires_at'])) {
            throw new RuntimeException("GitHub App token response was invalid for repository [{$repository}].");
        }

        $expiresAt = Carbon::parse((string) $payload['expires_at'])->subMinute();

        $this->cache->put($cacheKey, [
            'token' => $payload['token'],
            'expires_at' => $expiresAt->toIso8601String(),
        ], $expiresAt);

        return (string) $payload['token'];
    }

    private function installationIdForRepository(string $repository): int
    {
        $cacheKey = 'github.installation-id.'.$repository;

        /** @var int|null $cached */
        $cached = $this->cache->get($cacheKey);

        if (is_int($cached)) {
            return $cached;
        }

        $payload = $this->getRepositoryInstallation($repository);

        $installationId = (int) data_get($payload, 'id');

        if ($installationId <= 0) {
            throw new RuntimeException("Billy's GitHub App is not installed on repository [{$repository}].");
        }

        $this->cache->forever($cacheKey, $installationId);

        return $installationId;
    }

    private function appClient(): PendingRequest
    {
        return $this->baseClient()->withToken($this->appJwt(), 'Bearer');
    }

    private function baseClient(): PendingRequest
    {
        return Http::baseUrl('https://api.github.com')
            ->acceptJson()
            ->withHeaders([
                'X-GitHub-Api-Version' => '2022-11-28',
            ]);
    }

    private function usesGitHubApp(): bool
    {
        return (string) config('services.github.app_id') !== ''
            && (string) config('services.github.app.private_key') !== '';
    }

    private function appJwt(): string
    {
        $appId = (string) config('services.github.app_id');
        $privateKey = $this->normalizePrivateKey((string) config('services.github.app.private_key'));

        if ($appId === '' || trim($privateKey) === '') {
            throw new RuntimeException('GitHub App credentials are not configured.');
        }

        $now = time();
        $header = $this->base64UrlEncode(json_encode([
            'alg' => 'RS256',
            'typ' => 'JWT',
        ], JSON_THROW_ON_ERROR));
        $payload = $this->base64UrlEncode(json_encode([
            'iat' => $now - 60,
            'exp' => $now + 540,
            'iss' => $appId,
        ], JSON_THROW_ON_ERROR));

        $signatureInput = $header.'.'.$payload;
        $signature = '';
        $opensslKey = openssl_pkey_get_private($privateKey);

        if ($opensslKey === false) {
            throw new RuntimeException('GitHub App private key is invalid. Store the PEM exactly as downloaded or as a single-line string with \\n separators.');
        }

        try {
            if (! openssl_sign($signatureInput, $signature, $opensslKey, OPENSSL_ALGO_SHA256)) {
                throw new RuntimeException('Unable to sign GitHub App JWT with the configured private key.');
            }
        } finally {
            if ($opensslKey instanceof \OpenSSLAsymmetricKey) {
                openssl_free_key($opensslKey);
            }
        }

        return $signatureInput.'.'.$this->base64UrlEncode($signature);
    }

    private function normalizePrivateKey(string $privateKey): string
    {
        $privateKey = trim(str_replace('\n', "\n", $privateKey));

        if ($privateKey === '') {
            return '';
        }

        $lines = array_map(
            static fn (string $line): string => trim($line),
            preg_split("/\r\n|\n|\r/", $privateKey) ?: []
        );
        $lines = array_values(array_filter($lines, static fn (string $line): bool => $line !== ''));

        return implode("\n", $lines);
    }

    private function base64UrlEncode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }
}
