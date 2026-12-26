<?php

namespace Modules\AppChannelTiktokProfiles\Services\Tiktok;

use InvalidArgumentException;

/**
 * Chunk layout for TikTok FILE_UPLOAD (Content Posting API media transfer guide).
 */
final class TiktokVideoUploadPlan
{
    public const MIN_CHUNK_BYTES = 5_000_000;

    public const MAX_CHUNK_BYTES = 64_000_000;

    public const DEFAULT_MULTI_CHUNK_BYTES = 10_000_000;

    public const MAX_CHUNKS = 1000;

    public function __construct(
        public readonly int $videoSize,
        public readonly int $chunkSize,
        public readonly int $totalChunkCount,
    ) {}

    public static function forVideoSize(int $videoSize): self
    {
        if ($videoSize <= 0) {
            throw new InvalidArgumentException('TikTok video size must be a positive integer.');
        }

        if ($videoSize < self::MIN_CHUNK_BYTES) {
            return new self($videoSize, $videoSize, 1);
        }

        if ($videoSize <= self::MAX_CHUNK_BYTES) {
            return new self($videoSize, $videoSize, 1);
        }

        $chunkSize = self::DEFAULT_MULTI_CHUNK_BYTES;
        $quotient = intdiv($videoSize, $chunkSize);
        $remainder = $videoSize % $chunkSize;

        $totalChunkCount = $quotient;

        if ($remainder > 0) {
            if ($remainder < self::MIN_CHUNK_BYTES && $quotient > 0) {
                $totalChunkCount = $quotient;
            } else {
                $totalChunkCount = $quotient + 1;
            }
        }

        if ($totalChunkCount < 1) {
            $totalChunkCount = 1;
        }

        if ($totalChunkCount > self::MAX_CHUNKS) {
            throw new InvalidArgumentException('The video is too large for TikTok chunked upload limits.');
        }

        return new self($videoSize, $chunkSize, $totalChunkCount);
    }

    /**
     * @return list<array{offset: int, length: int, first_byte: int, last_byte: int}>
     */
    public function chunks(): array
    {
        $segments = [];
        $offset = 0;
        $remaining = $this->videoSize;

        for ($index = 0; $index < $this->totalChunkCount; $index++) {
            $isLast = $index === $this->totalChunkCount - 1;
            $length = $isLast ? $remaining : $this->chunkSize;
            $firstByte = $offset;
            $lastByte = $offset + $length - 1;

            $segments[] = [
                'offset' => $offset,
                'length' => $length,
                'first_byte' => $firstByte,
                'last_byte' => $lastByte,
            ];

            $offset += $length;
            $remaining -= $length;
        }

        return $segments;
    }

    /**
     * @return array{video_size: int, chunk_size: int, total_chunk_count: int}
     */
    public function sourceInfo(): array
    {
        return [
            'video_size' => $this->videoSize,
            'chunk_size' => $this->chunkSize,
            'total_chunk_count' => $this->totalChunkCount,
        ];
    }
}