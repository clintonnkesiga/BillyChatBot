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
    public function it_rejects_unknown_commands(): void
    {
        $this->expectException(InvalidArgumentException::class);

        app(ChatCommandParser::class)->parse('ship it');
    }
}
