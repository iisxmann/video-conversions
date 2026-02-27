<?php

declare(strict_types=1);

class FFmpeg
{
    private Logger $logger;

    public function __construct(Logger $logger)
    {
        $this->logger = $logger;
    }

    /**
     * Checks if FFmpeg and FFprobe are installed on the system.
     * Terminates the application if not found.
     */
    public function checkInstallation(): void
    {
        $ffmpegVersion = $this->executeQuiet(Config::FFMPEG_PATH . ' -version');
        if ($ffmpegVersion === null) {
            $this->logger->error('FFmpeg not found! Please install FFmpeg: https://ffmpeg.org/download.html');
            exit(1);
        }

        $ffprobeVersion = $this->executeQuiet(Config::FFPROBE_PATH . ' -version');
        if ($ffprobeVersion === null) {
            $this->logger->error('FFprobe not found! Please install FFprobe.');
            exit(1);
        }

        preg_match('/ffmpeg version (\S+)/', $ffmpegVersion, $matches);
        $version = $matches[1] ?? 'unknown';
        $this->logger->success("FFmpeg found (version: {$version})");
    }

    /**
     * Returns the duration of a video file in seconds.
     */
    public function getDuration(string $inputPath): float
    {
        $cmd = sprintf(
            '%s -v quiet -show_entries format=duration -of csv=p=0 %s',
            Config::FFPROBE_PATH,
            escapeshellarg($inputPath)
        );

        $output = $this->executeQuiet($cmd);

        return $output !== null ? (float) trim($output) : 0.0;
    }

    /**
     * Runs an FFmpeg command and displays progress information.
     *
     * @return bool True if successful
     */
    public function run(array $arguments, float $totalDuration = 0.0): bool
    {
        $cmd = Config::FFMPEG_PATH . ' -y -hide_banner ' . implode(' ', $arguments);

        $descriptors = [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ];

        $process = proc_open($cmd, $descriptors, $pipes);

        if (!is_resource($process)) {
            $this->logger->error("Failed to execute command: {$cmd}");
            return false;
        }

        fclose($pipes[0]);
        fclose($pipes[1]);

        stream_set_blocking($pipes[2], false);

        $stderrOutput = '';
        $lastProgress = -1;

        while (true) {
            $status = proc_get_status($process);

            $chunk = stream_get_contents($pipes[2]);
            if ($chunk !== false && $chunk !== '') {
                $stderrOutput .= $chunk;

                if ($totalDuration > 0 && preg_match_all('/time=(\d{2}):(\d{2}):(\d{2})\.(\d{2})/', $chunk, $matches, PREG_SET_ORDER)) {
                    $lastMatch = end($matches);
                    $currentTime = (int) $lastMatch[1] * 3600
                        + (int) $lastMatch[2] * 60
                        + (int) $lastMatch[3]
                        + (int) $lastMatch[4] / 100;

                    $progress = min(100, (int) (($currentTime / $totalDuration) * 100));

                    if ($progress !== $lastProgress && $progress % 10 === 0) {
                        $this->logger->info("  Progress: {$progress}%");
                        $lastProgress = $progress;
                    }
                }
            }

            if (!$status['running']) {
                break;
            }

            usleep(100_000);
        }

        $remainingOutput = stream_get_contents($pipes[2]);
        if ($remainingOutput !== false) {
            $stderrOutput .= $remainingOutput;
        }

        fclose($pipes[2]);
        $exitCode = proc_close($process);

        if ($exitCode !== 0) {
            $errorLines = array_slice(explode("\n", trim($stderrOutput)), -3);
            $this->logger->error('FFmpeg error: ' . implode(' | ', $errorLines));
            return false;
        }

        return true;
    }

    /**
     * Executes a command silently and returns the output.
     */
    private function executeQuiet(string $command): ?string
    {
        $output = [];
        $exitCode = 0;

        exec($command . ' 2>&1', $output, $exitCode);

        if ($exitCode !== 0) {
            return null;
        }

        return implode("\n", $output);
    }
}
