<?php

namespace App\Services\Bot;

class ParsedCommand
{
    /**
     * @param  array<string, mixed>  $arguments
     */
    public function __construct(
        public readonly string $action,
        public readonly array $arguments = [],
    ) {
    }
}
