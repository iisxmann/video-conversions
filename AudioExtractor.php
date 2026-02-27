<?php

declare(strict_types=1);

class AudioExtractor
{
    private FFmpeg $ffmpeg;
    private Logger $logger;

    public function __construct(FFmpeg $ffmpeg, Logger $logger)
    {
        $this->ffmpeg = $ffmpeg;
        $this->logger = $logger;
    }

    /**
     * Extracts audio from the video and converts to all defined audio formats.
     *
     * @return int Number of successfully converted formats
     */
    public function extractAll(string $inputPath): int
    {
        $baseName = pathinfo($inputPath, PATHINFO_FILENAME);
        $outputDir = Config::OUTPUT_AUDIO_DIR . DIRECTORY_SEPARATOR . $baseName;

        if (!is_dir($outputDir)) {
            mkdir($outputDir, 0755, true);
        }

        $duration = $this->ffmpeg->getDuration($inputPath);
        $successCount = 0;
        $totalFormats = count(Config::AUDIO_FORMATS);

        $this->logger->info("Audio extraction starting: {$baseName} ({$totalFormats} formats)");

        foreach (Config::AUDIO_FORMATS as $format => $codecConfig) {
            $outputPath = $outputDir . DIRECTORY_SEPARATOR . $baseName . '.' . $format;

            $this->logger->info("  [{$format}] Extracting and converting... (acodec: {$codecConfig['acodec']})");

            $arguments = $this->buildArguments($inputPath, $outputPath, $codecConfig);
            $result = $this->ffmpeg->run($arguments, $duration);

            if ($result) {
                $fileSize = $this->formatFileSize(filesize($outputPath) ?: 0);
                $this->logger->success("  [{$format}] Completed ({$fileSize})");
                $successCount++;
            } else {
                $this->logger->error("  [{$format}] Extraction failed!");
            }
        }

        $this->logger->info("Audio extraction finished: {$successCount}/{$totalFormats} successful");

        return $successCount;
    }

    private function buildArguments(string $inputPath, string $outputPath, array $codecConfig): array
    {
        $args = [
            '-i', escapeshellarg($inputPath),
            '-vn',
            '-c:a', $codecConfig['acodec'],
        ];

        foreach ($codecConfig['extra'] as $extraArg) {
            $args[] = $extraArg;
        }

        $args[] = escapeshellarg($outputPath);

        return $args;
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
