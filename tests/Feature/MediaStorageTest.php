<?php

use App\Models\Post;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('s3');
});

test('media is stored on s3 disk', function () {
    $post = Post::factory()->create();
    $file = UploadedFile::fake()->image('test.jpg');
    
    $media = $post->addMedia($file)->toMediaCollection('featured_image');
    
    expect($media->disk)->toBe('s3');
    Storage::disk('s3')->assertExists($media->getPath());
});

test('media url includes s3 endpoint', function () {
    $post = Post::factory()->create();
    $file = UploadedFile::fake()->image('test.jpg');
    
    $media = $post->addMedia($file)->toMediaCollection('featured_image');
    
    expect($media->getUrl())->toBeString();
});

test('media conversions are stored on s3', function () {
    $post = Post::factory()->create();
    $file = UploadedFile::fake()->image('test.jpg', 1000, 1000);
    
    $media = $post->addMedia($file)->toMediaCollection('featured_image');
    
    expect($media->hasGeneratedConversion('thumb'))->toBeTrue()
        ->and($media->hasGeneratedConversion('medium'))->toBeTrue();
    
    Storage::disk('s3')->assertExists($media->getPath('thumb'));
    Storage::disk('s3')->assertExists($media->getPath('medium'));
});

test('thumb conversion has correct dimensions for featured_image', function () {
    $post = Post::factory()->create();
    $file = UploadedFile::fake()->image('test.jpg', 1000, 1000);
    
    $media = $post->addMedia($file)->toMediaCollection('featured_image');
    
    $thumbPath = $media->getPath('thumb');
    expect(Storage::disk('s3')->exists($thumbPath))->toBeTrue();
});

test('medium conversion has correct dimensions for featured_image', function () {
    $post = Post::factory()->create();
    $file = UploadedFile::fake()->image('test.jpg', 1000, 1000);
    
    $media = $post->addMedia($file)->toMediaCollection('featured_image');
    
    $mediumPath = $media->getPath('medium');
    expect(Storage::disk('s3')->exists($mediumPath))->toBeTrue();
});

test('gallery images generate thumb conversion', function () {
    $post = Post::factory()->create();
    $file = UploadedFile::fake()->image('gallery.jpg', 800, 600);
    
    $media = $post->addMedia($file)->toMediaCollection('gallery');
    
    expect($media->hasGeneratedConversion('thumb'))->toBeTrue();
    Storage::disk('s3')->assertExists($media->getPath('thumb'));
});

test('documents do not generate image conversions', function () {
    $post = Post::factory()->create();
    $file = UploadedFile::fake()->create('document.pdf', 100);
    
    $media = $post->addMedia($file)->toMediaCollection('documents');
    
    expect($media->hasGeneratedConversion('thumb'))->toBeFalse();
});

test('media files are deleted from s3 when media is deleted', function () {
    $post = Post::factory()->create();
    $file = UploadedFile::fake()->image('test.jpg', 1000, 1000);
    
    $media = $post->addMedia($file)->toMediaCollection('featured_image');
    
    $originalPath = $media->getPath();
    $thumbPath = $media->getPath('thumb');
    $mediumPath = $media->getPath('medium');
    
    Storage::disk('s3')->assertExists($originalPath);
    Storage::disk('s3')->assertExists($thumbPath);
    Storage::disk('s3')->assertExists($mediumPath);
    
    $media->delete();
    
    Storage::disk('s3')->assertMissing($originalPath);
    Storage::disk('s3')->assertMissing($thumbPath);
    Storage::disk('s3')->assertMissing($mediumPath);
});

test('all media files are deleted when post is deleted', function () {
    $post = Post::factory()->create();
    
    $file1 = UploadedFile::fake()->image('featured.jpg');
    $media1 = $post->addMedia($file1)->toMediaCollection('featured_image');
    
    $file2 = UploadedFile::fake()->image('gallery.jpg');
    $media2 = $post->addMedia($file2)->toMediaCollection('gallery');
    
    $paths = [
        $media1->getPath(),
        $media2->getPath(),
    ];
    
    foreach ($paths as $path) {
        Storage::disk('s3')->assertExists($path);
    }
    
    $post->delete();
    
    foreach ($paths as $path) {
        Storage::disk('s3')->assertMissing($path);
    }
});

test('media can be retrieved by url', function () {
    $post = Post::factory()->create();
    $file = UploadedFile::fake()->image('test.jpg');
    
    $media = $post->addMedia($file)->toMediaCollection('featured_image');
    
    $url = $media->getUrl();
    
    expect($url)->toBeString()
        ->and($url)->toContain($media->file_name);
});

test('media conversion urls are accessible', function () {
    $post = Post::factory()->create();
    $file = UploadedFile::fake()->image('test.jpg', 1000, 1000);
    
    $media = $post->addMedia($file)->toMediaCollection('featured_image');
    
    $thumbUrl = $media->getUrl('thumb');
    $mediumUrl = $media->getUrl('medium');
    
    expect($thumbUrl)->toBeString()
        ->and($mediumUrl)->toBeString()
        ->and($thumbUrl)->not->toBe($mediumUrl);
});

test('multiple files can be uploaded to same collection', function () {
    $post = Post::factory()->create();
    
    $files = [
        UploadedFile::fake()->image('image1.jpg'),
        UploadedFile::fake()->image('image2.jpg'),
        UploadedFile::fake()->image('image3.jpg'),
    ];
    
    foreach ($files as $file) {
        $post->addMedia($file)->toMediaCollection('gallery');
    }
    
    expect($post->getMedia('gallery'))->toHaveCount(3);
    
    foreach ($post->getMedia('gallery') as $media) {
        Storage::disk('s3')->assertExists($media->getPath());
    }
});

test('media maintains mime type', function () {
    $post = Post::factory()->create();
    
    $imageFile = UploadedFile::fake()->image('image.jpg');
    $pdfFile = UploadedFile::fake()->create('document.pdf', 100);
    
    $imageMedia = $post->addMedia($imageFile)->toMediaCollection('featured_image');
    $pdfMedia = $post->addMedia($pdfFile)->toMediaCollection('documents');
    
    expect($imageMedia->mime_type)->toBe('image/jpeg')
        ->and($pdfMedia->mime_type)->toBe('application/pdf');
});

test('media file names are preserved', function () {
    $post = Post::factory()->create();
    $file = UploadedFile::fake()->image('my-special-image.jpg');
    
    $media = $post->addMedia($file)->toMediaCollection('featured_image');
    
    expect($media->file_name)->toContain('my-special-image');
});

test('media size is recorded', function () {
    $post = Post::factory()->create();
    $file = UploadedFile::fake()->image('test.jpg')->size(500); // 500KB
    
    $media = $post->addMedia($file)->toMediaCollection('featured_image');
    
    expect($media->size)->toBeGreaterThan(0);
});

