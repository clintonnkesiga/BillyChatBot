<?php

namespace App\Services\Bot;

use App\Models\ChatSession;
use App\Models\CommandLog;
use App\Models\RepositoryConnection;
use Illuminate\Contracts\Cache\Repository as CacheRepository;
use App\Services\Deployment\ProductionDeploymentService;
use App\Services\GitHub\GitHubPullRequestService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use RuntimeException;

class BotCommandHandler
{
    public function __construct(
        private readonly ChatCommandParser $parser,
        private readonly GitHubPullRequestService $gitHub,
        private readonly ProductionDeploymentService $deployment,
        private readonly BillyNotificationService $notifications,
        private readonly CacheRepository $cache,
    ) {
    }

    public function handle(IncomingChatMessage $message): string
    {
        $session = ChatSession::query()->firstOrCreate(
            [
                'channel' => $message->channel,
                'external_chat_id' => $message->chatId,
            ],
            [
                'external_user_id' => $message->userId,
                'display_name' => $message->displayName,
            ],
        );

        $session->forceFill([
            'external_user_id' => $message->userId,
            'display_name' => $message->displayName,
            'last_command_at' => now(),
        ])->save();

        try {
            $command = $this->parser->parse($message->text);
            [$reply, $repository, $pullRequestNumber, $payload] = $this->dispatch($session, $command);

            $this->log($session, $repository, $command->action, $message->text, 'success', $pullRequestNumber, $payload);

            return $reply;
        } catch (\Throwable $exception) {
            $this->log($session, null, 'failed', $message->text, 'failed', null, [
                'error' => $exception->getMessage(),
            ]);

            return $exception->getMessage();
        }
    }

    /**
     * @return array{0:string,1:?RepositoryConnection,2:?int,3:array<string, mixed>}
     */
    private function dispatch(ChatSession $session, ParsedCommand $command): array
    {
        return match ($command->action) {
            'help' => [$this->helpText($session), null, null, []],
            'deploy_production' => $this->deployProduction($session),
            'confirm_deploy_production' => $this->confirmDeployProduction($session),
            'cancel_deploy_production' => $this->cancelDeployProduction($session),
            'use_repository' => $this->useRepository($session, (string) $command->arguments['repository']),
            'create_pull_request' => $this->createPullRequest(
                $session,
                $command->arguments['repository'],
                (string) $command->arguments['base_branch'],
                (string) $command->arguments['head_branch'],
                (string) $command->arguments['title'],
                (string) $command->arguments['body'],
            ),
            'list_pull_requests' => $this->listPullRequests(
                $session,
                $command->arguments['repository'],
                $command->arguments['base_branch'] ?? null,
            ),
            'check_pull_request_checks' => $this->checkPullRequestChecks(
                $session,
                $command->arguments['repository'],
                (int) $command->arguments['pull_request_number'],
            ),
            'approve_and_merge_pull_request' => $this->approveAndMergePullRequest(
                $session,
                $command->arguments['repository'],
                (int) $command->arguments['pull_request_number'],
                (string) $command->arguments['method'],
            ),
            'assign_reviewers' => $this->assignReviewers(
                $session,
                $command->arguments['repository'],
                (int) $command->arguments['pull_request_number'],
                $command->arguments['reviewers'],
            ),
            'label_pull_request' => $this->labelPullRequest(
                $session,
                $command->arguments['repository'],
                (int) $command->arguments['pull_request_number'],
                $command->arguments['labels'],
            ),
            'check_pull_request_conflicts' => $this->checkPullRequestConflicts(
                $session,
                $command->arguments['repository'],
                (int) $command->arguments['pull_request_number'],
            ),
            'resolve_pull_request_conflicts' => $this->resolvePullRequestConflicts(
                $session,
                $command->arguments['repository'],
                (int) $command->arguments['pull_request_number'],
            ),
            'show_pull_request' => $this->showPullRequest(
                $session,
                $command->arguments['repository'],
                (int) $command->arguments['pull_request_number'],
            ),
            'comment_pull_request' => $this->commentOnPullRequest(
                $session,
                $command->arguments['repository'],
                (int) $command->arguments['pull_request_number'],
                (string) $command->arguments['message'],
            ),
            'review_pull_request' => $this->reviewPullRequest(
                $session,
                $command->arguments['repository'],
                (int) $command->arguments['pull_request_number'],
                (string) $command->arguments['event'],
                (string) $command->arguments['message'],
            ),
            'merge_pull_request' => $this->mergePullRequest(
                $session,
                $command->arguments['repository'],
                (int) $command->arguments['pull_request_number'],
                (string) $command->arguments['method'],
            ),
            default => throw new RuntimeException("Unsupported action [{$command->action}]."),
        };
    }

