<?php

declare(strict_types=1);

class VideoConverter
{
    private FFmpeg $ffmpeg;
    private Logger $logger;

    public function __construct(FFmpeg $ffmpeg, Logger $logger)
    {
        $this->ffmpeg = $ffmpeg;
        $this->logger = $logger;
    }

    /**
     * Converts the source video to all defined formats.
     *
     * @return int Number of successfully converted formats
     */
    public function convertAll(string $inputPath): int
    {
        $baseName = pathinfo($inputPath, PATHINFO_FILENAME);
        $outputDir = Config::OUTPUT_VIDEO_DIR . DIRECTORY_SEPARATOR . $baseName;

        if (!is_dir($outputDir)) {
            mkdir($outputDir, 0755, true);
        }

        $duration = $this->ffmpeg->getDuration($inputPath);
        $successCount = 0;
        $totalFormats = count(Config::VIDEO_FORMATS);

        $this->logger->info("Video conversion starting: {$baseName} ({$totalFormats} formats)");

        foreach (Config::VIDEO_FORMATS as $format => $codecConfig) {
            $outputPath = $outputDir . DIRECTORY_SEPARATOR . $baseName . '.' . $format;

            if ($this->isSameFormat($inputPath, $format)) {
                $this->logger->info("  [{$format}] Same format as source, copying...");
                if (copy($inputPath, $outputPath)) {
                    $successCount++;
                    $this->logger->success("  [{$format}] Copied");
                } else {
                    $this->logger->error("  [{$format}] Copy failed");
                }
                continue;
            }

            $this->logger->info("  [{$format}] Converting... (vcodec: {$codecConfig['vcodec']}, acodec: {$codecConfig['acodec']})");

            $arguments = $this->buildArguments($inputPath, $outputPath, $codecConfig);
            $result = $this->ffmpeg->run($arguments, $duration);

            if ($result) {
                $fileSize = $this->formatFileSize(filesize($outputPath) ?: 0);
                $this->logger->success("  [{$format}] Completed ({$fileSize})");
                $successCount++;
            } else {
                $this->logger->error("  [{$format}] Conversion failed!");
            }
        }

        $this->logger->info("Video conversion finished: {$successCount}/{$totalFormats} successful");

        return $successCount;
    }

    private function buildArguments(string $inputPath, string $outputPath, array $codecConfig): array
    {
        $args = [
            '-i', escapeshellarg($inputPath),
            '-c:v', $codecConfig['vcodec'],
            '-c:a', $codecConfig['acodec'],
        ];

        foreach ($codecConfig['extra'] as $extraArg) {
            $args[] = $extraArg;
        }

        $args[] = escapeshellarg($outputPath);

        return $args;
    }

    private function isSameFormat(string $inputPath, string $targetFormat): bool
    {
        $inputExtension = strtolower(pathinfo($inputPath, PATHINFO_EXTENSION));
        return $inputExtension === $targetFormat;
    }

    private function formatFileSize(int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB'];
        $unitIndex = 0;
        $size = (float) $bytes;

        while ($size >= 1024 && $unitIndex < count($units) - 1) {
            $size /= 1024;
            $unitIndex++;
        }

        return round($size, 2) . ' ' . $units[$unitIndex];
    }
}
