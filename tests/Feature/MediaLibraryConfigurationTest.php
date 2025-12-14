<?php

test('media library max file size is configured', function () {
    expect(config('media-library.max_file_size'))
        ->toBe(1024 * 1024 * 10); // 10MB
});

test('media library queue is configured', function () {
    expect(config('media-library.queue_conversions_by_default'))
        ->toBeTrue();
});

test('media library uses correct media model', function () {
    expect(config('media-library.media_model'))
        ->toBe(Spatie\MediaLibrary\MediaCollections\Models\Media::class);
});

test('media library remote headers are configured', function () {
    $headers = config('media-library.remote.extra_headers');
    
    expect($headers)->toHaveKey('CacheControl', 'max-age=604800');
});

test('media library responsive images are enabled', function () {
    expect(config('media-library.responsive_images.use_tiny_placeholders'))
        ->toBeTrue();
});

test('media library path generator is configured', function () {
    expect(config('media-library.path_generator'))
        ->toBe(Spatie\MediaLibrary\Support\PathGenerator\DefaultPathGenerator::class);
});

test('media library url generator is configured', function () {
    expect(config('media-library.url_generator'))
        ->toBe(Spatie\MediaLibrary\Support\UrlGenerator\DefaultUrlGenerator::class);
});

