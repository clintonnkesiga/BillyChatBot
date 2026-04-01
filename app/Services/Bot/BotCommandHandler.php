<?php

namespace App\Services\Bot;

use App\Models\ChatSession;
use App\Models\CommandLog;
use App\Models\RepositoryConnection;
use App\Services\GitHub\GitHubPullRequestService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use RuntimeException;

class BotCommandHandler
{
    public function __construct(
        private readonly ChatCommandParser $parser,
        private readonly GitHubPullRequestService $gitHub,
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
            'use_repository' => $this->useRepository($session, (string) $command->arguments['repository']),
            'list_pull_requests' => $this->listPullRequests(
                $session,
                $command->arguments['repository'],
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
     * @return array{0:string,1:RepositoryConnection,2:null,3:array<string, mixed>}
     */
    private function listPullRequests(ChatSession $session, ?string $repository): array
    {
        $repositoryModel = $this->resolveRepository($session, $repository);
        $pullRequests = $this->gitHub->listOpenPullRequests($repositoryModel->full_name);

        if ($pullRequests === []) {
            return [
                "No open pull requests in {$repositoryModel->full_name}.",
                $repositoryModel,
                null,
                ['pull_requests' => []],
            ];
        }

        $lines = [
            "Open pull requests in {$repositoryModel->full_name}:",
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
            ['pull_requests' => $pullRequests],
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

    private function helpText(ChatSession $session): string
    {
        $default = $session->defaultRepository?->full_name ?? 'not set';
        $commands = config('billy.command_reference', []);

        return implode("\n", array_filter([
            'PR bot commands:',
            "Default repo: {$default}",
            ...$commands,
        ]));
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
