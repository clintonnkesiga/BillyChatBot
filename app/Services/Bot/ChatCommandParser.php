<?php

namespace App\Services\Bot;

use InvalidArgumentException;

class ChatCommandParser
{
    public function parse(string $text): ParsedCommand
    {
        $normalized = trim(preg_replace('/\s+/', ' ', $text) ?? $text);

        if ($normalized === '') {
            throw new InvalidArgumentException('Send a command like "use owner/repo" or "show #42".');
        }

        if (preg_match('/^(help|menu|start)$/i', $normalized) === 1) {
            return new ParsedCommand('help');
        }

        if (preg_match('/^(?:deploy|run deploy)(?:\s+production)?$/i', $normalized) === 1) {
            return new ParsedCommand('deploy_production');
        }

        if (preg_match('/^confirm deploy$/i', $normalized) === 1) {
            return new ParsedCommand('confirm_deploy_production');
        }

        if (preg_match('/^cancel deploy$/i', $normalized) === 1) {
            return new ParsedCommand('cancel_deploy_production');
        }

        if (preg_match('/^(?:create pr|open pr)\s+(.+)$/i', $normalized, $matches) === 1) {
            return new ParsedCommand('create_pull_request', $this->parseCreatePullRequestArguments($matches[1]));
        }

        if (preg_match('/^(?:use|repo)\s+([A-Za-z0-9_.-]+\/[A-Za-z0-9_.-]+)$/i', $normalized, $matches) === 1) {
            return new ParsedCommand('use_repository', ['repository' => strtolower($matches[1])]);
        }

        if (preg_match('/^(?:prs|list prs|check prs)(?:\s+(.+))?$/i', $normalized, $matches) === 1) {
            return new ParsedCommand('list_pull_requests', $this->parseListPullRequestsArguments($matches[1] ?? ''));
        }

        if (preg_match('/^(?:checks|check checks)\s+((?:[A-Za-z0-9_.-]+\/[A-Za-z0-9_.-]+)?#\d+)$/i', $normalized, $matches) === 1) {
            return new ParsedCommand('check_pull_request_checks', $this->parsePullRequestReference($matches[1]));
        }

        if (preg_match('/^(?:approve and merge|merge after approve)\s+((?:[A-Za-z0-9_.-]+\/[A-Za-z0-9_.-]+)?#\d+)(?:\s+(merge|squash|rebase))?$/i', $normalized, $matches) === 1) {
            return new ParsedCommand('approve_and_merge_pull_request', [
                ...$this->parsePullRequestReference($matches[1]),
                'method' => strtolower($matches[2] ?: 'squash'),
            ]);
        }

        if (preg_match('/^assign\s+((?:[A-Za-z0-9_.-]+\/[A-Za-z0-9_.-]+)?#\d+)\s+(.+)$/is', $text, $matches) === 1) {
            return new ParsedCommand('assign_reviewers', [
                ...$this->parsePullRequestReference($matches[1]),
                'reviewers' => $this->parseCommaSeparatedList($matches[2]),
            ]);
        }

        if (preg_match('/^label\s+((?:[A-Za-z0-9_.-]+\/[A-Za-z0-9_.-]+)?#\d+)\s+(.+)$/is', $text, $matches) === 1) {
            return new ParsedCommand('label_pull_request', [
                ...$this->parsePullRequestReference($matches[1]),
                'labels' => $this->parseCommaSeparatedList($matches[2]),
            ]);
        }

        if (preg_match('/^(?:conflicts|check conflicts)\s+((?:[A-Za-z0-9_.-]+\/[A-Za-z0-9_.-]+)?#\d+)$/i', $normalized, $matches) === 1) {
            return new ParsedCommand('check_pull_request_conflicts', $this->parsePullRequestReference($matches[1]));
        }

        if (preg_match('/^(?:resolve conflicts|fix conflicts)\s+((?:[A-Za-z0-9_.-]+\/[A-Za-z0-9_.-]+)?#\d+)$/i', $normalized, $matches) === 1) {
            return new ParsedCommand('resolve_pull_request_conflicts', $this->parsePullRequestReference($matches[1]));
        }

        if (preg_match('/^(?:pr|show|open)\s+((?:[A-Za-z0-9_.-]+\/[A-Za-z0-9_.-]+)?#\d+)$/i', $normalized, $matches) === 1) {
            return new ParsedCommand('show_pull_request', $this->parsePullRequestReference($matches[1]));
        }

        if (preg_match('/^merge\s+((?:[A-Za-z0-9_.-]+\/[A-Za-z0-9_.-]+)?#\d+)(?:\s+(merge|squash|rebase))?$/i', $normalized, $matches) === 1) {
            return new ParsedCommand('merge_pull_request', [
                ...$this->parsePullRequestReference($matches[1]),
                'method' => strtolower($matches[2] ?: 'squash'),
            ]);
        }

        if (preg_match('/^comment\s+((?:[A-Za-z0-9_.-]+\/[A-Za-z0-9_.-]+)?#\d+)\s+(.+)$/is', $text, $matches) === 1) {
            return new ParsedCommand('comment_pull_request', [
                ...$this->parsePullRequestReference($matches[1]),
                'message' => trim($matches[2]),
            ]);
        }

        if (preg_match('/^review\s+((?:[A-Za-z0-9_.-]+\/[A-Za-z0-9_.-]+)?#\d+)\s+(approve|comment|request-changes)(?:\s+(.+))?$/is', $text, $matches) === 1) {
            return new ParsedCommand('review_pull_request', [
                ...$this->parsePullRequestReference($matches[1]),
                'event' => strtolower($matches[2]),
                'message' => trim($matches[3] ?? ''),
            ]);
        }

        throw new InvalidArgumentException('Unknown command. Send "help" to see the supported PR actions.');
    }