    /**
     * @return array{0:string,1:RepositoryConnection,2:null,3:array<string, mixed>}
     */
    private function useRepository(ChatSession $session, string $repository): array
    {
        $this->ensureRepositoryAllowed($repository);
        [$owner, $name] = explode('/', $repository, 2);

        $model = RepositoryConnection::query()->firstOrCreate(
            ['full_name' => $repository],
            [
                'provider' => 'github',
                'owner' => $owner,
                'name' => $name,
                'is_active' => true,
            ],
        );

        $session->defaultRepository()->associate($model);
        $session->save();

        return [
            "Default repository set to {$repository}. You can now use references like #42.",
            $model,
            null,
            ['repository' => $repository],
        ];
    }

    /**
     * @return array{0:string,1:null,2:null,3:array<string, mixed>}
     */
    private function deployProduction(ChatSession $session): array
    {
        $this->ensureDeploymentAuthorized($session);

        $cacheKey = $this->deployConfirmationCacheKey($session);
        $this->cache->put($cacheKey, now()->addMinutes(5)->toIso8601String(), now()->addMinutes(5));

        return [
            'Deploy confirmation required. Send "confirm deploy" within 5 minutes to continue, or "cancel deploy" to abort.',
            null,
            null,
            ['confirmation_required' => true],
        ];
    }

    /**
     * @return array{0:string,1:null,2:null,3:array<string, mixed>}
     */
    private function confirmDeployProduction(ChatSession $session): array
    {
        $this->ensureDeploymentAuthorized($session);
        $cacheKey = $this->deployConfirmationCacheKey($session);

        if (! $this->cache->has($cacheKey)) {
            throw new RuntimeException('No pending deploy confirmation found. Send "deploy production" first.');
        }

        $this->cache->forget($cacheKey);

        $result = $this->deployment->run();
        $output = $result['output'] !== '' ? $result['output'] : $result['error_output'];
        $summary = Str::limit($output, 1200);

        if ($result['exit_code'] !== 0) {
            $this->notifications->notifyAll("Billy deployment failed.\n".$summary);
            throw new RuntimeException("Production deploy failed.\n".$summary);
        }

        return [
            "Production deploy finished successfully.\n".$summary,
            null,
            null,
            $result,
        ];
    }

    /**
     * @return array{0:string,1:null,2:null,3:array<string, mixed>}
     */
    private function cancelDeployProduction(ChatSession $session): array
    {
        $this->cache->forget($this->deployConfirmationCacheKey($session));

        return [
            'Pending deploy confirmation cleared.',
            null,
            null,
            ['cancelled' => true],
        ];
    }

    /**
     * @return array{0:string,1:RepositoryConnection,2:null,3:array<string, mixed>}
     */
    private function listPullRequests(ChatSession $session, ?string $repository, ?string $baseBranch = null): array
    {
        $repositoryModel = $this->resolveRepository($session, $repository);
        $pullRequests = $this->gitHub->listOpenPullRequests($repositoryModel->full_name, 5, $baseBranch);

        if ($pullRequests === []) {
            return [
                $baseBranch !== null
                    ? "No open pull requests targeting {$baseBranch} in {$repositoryModel->full_name}."
                    : "No open pull requests in {$repositoryModel->full_name}.",
                $repositoryModel,
                null,
                ['pull_requests' => [], 'base_branch' => $baseBranch],
            ];
        }

        $lines = [
            $baseBranch !== null
                ? "Open pull requests targeting {$baseBranch} in {$repositoryModel->full_name}:"
                : "Open pull requests in {$repositoryModel->full_name}:",
        ];

        foreach (array_slice($pullRequests, 0, 5) as $pullRequest) {
            $lines[] = sprintf(
                '#%d %s | %s | %s',
                (int) ($pullRequest['number'] ?? 0),
                (string) ($pullRequest['title'] ?? 'Untitled PR'),
                (string) data_get($pullRequest, 'user.login', 'unknown'),
                (string) ($pullRequest['html_url'] ?? ''),
            );
        }

        return [
            implode("\n", $lines),
            $repositoryModel,
            null,
            ['pull_requests' => $pullRequests, 'base_branch' => $baseBranch],
        ];
    }

