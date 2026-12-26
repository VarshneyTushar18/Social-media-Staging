<?php

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Modules\AppChannelTiktokProfiles\Services\Tiktok\TiktokApiService;
use Modules\AppChannelTiktokProfiles\Services\Tiktok\TiktokVideoUploadPlan;
use Modules\AppFiles\Models\AppFile;

test('tiktok video upload uses storage byte size for init and put headers', function (): void {
    Storage::fake('local');
    $bytes = str_repeat('x', 1024);
    Storage::disk('local')->put('clips/demo.mp4', $bytes);

    $file = new AppFile([
        'id' => 99,
        'disk' => 'local',
        'path' => 'clips/demo.mp4',
        'mime_type' => 'video/mp4',
        'size_bytes' => 512,
        'extension' => 'mp4',
    ]);

    Http::fake([
        'https://open-upload.example/*' => Http::response('', 201, [
            'Content-Range' => 'bytes 0-1023/1024',
        ]),
    ]);

    $service = new TiktokApiService;
    $plan = TiktokVideoUploadPlan::forVideoSize(1024);
    $result = $service->uploadVideoFile('https://open-upload.example/upload', $file, $plan);

    expect($result['storage_size_bytes'])->toBe(1024)
        ->and($result['recorded_size_bytes'])->toBe(512)
        ->and($result['size_bytes_mismatch'])->toBe(1)
        ->and($result['chunks'][0]['http_status'])->toBe(201);

    Http::assertSent(function ($request): bool {
        return $request->method() === 'PUT'
            && ($request->header('Content-Length')[0] ?? '') === '1024'
            && ($request->header('Content-Range')[0] ?? '') === 'bytes 0-1023/1024'
            && ($request->header('Content-Type')[0] ?? '') === 'video/mp4'
            && strlen((string) $request->body()) === 1024;
    });
});

test('tiktok multi chunk upload expects 206 until the final 201 response', function (): void {
    Storage::fake('local');
    $size = 65_000_123;
    Storage::disk('local')->put('clips/large.mp4', str_repeat('y', $size));

    $file = new AppFile([
        'id' => 100,
        'disk' => 'local',
        'path' => 'clips/large.mp4',
        'mime_type' => 'video/mp4',
        'size_bytes' => $size,
        'extension' => 'mp4',
    ]);

    $calls = 0;
    Http::fake(function () use (&$calls, $size) {
        $calls++;
        $status = $calls === 7 ? 201 : 206;

        return Http::response('', $status, [
            'Content-Range' => 'bytes 0-'.min($calls * 10_000_000, $size)."/{$size}",
        ]);
    });

    $service = new TiktokApiService;
    $plan = TiktokVideoUploadPlan::forVideoSize($size);
    $result = $service->uploadVideoFile('https://open-upload.example/large', $file, $plan);

    expect($plan->totalChunkCount)->toBe(7)
        ->and($calls)->toBe(7)
        ->and($result['chunks'][6]['http_status'])->toBe(201)
        ->and($result['chunks'][0]['http_status'])->toBe(206);
});