    /**
     * @return array{repository:?string,pull_request_number:int}
     */
    private function parsePullRequestReference(string $reference): array
    {
        if (preg_match('/^(?:(?<repository>[A-Za-z0-9_.-]+\/[A-Za-z0-9_.-]+))?#(?<number>\d+)$/', $reference, $matches) !== 1) {
            throw new InvalidArgumentException('Use pull request references like "#42" or "owner/repo#42".');
        }

        return [
            'repository' => isset($matches['repository']) && $matches['repository'] !== '' ? strtolower($matches['repository']) : null,
            'pull_request_number' => (int) $matches['number'],
        ];
    }

    /**
     * @return array{repository:?string,base_branch:?string}
     */
    private function parseListPullRequestsArguments(string $arguments): array
    {
        $arguments = trim($arguments);

        if ($arguments === '') {
            return [
                'repository' => null,
                'base_branch' => null,
            ];
        }

        $parts = preg_split('/\s+/', $arguments) ?: [];

        if (count($parts) > 2) {
            throw new InvalidArgumentException('Use "check prs", "check prs main", or "check prs owner/repo main".');
        }

        $repository = null;
        $baseBranch = null;

        foreach ($parts as $part) {
            if (str_contains($part, '/') && preg_match('/^[A-Za-z0-9_.-]+\/[A-Za-z0-9_.-]+$/', $part) === 1) {
                $repository = strtolower($part);
                continue;
            }

            $baseBranch = $part;
        }

        return [
            'repository' => $repository,
            'base_branch' => $baseBranch,
        ];
    }

    /**
     * @return array{repository:?string,base_branch:string,head_branch:string,title:string,body:string}
     */
    private function parseCreatePullRequestArguments(string $arguments): array
    {
        $arguments = trim($arguments);
        $parts = preg_split('/\s+/', $arguments, 2) ?: [];

        if ($parts === [] || $parts[0] === '') {
            throw new InvalidArgumentException('Use "open pr main from develop Release develop to main".');
        }

        $repository = null;
        $remainder = $arguments;

        if (preg_match('/^(?<repository>[A-Za-z0-9_.-]+\/[A-Za-z0-9_.-]+)\s+(?<rest>.+)$/', $arguments, $matches) === 1) {
            $repository = strtolower($matches['repository']);
            $remainder = $matches['rest'];
        }

        if (preg_match('/^(?<base>\S+)\s+from\s+(?<head>\S+)(?:\s+(?<title>.+))?$/i', $remainder, $matches) !== 1) {
            throw new InvalidArgumentException('Use "open pr main from develop Release develop to main".');
        }

        $baseBranch = $matches['base'];
        $headBranch = $matches['head'];
        $title = trim($matches['title'] ?? '');

        if ($title === '') {
            $title = sprintf('Promote %s into %s', $headBranch, $baseBranch);
        }

        return [
            'repository' => $repository,
            'base_branch' => $baseBranch,
            'head_branch' => $headBranch,
            'title' => $title,
            'body' => '',
        ];
    }

    /**
     * @return array<int, string>
     */
    private function parseCommaSeparatedList(string $value): array
    {
        $items = array_values(array_filter(array_map(
            static fn (string $item): string => trim($item),
            explode(',', $value)
        ), static fn (string $item): bool => $item !== ''));

        if ($items === []) {
            throw new InvalidArgumentException('Provide at least one value after the command.');
        }

        return $items;
    }
}