    /**
     * @return array{0:string,1:RepositoryConnection,2:int,3:array<string, mixed>}
     */
    private function createPullRequest(ChatSession $session, ?string $repository, string $baseBranch, string $headBranch, string $title, string $body): array
    {
        $repositoryModel = $this->resolveRepository($session, $repository);
        $pullRequest = $this->gitHub->createPullRequest(
            $repositoryModel->full_name,
            $title,
            $headBranch,
            $baseBranch,
            $body,
        );

        return [
            sprintf(
                'Opened PR %s#%d from %s into %s: %s',
                $repositoryModel->full_name,
                (int) ($pullRequest['number'] ?? 0),
                $headBranch,
                $baseBranch,
                (string) ($pullRequest['html_url'] ?? ''),
            ),
            $repositoryModel,
            (int) ($pullRequest['number'] ?? 0),
            $pullRequest,
        ];
    }

    /**
     * @return array{0:string,1:RepositoryConnection,2:int,3:array<string, mixed>}
     */
    private function checkPullRequestChecks(ChatSession $session, ?string $repository, int $pullRequestNumber): array
    {
        $repositoryModel = $this->resolveRepository($session, $repository);
        $summary = $this->gitHub->getPullRequestChecks($repositoryModel->full_name, $pullRequestNumber);
        $pullRequest = $summary['pull_request'];
        $checks = $summary['checks'];
        $statusLines = collect((array) ($checks['statuses'] ?? []))
            ->take(5)
            ->map(fn (array $status): string => sprintf(
                '%s: %s',
                (string) ($status['context'] ?? 'check'),
                strtoupper((string) ($status['state'] ?? 'unknown')),
            ))
            ->all();

        $replyLines = [
            sprintf(
                'Checks for %s#%d: %s',
                $repositoryModel->full_name,
                $pullRequestNumber,
                (string) ($pullRequest['title'] ?? 'Untitled PR'),
            ),
            'Overall state: '.Str::upper((string) ($checks['state'] ?? 'unknown')),
            'Mergeable state: '.Str::upper((string) ($pullRequest['mergeable_state'] ?? 'unknown')),
            'Branch: '.($pullRequest['head']['ref'] ?? '?').' -> '.($pullRequest['base']['ref'] ?? '?'),
        ];

        if ($statusLines !== []) {
            array_push($replyLines, 'Statuses: '.implode(' | ', $statusLines));
        }

        return [
            implode("\n", $replyLines),
            $repositoryModel,
            $pullRequestNumber,
            $summary,
        ];
    }

