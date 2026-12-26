<?php

namespace Modules\AppChannelTiktokProfiles\Services\Tiktok;

use App\Support\Storage\StorageDriverManager;
use Modules\AppFiles\Models\AppFile;

class TiktokVideoMediaProbe
{
    public function __construct(
        protected StorageDriverManager $storageDriverManager,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function probe(AppFile $file): array
    {
        $base = [
            'file_id' => (int) $file->id,
            'mime_type' => (string) ($file->mime_type ?: ''),
            'extension' => (string) ($file->extension ?: ''),
            'recorded_size_bytes' => (int) $file->size_bytes,
            'available' => false,
            'video_codec' => null,
            'audio_codec' => null,
            'audio_sample_rate' => null,
            'audio_channels' => null,
            'duration_seconds' => null,
            'has_audio_stream' => false,
            'probe_error' => null,
        ];

        if (! filled($file->disk) || ! filled($file->path)) {
            $base['probe_error'] = 'missing_storage_path';

            return $base;
        }

        try {
            $localized = $this->storageDriverManager->resolveLocalPath((string) $file->disk, (string) $file->path, $file->name);
            $absolutePath = $localized['path'];

            if (! is_file($absolutePath)) {
                $base['probe_error'] = 'file_not_found';

                return $base;
            }

            $base['available'] = true;
            $base['storage_size_bytes'] = (int) filesize($absolutePath);

            $ffprobe = $this->ffprobeBinary();
            $stderr = str_starts_with(strtoupper(PHP_OS), 'WIN') ? '2>NUL' : '2>/dev/null';
            $command = escapeshellarg($ffprobe)
                .' -v error -show_entries stream=codec_type,codec_name,sample_rate,channels'
                .' -show_entries format=duration'
                .' -of json '
                .escapeshellarg($absolutePath).' '.$stderr;

            $output = @shell_exec($command);

            if ($localized['temporary']) {
                @unlink($absolutePath);
            }

            if (! is_string($output) || trim($output) === '') {
                $base['probe_error'] = 'ffprobe_unavailable';

                return $base;
            }

            $decoded = json_decode($output, true);

            if (! is_array($decoded)) {
                $base['probe_error'] = 'ffprobe_invalid_json';

                return $base;
            }

            foreach ((array) ($decoded['streams'] ?? []) as $stream) {
                if (! is_array($stream)) {
                    continue;
                }

                $codecType = strtolower((string) ($stream['codec_type'] ?? ''));

                if ($codecType === 'video' && $base['video_codec'] === null) {
                    $base['video_codec'] = (string) ($stream['codec_name'] ?? '');
                }

                if ($codecType === 'audio' && $base['audio_codec'] === null) {
                    $base['has_audio_stream'] = true;
                    $base['audio_codec'] = (string) ($stream['codec_name'] ?? '');
                    $base['audio_sample_rate'] = isset($stream['sample_rate']) ? (int) $stream['sample_rate'] : null;
                    $base['audio_channels'] = isset($stream['channels']) ? (int) $stream['channels'] : null;
                }
            }

            $duration = data_get($decoded, 'format.duration');
            if ($duration !== null && $duration !== '') {
                $base['duration_seconds'] = round((float) $duration, 3);
            }
        } catch (\Throwable $exception) {
            $base['probe_error'] = 'probe_exception';
            report($exception);
        }

        return $base;
    }

    protected function ffprobeBinary(): string
    {
        $ffprobe = getenv('FFPROBE_BINARIES') ?: (function_exists('env') ? env('FFPROBE_BINARIES', null) : null);

        if ($ffprobe) {
            return (string) $ffprobe;
        }

        return str_starts_with(strtoupper(PHP_OS), 'WIN') ? 'C:/ffmpeg/bin/ffprobe.exe' : 'ffprobe';
    }
}