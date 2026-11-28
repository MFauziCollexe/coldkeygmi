<?php

namespace App\Services;

use Symfony\Component\Process\Exception\ProcessTimedOutException;
use Symfony\Component\Process\Process;

class ItAssetReachabilityChecker
{
    public function check(string $ipAddress): array
    {
        $command = PHP_OS_FAMILY === 'Windows'
            ? ['ping', '-n', '1', '-w', '1000', $ipAddress]
            : ['ping', '-c', '1', '-W', '1', $ipAddress];

        $process = new Process($command);
        $process->setTimeout(2.5);

        try {
            $process->run();
        } catch (ProcessTimedOutException) {
            return ['online' => false, 'latency_ms' => null];
        }

        $online = $process->getExitCode() === 0;

        return [
            'online' => $online,
            'latency_ms' => $online ? $this->latencyMilliseconds($process->getOutput()) : null,
        ];
    }

    private function latencyMilliseconds(string $output): ?int
    {
        if (!preg_match('/time[=<]\s*(\d+(?:\.\d+)?)\s*ms/i', $output, $matches)) {
            return null;
        }

        return (int) ceil((float) $matches[1]);
    }
}