    /**
     * @return array{0:string,1:RepositoryConnection,2:int,3:array<string, mixed>}
     */
    private function approveAndMergePullRequest(ChatSession $session, ?string $repository, int $pullRequestNumber, string $method): array
    {
        $repositoryModel = $this->resolveRepository($session, $repository);
        $diagnostics = $this->gitHub->getPullRequestChecks($repositoryModel->full_name, $pullRequestNumber);
        $pullRequest = $diagnostics['pull_request'];
        $checks = $diagnostics['checks'];
        $mergeableState = (string) ($pullRequest['mergeable_state'] ?? 'unknown');
        $checkState = (string) ($checks['state'] ?? 'unknown');

        if (($pullRequest['draft'] ?? false) === true) {
            throw new RuntimeException("Billy cannot approve and merge {$repositoryModel->full_name}#{$pullRequestNumber} while it is still a draft.");
        }

        if (in_array($mergeableState, ['dirty', 'behind', 'blocked', 'unstable', 'unknown'], true)) {
            throw new RuntimeException(
                "Billy cannot approve and merge {$repositoryModel->full_name}#{$pullRequestNumber} yet. ".
                "Mergeable state is ".Str::upper($mergeableState).". Run \"checks #{$pullRequestNumber}\" or \"check conflicts #{$pullRequestNumber}\" first."
            );
        }

        if (in_array($checkState, ['pending', 'failure', 'error'], true)) {
            throw new RuntimeException(
                "Billy cannot approve and merge {$repositoryModel->full_name}#{$pullRequestNumber} because checks are ".Str::upper($checkState).'.'
            );
        }

        $reviewPayload = $this->gitHub->submitReview(
            $repositoryModel->full_name,
            $pullRequestNumber,
            'approve',
            'Approved by Billy before merge.',
        );
        $mergePayload = $this->gitHub->merge($repositoryModel->full_name, $pullRequestNumber, $method);

        return [
            "Approved and merged {$repositoryModel->full_name}#{$pullRequestNumber} using {$method}.",
            $repositoryModel,
            $pullRequestNumber,
            [
                'review' => $reviewPayload,
                'merge' => $mergePayload,
            ],
        ];
    }

    /**
     * @param  array<int, string>  $reviewers
     * @return array{0:string,1:RepositoryConnection,2:int,3:array<string, mixed>}
     */
    private function assignReviewers(ChatSession $session, ?string $repository, int $pullRequestNumber, array $reviewers): array
    {
        $repositoryModel = $this->resolveRepository($session, $repository);
        $payload = $this->gitHub->requestReviewers($repositoryModel->full_name, $pullRequestNumber, $reviewers);

        return [
            sprintf(
                'Requested reviewers for %s#%d: %s',
                $repositoryModel->full_name,
                $pullRequestNumber,
                implode(', ', $reviewers),
            ),
            $repositoryModel,
            $pullRequestNumber,
            $payload,
        ];
    }

    /**
     * @param  array<int, string>  $labels
     * @return array{0:string,1:RepositoryConnection,2:int,3:array<string, mixed>}
     */
    private function labelPullRequest(ChatSession $session, ?string $repository, int $pullRequestNumber, array $labels): array
    {
        $repositoryModel = $this->resolveRepository($session, $repository);
        $payload = $this->gitHub->addLabels($repositoryModel->full_name, $pullRequestNumber, $labels);

        return [
            sprintf(
                'Applied labels to %s#%d: %s',
                $repositoryModel->full_name,
                $pullRequestNumber,
                implode(', ', $labels),
            ),
            $repositoryModel,
            $pullRequestNumber,
            ['labels' => $payload],
        ];
    }

    /**
     * @return array{0:string,1:RepositoryConnection,2:int,3:array<string, mixed>}
     */
    private function checkPullRequestConflicts(ChatSession $session, ?string $repository, int $pullRequestNumber): array
    {
        $repositoryModel = $this->resolveRepository($session, $repository);
        $status = $this->gitHub->getPullRequestConflictStatus($repositoryModel->full_name, $pullRequestNumber);
        $pullRequest = $status['pull_request'];
        $mergeable = $status['mergeable'];
        $mergeableSummary = match (true) {
            $mergeable === true => 'yes',
            $mergeable === false => 'no',
            default => 'pending',
        };
        $conflictSummary = $status['has_conflicts'] ? 'yes' : 'no';

        return [
            implode("\n", [
                sprintf(
                    'Conflict status for %s#%d: %s',
                    $repositoryModel->full_name,
                    $pullRequestNumber,
                    (string) ($pullRequest['title'] ?? 'Untitled PR'),
                ),
                'Conflicts: '.$conflictSummary,
                'Mergeable: '.$mergeableSummary,
                'Mergeable state: '.Str::upper((string) $status['mergeable_state']),
                'Branch: '.($pullRequest['head']['ref'] ?? '?').' -> '.($pullRequest['base']['ref'] ?? '?'),
                'URL: '.($pullRequest['html_url'] ?? ''),
            ]),
            $repositoryModel,
            $pullRequestNumber,
            $status,
        ];
    }

