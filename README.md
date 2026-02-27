# PHP CLI Video Converter

A pure PHP command-line application that watches a directory for new video files, automatically converts them to multiple video and audio formats using FFmpeg. No external PHP packages required — works completely offline.

## Requirements

- PHP 8.1 or higher (CLI)
- FFmpeg and FFprobe installed and available in system PATH

## Installation

1. Clone or download this project
2. Make sure FFmpeg is installed (see [FFmpeg Installation](#ffmpeg-installation) below)
3. Run the application:

```bash
php app.php
```

## How It Works

1. The application starts and verifies that FFmpeg is installed
2. Required directories are created automatically (`input/`, `output/video/`, `output/audio/`)
3. The `input/` directory is polled every 3 seconds for new video files
4. When a new video is detected:
   - The video is converted to **6 different video formats**
   - Audio is extracted and converted to **5 different audio formats**
   - The original file is moved to `input/processed/`
5. Progress is displayed in the terminal with colored output
6. Press `Ctrl+C` to stop the application

## Supported Formats

### Video Output Formats

| Format | Video Codec | Audio Codec |
|--------|-------------|-------------|
| MP4    | H.264       | AAC         |
| AVI    | MPEG-4      | MP3         |
| MKV    | H.264       | AAC         |
| WEBM   | VP9         | Opus        |
| MOV    | H.264       | AAC         |
| FLV    | H.264       | AAC         |

### Audio Output Formats

| Format | Codec      | Bitrate  |
|--------|------------|----------|
| MP3    | libmp3lame | 192 kbps |
| WAV    | PCM 16-bit | Lossless |
| AAC    | AAC-LC     | 192 kbps |
| FLAC   | FLAC       | Lossless |
| OGG    | Vorbis     | 192 kbps |

### Supported Input Extensions

`mp4`, `avi`, `mkv`, `webm`, `mov`, `flv`, `wmv`, `mpeg`, `mpg`, `3gp`, `ts`

## Project Structure

```
PhpCli/
├── app.php                # Entry point
├── Config.php             # Configuration (formats, codecs, paths)
├── Logger.php             # Colored console logging
├── FFmpeg.php             # FFmpeg wrapper (command execution, progress)
├── VideoConverter.php     # Video format conversion
├── AudioExtractor.php     # Audio extraction and conversion
├── DirectoryWatcher.php   # Directory polling and file processing
├── input/                 # Drop video files here
│   └── processed/         # Processed videos are moved here
└── output/
    ├── video/             # Converted video files (per-file subdirectories)
    └── audio/             # Extracted audio files (per-file subdirectories)
```

## Output Structure

When a video named `my_video.mp4` is processed, the output looks like:

```
output/
├── video/
│   └── my_video/
│       ├── my_video.mp4
│       ├── my_video.avi
│       ├── my_video.mkv
│       ├── my_video.webm
│       ├── my_video.mov
│       └── my_video.flv
└── audio/
    └── my_video/
        ├── my_video.mp3
        ├── my_video.wav
        ├── my_video.aac
        ├── my_video.flac
        └── my_video.ogg
```

## Configuration

All settings are defined in `Config.php`:

| Constant                     | Description                          | Default     |
|------------------------------|--------------------------------------|-------------|
| `FFMPEG_PATH`                | Path to ffmpeg binary                | `ffmpeg`    |
| `FFPROBE_PATH`               | Path to ffprobe binary               | `ffprobe`   |
| `POLL_INTERVAL`              | Directory scan interval (seconds)    | `3`         |
| `SUPPORTED_INPUT_EXTENSIONS` | Accepted input file extensions       | 11 formats  |
| `VIDEO_FORMATS`              | Output video format/codec mappings   | 6 formats   |
| `AUDIO_FORMATS`              | Output audio format/codec mappings   | 5 formats   |

## FFmpeg Installation

### Windows

1. Go to https://www.gyan.dev/ffmpeg/builds/
2. Under **Release builds**, download `ffmpeg-release-essentials.zip`
3. Extract the zip file to a location like `C:\ffmpeg`
4. Inside the extracted folder, find the `bin` directory (e.g., `C:\ffmpeg\ffmpeg-7.1-essentials_build\bin`)
5. Add the `bin` folder to your system PATH:
   - Press `Win + S`, search for **"Environment Variables"**
   - Click **"Edit the system environment variables"**
   - Click **"Environment Variables"** button
   - Under **System variables**, find `Path` and click **Edit**
   - Click **New** and paste the path to the `bin` folder (e.g., `C:\ffmpeg\ffmpeg-7.1-essentials_build\bin`)
   - Click **OK** on all dialogs
6. Open a **new** terminal and verify:

```bash
ffmpeg -version
ffprobe -version
```

### macOS

```bash
brew install ffmpeg
```

### Linux (Ubuntu/Debian)

```bash
sudo apt update
sudo apt install ffmpeg
```

### Linux (Fedora)

```bash
sudo dnf install ffmpeg
```

## License

MIT
