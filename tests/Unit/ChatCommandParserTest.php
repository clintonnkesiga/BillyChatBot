<?php

namespace Tests\Unit;

use App\Services\Bot\ChatCommandParser;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ChatCommandParserTest extends TestCase
{
    #[Test]
    public function it_parses_use_repository_commands(): void
    {
        $command = app(ChatCommandParser::class)->parse('use Acme/Billing');

        $this->assertSame('use_repository', $command->action);
        $this->assertSame('acme/billing', $command->arguments['repository']);
    }

    #[Test]
    public function it_parses_review_commands(): void
    {
        $command = app(ChatCommandParser::class)->parse('review acme/billing#42 approve Looks good');

        $this->assertSame('review_pull_request', $command->action);
        $this->assertSame('acme/billing', $command->arguments['repository']);
        $this->assertSame(42, $command->arguments['pull_request_number']);
        $this->assertSame('approve', $command->arguments['event']);
        $this->assertSame('Looks good', $command->arguments['message']);
    }

    #[Test]
    public function it_parses_check_prs_commands(): void
    {
        $command = app(ChatCommandParser::class)->parse('check prs Acme/Billing');

        $this->assertSame('list_pull_requests', $command->action);
        $this->assertSame('acme/billing', $command->arguments['repository']);
    }

    #[Test]
    public function it_parses_check_prs_by_base_branch_commands(): void
    {
        $command = app(ChatCommandParser::class)->parse('check prs main');

        $this->assertSame('list_pull_requests', $command->action);
        $this->assertNull($command->arguments['repository']);
        $this->assertSame('main', $command->arguments['base_branch']);
    }

    #[Test]
    public function it_parses_checks_commands(): void
    {
        $command = app(ChatCommandParser::class)->parse('checks Acme/Billing#42');

        $this->assertSame('check_pull_request_checks', $command->action);
        $this->assertSame('acme/billing', $command->arguments['repository']);
        $this->assertSame(42, $command->arguments['pull_request_number']);
    }

    #[Test]
    public function it_parses_approve_and_merge_commands(): void
    {
        $command = app(ChatCommandParser::class)->parse('approve and merge Acme/Billing#42 rebase');

        $this->assertSame('approve_and_merge_pull_request', $command->action);
        $this->assertSame('acme/billing', $command->arguments['repository']);
        $this->assertSame(42, $command->arguments['pull_request_number']);
        $this->assertSame('rebase', $command->arguments['method']);
    }

    #[Test]
    public function it_parses_assign_reviewer_commands(): void
    {
        $command = app(ChatCommandParser::class)->parse('assign Acme/Billing#42 alice,bob');

        $this->assertSame('assign_reviewers', $command->action);
        $this->assertSame(['alice', 'bob'], $command->arguments['reviewers']);
    }

    #[Test]
    public function it_parses_label_commands(): void
    {
        $command = app(ChatCommandParser::class)->parse('label Acme/Billing#42 release,urgent');

        $this->assertSame('label_pull_request', $command->action);
        $this->assertSame(['release', 'urgent'], $command->arguments['labels']);
    }

    #[Test]
    public function it_parses_confirm_deploy_commands(): void
    {
        $command = app(ChatCommandParser::class)->parse('confirm deploy');

        $this->assertSame('confirm_deploy_production', $command->action);
    }

    #[Test]
    public function it_parses_check_conflicts_commands(): void
    {
        $command = app(ChatCommandParser::class)->parse('check conflicts Acme/Billing#42');

        $this->assertSame('check_pull_request_conflicts', $command->action);
        $this->assertSame('acme/billing', $command->arguments['repository']);
        $this->assertSame(42, $command->arguments['pull_request_number']);
    }

    #[Test]
    public function it_parses_resolve_conflicts_commands(): void
    {
        $command = app(ChatCommandParser::class)->parse('resolve conflicts #42');

        $this->assertSame('resolve_pull_request_conflicts', $command->action);
        $this->assertNull($command->arguments['repository']);
        $this->assertSame(42, $command->arguments['pull_request_number']);
    }

    #[Test]
    public function it_parses_deploy_production_commands(): void
    {
        $command = app(ChatCommandParser::class)->parse('deploy production');

        $this->assertSame('deploy_production', $command->action);
        $this->assertSame([], $command->arguments);
    }

    #[Test]
    public function it_parses_create_pull_request_commands(): void
    {
        $command = app(ChatCommandParser::class)->parse('open pr main from develop Promote develop to main');

        $this->assertSame('create_pull_request', $command->action);
        $this->assertNull($command->arguments['repository']);
        $this->assertSame('main', $command->arguments['base_branch']);
        $this->assertSame('develop', $command->arguments['head_branch']);
        $this->assertSame('Promote develop to main', $command->arguments['title']);
    }

    #[Test]
    public function it_rejects_unknown_commands(): void
    {
        $this->expectException(InvalidArgumentException::class);

        app(ChatCommandParser::class)->parse('ship it');
    }
}