    /**
     * @return array{0:string,1:RepositoryConnection,2:int,3:array<string, mixed>}
     */
    private function resolvePullRequestConflicts(ChatSession $session, ?string $repository, int $pullRequestNumber): array
    {
        $repositoryModel = $this->resolveRepository($session, $repository);
        $payload = $this->gitHub->updatePullRequestBranch($repositoryModel->full_name, $pullRequestNumber);
        $message = trim((string) ($payload['message'] ?? 'Branch update requested.'));

        return [
            "Billy requested a branch update for {$repositoryModel->full_name}#{$pullRequestNumber}.\n{$message}",
            $repositoryModel,
            $pullRequestNumber,
            $payload,
        ];
    }

    /**
     * @return array{0:string,1:RepositoryConnection,2:int,3:array<string, mixed>}
     */
    private function showPullRequest(ChatSession $session, ?string $repository, int $pullRequestNumber): array
    {
        $repositoryModel = $this->resolveRepository($session, $repository);
        $summary = $this->gitHub->getPullRequestSummary($repositoryModel->full_name, $pullRequestNumber);
        $pullRequest = $summary['pull_request'];
        $files = array_slice($summary['files'], 0, 5);
        $checks = $summary['checks'];

        $fileSummary = $files === []
            ? 'Files: none reported'
            : 'Files: '.collect($files)
                ->map(fn (array $file): string => sprintf(
                    '%s (%s)',
                    (string) ($file['filename'] ?? 'unknown'),
                    (string) ($file['status'] ?? 'changed'),
                ))
                ->implode(', ');

        $checkSummary = 'Checks: '.Str::upper((string) ($checks['state'] ?? 'unknown'));

        if (! empty($checks['statuses']) && is_array($checks['statuses'])) {
            $checkSummary .= ' ['.collect(array_slice($checks['statuses'], 0, 3))
                ->map(fn (array $status): string => sprintf(
                    '%s:%s',
                    (string) ($status['context'] ?? 'check'),
                    (string) ($status['state'] ?? 'unknown'),
                ))
                ->implode(', ').']';
        }

        $reply = implode("\n", [
            sprintf(
                '%s #%d: %s',
                $repositoryModel->full_name,
                $pullRequestNumber,
                (string) ($pullRequest['title'] ?? 'Untitled PR'),
            ),
            'State: '.Str::upper((string) ($pullRequest['state'] ?? 'unknown')).' | Mergeable: '.($pullRequest['mergeable'] === true ? 'yes' : 'pending/no'),
            'Author: '.($pullRequest['user']['login'] ?? 'unknown'),
            'Branch: '.($pullRequest['head']['ref'] ?? '?').' -> '.($pullRequest['base']['ref'] ?? '?'),
            'URL: '.($pullRequest['html_url'] ?? ''),
            $checkSummary,
            $fileSummary,
            'Summary: '.Str::limit(trim((string) ($pullRequest['body'] ?? 'No PR description.')), 400),
        ]);

        return [$reply, $repositoryModel, $pullRequestNumber, $summary];
    }

    /**
     * @return array{0:string,1:RepositoryConnection,2:int,3:array<string, mixed>}
     */
    private function commentOnPullRequest(ChatSession $session, ?string $repository, int $pullRequestNumber, string $message): array
    {
        $repositoryModel = $this->resolveRepository($session, $repository);
        $payload = $this->gitHub->addComment($repositoryModel->full_name, $pullRequestNumber, $message);

        return [
            "Comment posted on {$repositoryModel->full_name}#{$pullRequestNumber}.",
            $repositoryModel,
            $pullRequestNumber,
            $payload,
        ];
    }

