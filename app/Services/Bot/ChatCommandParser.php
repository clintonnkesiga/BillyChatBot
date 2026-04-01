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

        if (preg_match('/^(?:use|repo)\s+([A-Za-z0-9_.-]+\/[A-Za-z0-9_.-]+)$/i', $normalized, $matches) === 1) {
            return new ParsedCommand('use_repository', ['repository' => strtolower($matches[1])]);
        }

        if (preg_match('/^(?:prs|list prs|check prs)(?:\s+([A-Za-z0-9_.-]+\/[A-Za-z0-9_.-]+))?$/i', $normalized, $matches) === 1) {
            return new ParsedCommand('list_pull_requests', [
                'repository' => isset($matches[1]) && $matches[1] !== '' ? strtolower($matches[1]) : null,
            ]);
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
}
