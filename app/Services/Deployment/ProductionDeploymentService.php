<?php

namespace App\Services\Deployment;

use RuntimeException;
use Symfony\Component\Process\Process;

class ProductionDeploymentService
{
    /**
     * @return array{command:string,exit_code:int,output:string,error_output:string}
     */
    public function run(): array
    {
        $script = (string) config('billy.deploy.script');

        if ($script === '') {
            throw new RuntimeException('Production deploy script is not configured.');
        }

        if (! is_file($script)) {
            throw new RuntimeException("Deploy script not found at [{$script}].");
        }

        if (! is_executable($script)) {
            throw new RuntimeException("Deploy script is not executable at [{$script}].");
        }

        $process = new Process([$script], dirname($script), null, null, (int) config('billy.deploy.timeout', 600));
        $process->run();

        return [
            'command' => $script,
            'exit_code' => $process->getExitCode() ?? 1,
            'output' => trim($process->getOutput()),
            'error_output' => trim($process->getErrorOutput()),
        ];
    }
}