    /**
     * @return array{0:string,1:RepositoryConnection,2:int,3:array<string, mixed>}
     */
    private function reviewPullRequest(ChatSession $session, ?string $repository, int $pullRequestNumber, string $event, string $message): array
    {
        $repositoryModel = $this->resolveRepository($session, $repository);
        $payload = $this->gitHub->submitReview($repositoryModel->full_name, $pullRequestNumber, $event, $message);

        return [
            'Review submitted as '.str_replace('-', ' ', $event)." on {$repositoryModel->full_name}#{$pullRequestNumber}.",
            $repositoryModel,
            $pullRequestNumber,
            $payload,
        ];
    }

    /**
     * @return array{0:string,1:RepositoryConnection,2:int,3:array<string, mixed>}
     */
    private function mergePullRequest(ChatSession $session, ?string $repository, int $pullRequestNumber, string $method): array
    {
        $repositoryModel = $this->resolveRepository($session, $repository);
        $payload = $this->gitHub->merge($repositoryModel->full_name, $pullRequestNumber, $method);

        return [
            "Merged {$repositoryModel->full_name}#{$pullRequestNumber} using {$method}.",
            $repositoryModel,
            $pullRequestNumber,
            $payload,
        ];
    }

    private function resolveRepository(ChatSession $session, ?string $repository): RepositoryConnection
    {
        if ($repository !== null) {
            $this->ensureRepositoryAllowed($repository);

            return RepositoryConnection::query()->firstOrCreate(
                ['full_name' => $repository],
                [
                    'provider' => 'github',
                    'owner' => explode('/', $repository, 2)[0],
                    'name' => explode('/', $repository, 2)[1],
                    'is_active' => true,
                ],
            );
        }

        $defaultRepository = $session->defaultRepository;

        if (! $defaultRepository) {
            throw new RuntimeException('No default repository set. Send "use owner/repo" first or include owner/repo in the PR reference.');
        }

        return $defaultRepository;
    }

    private function ensureRepositoryAllowed(string $repository): void
    {
        $allowList = array_filter(array_map('trim', explode(',', (string) config('services.github.allowed_repositories', ''))));

        if ($allowList !== [] && ! in_array($repository, $allowList, true)) {
            throw new RuntimeException("Repository [{$repository}] is not in the allowed list.");
        }
    }

    private function ensureDeploymentAuthorized(ChatSession $session): void
    {
        $allowedChats = config('billy.deploy.allowed_chats', []);

        if (! is_array($allowedChats) || $allowedChats === []) {
            throw new RuntimeException('Production deploy is not enabled for any chat.');
        }

        $chatKey = $session->channel.':'.$session->external_chat_id;

        if (! in_array($chatKey, $allowedChats, true)) {
            throw new RuntimeException('This chat is not authorized to run production deploys.');
        }
    }

    private function helpText(ChatSession $session): string
    {
        $default = $session->defaultRepository?->full_name ?? 'not set';
        $commands = config('billy.command_reference', []);
        $formattedCommands = collect(is_array($commands) ? $commands : [])
            ->map(function (mixed $entry): string {
                if (is_array($entry)) {
                    $command = trim((string) ($entry['command'] ?? ''));
                    $description = trim((string) ($entry['description'] ?? ''));

                    if ($command === '') {
                        return '';
                    }

                    return $description !== ''
                        ? $command.' - '.$description
                        : $command;
                }

                return trim((string) $entry);
            })
            ->filter()
            ->values()
            ->all();

        return implode("\n", array_filter([
            'PR bot commands:',
            "Default repo: {$default}",
            ...$formattedCommands,
        ]));
    }

    private function deployConfirmationCacheKey(ChatSession $session): string
    {
        return 'billy.deploy.confirmation.'.$session->channel.'.'.$session->external_chat_id;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function log(ChatSession $session, ?RepositoryConnection $repository, string $action, string $requestText, string $status, ?int $pullRequestNumber, array $payload): void
    {
        CommandLog::query()->create([
            'chat_session_id' => $session->id,
            'repository_connection_id' => $repository?->id,
            'channel' => $session->channel,
            'action' => $action,
            'pull_request_number' => $pullRequestNumber,
            'status' => $status,
            'request_text' => $requestText,
            'response_payload' => $payload,
            'executed_at' => Carbon::now(),
        ]);
    }
}
