<?php

test('default filesystem disk is s3', function () {
    expect(config('filesystems.default'))->toBe('s3');
});

test('s3 disk configuration is correct', function () {
    $s3Config = config('filesystems.disks.s3');
    
    expect($s3Config)->toHaveKeys([
        'driver',
        'key',
        'secret',
        'region',
        'bucket',
        'url',
        'endpoint',
        'use_path_style_endpoint',
    ])
        ->and($s3Config['driver'])->toBe('s3')
        ->and($s3Config['key'])->toBe(env('AWS_ACCESS_KEY_ID'))
        ->and($s3Config['bucket'])->toBe(env('AWS_BUCKET'));
});

test('media library uses correct disk', function () {
    expect(config('media-library.disk_name'))->toBe('s3');
});

test('local disk is available as fallback', function () {
    $localConfig = config('filesystems.disks.local');
    
    expect($localConfig)->toHaveKey('driver', 'local')
        ->and($localConfig['root'])->toBe(storage_path('app'));
});

test('public disk is available', function () {
    $publicConfig = config('filesystems.disks.public');
    
    expect($publicConfig)->toHaveKey('driver', 'local')
        ->and($publicConfig['visibility'])->toBe('public');
});

