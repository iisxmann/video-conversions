<?php

declare(strict_types=1);

class Config
{
    /** FFmpeg binary path */
    public const FFMPEG_PATH = 'ffmpeg';

    /** FFprobe binary path */
    public const FFPROBE_PATH = 'ffprobe';

    /** Input directory - videos are placed here */
    public const INPUT_DIR = __DIR__ . '/input';

    /** Directory where processed videos are moved */
    public const PROCESSED_DIR = __DIR__ . '/input/processed';

    /** Video output directory */
    public const OUTPUT_VIDEO_DIR = __DIR__ . '/output/video';

    /** Audio output directory */
    public const OUTPUT_AUDIO_DIR = __DIR__ . '/output/audio';

    /** Directory polling interval (seconds) */
    public const POLL_INTERVAL = 3;

    /** Supported input video extensions */
    public const SUPPORTED_INPUT_EXTENSIONS = [
        'mp4', 'avi', 'mkv', 'webm', 'mov', 'flv', 'wmv', 'mpeg', 'mpg', '3gp', 'ts',
    ];

    /**
     * Video format and codec mappings
     *
     * format => [video_codec, audio_codec, extra_parameters]
     */
    public const VIDEO_FORMATS = [
        'mp4'  => [
            'vcodec' => 'libx264',
            'acodec' => 'aac',
            'extra'  => ['-movflags', '+faststart'],
        ],
        'avi'  => [
            'vcodec' => 'mpeg4',
            'acodec' => 'libmp3lame',
            'extra'  => [],
        ],
        'mkv'  => [
            'vcodec' => 'libx264',
            'acodec' => 'aac',
            'extra'  => [],
        ],
        'webm' => [
            'vcodec' => 'libvpx-vp9',
            'acodec' => 'libopus',
            'extra'  => ['-b:v', '0', '-crf', '30'],
        ],
        'mov'  => [
            'vcodec' => 'libx264',
            'acodec' => 'aac',
            'extra'  => ['-movflags', '+faststart'],
        ],
        'flv'  => [
            'vcodec' => 'libx264',
            'acodec' => 'aac',
            'extra'  => [],
        ],
    ];

    /**
     * Audio format and codec mappings
     *
     * format => [codec, extra_parameters]
     */
    public const AUDIO_FORMATS = [
        'mp3'  => [
            'acodec' => 'libmp3lame',
            'extra'  => ['-b:a', '192k'],
        ],
        'wav'  => [
            'acodec' => 'pcm_s16le',
            'extra'  => [],
        ],
        'aac'  => [
            'acodec' => 'aac',
            'extra'  => ['-b:a', '192k'],
        ],
        'flac' => [
            'acodec' => 'flac',
            'extra'  => [],
        ],
        'ogg'  => [
            'acodec' => 'libvorbis',
            'extra'  => ['-b:a', '192k'],
        ],
    ];
}
