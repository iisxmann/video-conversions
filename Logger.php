<?php

declare(strict_types=1);

class Logger
{
    private const COLORS = [
        'reset'   => "\033[0m",
        'red'     => "\033[31m",
        'green'   => "\033[32m",
        'yellow'  => "\033[33m",
        'blue'    => "\033[34m",
        'magenta' => "\033[35m",
        'cyan'    => "\033[36m",
        'white'   => "\033[37m",
        'bold'    => "\033[1m",
    ];

    private const LEVEL_STYLES = [
        'INFO'    => 'cyan',
        'SUCCESS' => 'green',
        'WARNING' => 'yellow',
        'ERROR'   => 'red',
    ];

    public function info(string $message): void
    {
        $this->log('INFO', $message);
    }

    public function success(string $message): void
    {
        $this->log('SUCCESS', $message);
    }

    public function warning(string $message): void
    {
        $this->log('WARNING', $message);
    }

    public function error(string $message): void
    {
        $this->log('ERROR', $message);
    }

    public function separator(): void
    {
        echo self::COLORS['cyan'] . str_repeat('─', 60) . self::COLORS['reset'] . PHP_EOL;
    }

    public function banner(string $text): void
    {
        $this->separator();
        echo self::COLORS['bold'] . self::COLORS['cyan'] . '  ' . $text . self::COLORS['reset'] . PHP_EOL;
        $this->separator();
    }

    private function log(string $level, string $message): void
    {
        $timestamp = date('Y-m-d H:i:s');
        $color = self::COLORS[self::LEVEL_STYLES[$level]] ?? self::COLORS['white'];
        $reset = self::COLORS['reset'];
        $bold = self::COLORS['bold'];

        echo "{$reset}[{$timestamp}] {$bold}{$color}[{$level}]{$reset} {$message}" . PHP_EOL;
    }
}
