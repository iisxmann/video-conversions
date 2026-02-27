<?php

declare(strict_types=1);

class DirectoryWatcher
{
    private VideoConverter $videoConverter;
    private AudioExtractor $audioExtractor;
    private Logger $logger;

    /** List of processed files (to prevent reprocessing) */
    private array $processedFiles = [];

    public function __construct(
        VideoConverter $videoConverter,
        AudioExtractor $audioExtractor,
        Logger $logger
    ) {
        $this->videoConverter = $videoConverter;
        $this->audioExtractor = $audioExtractor;
        $this->logger = $logger;
    }

    /**
     * Starts watching the directory.
     * Runs until stopped with Ctrl+C.
     */
    public function watch(): void
    {
        $this->logger->info('Watching directory: ' . realpath(Config::INPUT_DIR));
        $this->logger->info('Press Ctrl+C to exit.');
        $this->logger->separator();

        while (true) {
            $newFiles = $this->scanForNewFiles();

            foreach ($newFiles as $filePath) {
                $this->processFile($filePath);
            }

            sleep(Config::POLL_INTERVAL);
        }
    }

    /**
     * Scans the input directory for new (unprocessed) video files.
     *
     * @return string[] New file paths
     */
    private function scanForNewFiles(): array
    {
        $newFiles = [];
        $files = scandir(Config::INPUT_DIR);

        if ($files === false) {
            return [];
        }

        foreach ($files as $file) {
            if ($file === '.' || $file === '..' || $file === 'processed') {
                continue;
            }

            $filePath = Config::INPUT_DIR . DIRECTORY_SEPARATOR . $file;

            if (!is_file($filePath)) {
                continue;
            }

            $extension = strtolower(pathinfo($file, PATHINFO_EXTENSION));

            if (!in_array($extension, Config::SUPPORTED_INPUT_EXTENSIONS, true)) {
                continue;
            }

            if (in_array($filePath, $this->processedFiles, true)) {
                continue;
            }

            if (!$this->isFileReady($filePath)) {
                continue;
            }

            $newFiles[] = $filePath;
        }

        return $newFiles;
    }

    /**
     * Checks whether the file has finished being written.
     * If file size doesn't change within 1 second, it's considered ready.
     */
    private function isFileReady(string $filePath): bool
    {
        $size1 = filesize($filePath);
        sleep(1);
        clearstatcache(true, $filePath);
        $size2 = filesize($filePath);

        return $size1 === $size2 && $size1 > 0;
    }

    /**
     * Processes a single video file: converts, extracts audio, moves to processed.
     */
    private function processFile(string $filePath): void
    {
        $fileName = basename($filePath);
        $startTime = microtime(true);

        $this->logger->banner("New video detected: {$fileName}");

        $videoSuccess = $this->videoConverter->convertAll($filePath);
        $this->logger->separator();

        $audioSuccess = $this->audioExtractor->extractAll($filePath);
        $this->logger->separator();

        $this->moveToProcessed($filePath);
        $this->processedFiles[] = $filePath;

        $elapsed = round(microtime(true) - $startTime, 1);
        $totalVideoFormats = count(Config::VIDEO_FORMATS);
        $totalAudioFormats = count(Config::AUDIO_FORMATS);

        $this->logger->success(
            "Processing complete: {$fileName} | "
            . "Video: {$videoSuccess}/{$totalVideoFormats}, "
            . "Audio: {$audioSuccess}/{$totalAudioFormats} | "
            . "Duration: {$elapsed}s"
        );
        $this->logger->separator();
    }

    /**
     * Moves the processed file to the processed directory.
     */
    private function moveToProcessed(string $filePath): void
    {
        $processedDir = Config::PROCESSED_DIR;

        if (!is_dir($processedDir)) {
            mkdir($processedDir, 0755, true);
        }

        $fileName = basename($filePath);
        $destination = $processedDir . DIRECTORY_SEPARATOR . $fileName;

        if (file_exists($destination)) {
            $baseName = pathinfo($fileName, PATHINFO_FILENAME);
            $extension = pathinfo($fileName, PATHINFO_EXTENSION);
            $destination = $processedDir . DIRECTORY_SEPARATOR . $baseName . '_' . time() . '.' . $extension;
        }

        if (rename($filePath, $destination)) {
            $this->logger->info("File moved: processed/{$fileName}");
        } else {
            $this->logger->warning("Failed to move file: {$fileName}");
        }
    }
}
