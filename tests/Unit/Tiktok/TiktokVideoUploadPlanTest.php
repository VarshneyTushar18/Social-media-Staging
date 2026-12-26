<?php

use Modules\AppChannelTiktokProfiles\Services\Tiktok\TiktokVideoUploadPlan;

test('videos under five megabytes upload as a single chunk', function (): void {
    $size = TiktokVideoUploadPlan::MIN_CHUNK_BYTES - 1;
    $plan = TiktokVideoUploadPlan::forVideoSize($size);

    expect($plan->videoSize)->toBe($size)
        ->and($plan->chunkSize)->toBe($size)
        ->and($plan->totalChunkCount)->toBe(1)
        ->and($plan->chunks())->toHaveCount(1)
        ->and($plan->chunks()[0]['length'])->toBe($size);
});

test('videos between five and sixty four megabytes upload as a single chunk', function (): void {
    $size = 12_000_000;
    $plan = TiktokVideoUploadPlan::forVideoSize($size);

    expect($plan->totalChunkCount)->toBe(1)
        ->and($plan->chunkSize)->toBe($size)
        ->and($plan->chunks()[0]['first_byte'])->toBe(0)
        ->and($plan->chunks()[0]['last_byte'])->toBe($size - 1);
});

test('videos larger than sixty four megabytes use ten megabyte chunks with merged remainder', function (): void {
    $size = 70_000_123;
    $plan = TiktokVideoUploadPlan::forVideoSize($size);

    expect($plan->chunkSize)->toBe(10_000_000)
        ->and($plan->totalChunkCount)->toBe(7);

    $chunks = $plan->chunks();

    expect($chunks)->toHaveCount(7)
        ->and($chunks[0]['length'])->toBe(10_000_000)
        ->and($chunks[6]['length'])->toBe(10_000_123)
        ->and($chunks[6]['last_byte'])->toBe($size - 1);
});

test('chunk byte ranges cover the full video without gaps', function (): void {
    $size = 72_000_000;
    $plan = TiktokVideoUploadPlan::forVideoSize($size);
    $covered = 0;

    foreach ($plan->chunks() as $chunk) {
        expect($chunk['first_byte'])->toBe($covered)
            ->and($chunk['last_byte'] - $chunk['first_byte'] + 1)->toBe($chunk['length']);
        $covered += $chunk['length'];
    }

    expect($covered)->toBe($size);
});
