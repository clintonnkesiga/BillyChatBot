<?php

namespace App\Http\Controllers;

use App\Services\Bot\BillyNotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class GitHubWebhookController extends Controller
{
    public function __construct(
        private readonly BillyNotificationService $notifications,
    ) {
    }

    public function __invoke(Request $request): JsonResponse
    {
        $this->verifySignature($request);

        $event = (string) $request->header('X-GitHub-Event', '');
        $payload = $request->all();

        match ($event) {
            'pull_request' => $this->handlePullRequestEvent($payload),
            'status' => $this->handleStatusEvent($payload),
            default => null,
        };

        return response()->json(['ok' => true]);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function handlePullRequestEvent(array $payload): void
    {
        $action = (string) ($payload['action'] ?? '');
        $repository = (string) data_get($payload, 'repository.full_name', 'unknown/repo');
        $number = (int) data_get($payload, 'pull_request.number', 0);
        $title = (string) data_get($payload, 'pull_request.title', 'Untitled PR');
        $url = (string) data_get($payload, 'pull_request.html_url', '');
        $base = (string) data_get($payload, 'pull_request.base.ref', '');

        if ($action === 'opened' && $base === 'main') {
            $this->notifications->notifyAll(
                sprintf(
                    'GitHub notification: %s#%d opened against main: %s%s',
                    $repository,
                    $number,
                    $title,
                    $url !== '' ? "\n".$url : '',
                )
            );
        }

        if ($action === 'closed' && data_get($payload, 'pull_request.merged') === true) {
            $this->notifications->notifyAll(
                sprintf(
                    'GitHub notification: %s#%d merged successfully: %s%s',
                    $repository,
                    $number,
                    $title,
                    $url !== '' ? "\n".$url : '',
                )
            );
        }
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function handleStatusEvent(array $payload): void
    {
        $state = (string) ($payload['state'] ?? '');

        if ($state !== 'failure') {
            return;
        }

        $repository = (string) data_get($payload, 'repository.full_name', 'unknown/repo');
        $context = (string) ($payload['context'] ?? 'check');
        $description = (string) ($payload['description'] ?? 'A status check failed.');
        $targetUrl = (string) ($payload['target_url'] ?? '');
        $sha = substr((string) ($payload['sha'] ?? ''), 0, 7);

        $message = sprintf(
            'GitHub notification: failing check on %s%s%s',
            $repository,
            $sha !== '' ? ' @ '.$sha : '',
            $context !== '' ? ' ['.$context.']' : '',
        );

        $message .= "\n".$description;

        if ($targetUrl !== '') {
            $message .= "\n".$targetUrl;
        }

        $this->notifications->notifyAll($message);
    }

    private function verifySignature(Request $request): void
    {
        $secret = (string) config('services.github.webhook_secret');

        if ($secret === '') {
            return;
        }

        $signature = (string) $request->header('X-Hub-Signature-256', '');
        $expected = 'sha256='.hash_hmac('sha256', $request->getContent(), $secret);

        if (! hash_equals($expected, $signature)) {
            abort(Response::HTTP_FORBIDDEN);
        }
    }
}
