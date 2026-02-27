<?php

declare(strict_types=1);

require_once __DIR__ . '/Config.php';
require_once __DIR__ . '/Logger.php';
require_once __DIR__ . '/FFmpeg.php';
require_once __DIR__ . '/VideoConverter.php';
require_once __DIR__ . '/AudioExtractor.php';
require_once __DIR__ . '/DirectoryWatcher.php';

$logger = new Logger();

$logger->banner('PHP CLI Video Converter');
$logger->info('Starting application...');

$ffmpeg = new FFmpeg($logger);
$ffmpeg->checkInstallation();

$directories = [
    Config::INPUT_DIR,
    Config::PROCESSED_DIR,
    Config::OUTPUT_VIDEO_DIR,
    Config::OUTPUT_AUDIO_DIR,
];

foreach ($directories as $dir) {
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
        $logger->info('Directory created: ' . $dir);
    }
}

$logger->success('All directories ready.');
$logger->separator();

$videoFormats = implode(', ', array_keys(Config::VIDEO_FORMATS));
$audioFormats = implode(', ', array_keys(Config::AUDIO_FORMATS));
$inputExtensions = implode(', ', Config::SUPPORTED_INPUT_EXTENSIONS);

$logger->info("Video formats : {$videoFormats}");
$logger->info("Audio formats : {$audioFormats}");
$logger->info("Supported input: {$inputExtensions}");
$logger->info("Poll interval : " . Config::POLL_INTERVAL . " seconds");
$logger->separator();

$videoConverter = new VideoConverter($ffmpeg, $logger);
$audioExtractor = new AudioExtractor($ffmpeg, $logger);
$watcher = new DirectoryWatcher($videoConverter, $audioExtractor, $logger);

$watcher->watch();
