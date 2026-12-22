<?php

/*
 * Fresns (https://fresns.org)
 * Copyright (C) 2021-Present Jevan Tang
 * Released under the Apache-2.0 License.
 */

namespace Fresns\MarketManager\Support;

use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Process\Process as SymfonyProcess;

class Process
{
    public static function run(string $cmd, mixed $output = null, ?string $cwd = null, array $env = []): SymfonyProcess
    {
        $cwd = $cwd ?? base_path();

        $process = SymfonyProcess::fromShellCommandline($cmd, $cwd);

        $process->setTimeout(900);

        try {
            if ($output !== false) {
                $output = app(OutputInterface::class);
            }
        } catch (\Throwable $e) {
            $output = $output ?? null;
        }

        if ($process->isTty()) {
            $process->setTty(true);
        }

        $envs = [
            'PATH' => static::getPath(),
        ] + $env;

        if ($output) {
            $output->write("\n");
            $process->run(
                function ($type, $line) use ($output) {
                    $output->write($line);
                },
                $envs,
            );
        } else {
            $process->run(null, $envs);
        }

        return $process;
    }

    /**
     * Build the PATH used to find php, composer and git.
     *
     * php-fpm clears the environment by default, the shell then falls back to its built-in PATH,
     * which only contains the system directories. The directories are not checked here because
     * open_basedir may hide them from PHP, a missing directory in PATH is harmless.
     */
    public static function getPath(): string
    {
        $path = getenv('PATH');
        if (! $path && function_exists('shell_exec')) {
            $path = trim((string) shell_exec('echo "$PATH"'));
        }

        $split = fn ($dirs) => array_filter(array_map(fn ($dir) => rtrim(trim($dir), '/'), explode(PATH_SEPARATOR, (string) $dirs)));

        $currentDirs = $split($path);

        // the running PHP, only when it is not in PATH, so that the existing order is kept
        $phpDirs = array_diff(array_filter([PHP_BINARY ? dirname(PHP_BINARY) : null, PHP_BINDIR]), $currentDirs);

        $commonDirs = [
            '/usr/local/bin',
            '/usr/bin',
            '/bin',
            '/opt/homebrew/bin', // Homebrew (Apple silicon)
            '/opt/cpanel/composer/bin', // cPanel
        ];

        return implode(PATH_SEPARATOR, array_unique(array_merge($split(config('app.cli_path')), $phpDirs, $currentDirs, $commonDirs)));
    }
}
