<?php

use App\Models\Post;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

test('post has fillable attributes', function () {
    $post = new Post();

    expect($post->getFillable())->toContain('ulid', 'title', 'slug', 'content', 'published_at');
});

test('post casts published_at to datetime', function () {
    $post = new Post();

    expect($post->getCasts())->toHaveKey('published_at', 'datetime');
});

test('post implements HasMedia interface', function () {
    $post = new Post();

    expect($post)->toBeInstanceOf(Spatie\MediaLibrary\HasMedia::class);
});

test('post auto-generates ulid on creation', function () {
    $post = Post::factory()->create();

    expect($post->ulid)->toBeString()
        ->and(strlen($post->ulid))->toBe(26);
});

test('post auto-generates slug from title on creation', function () {
    $post = Post::factory()->create(['title' => 'Test Post Title']);

    expect($post->slug)->toBe('test-post-title');
});

test('post can add media to featured_image collection', function () {
    Storage::fake('s3');
    $post = Post::factory()->create();

    $file = UploadedFile::fake()->image('test.jpg');
    $media = $post->addMedia($file)->toMediaCollection('featured_image');

    expect($post->getMedia('featured_image'))->toHaveCount(1)
        ->and($media)->toBeInstanceOf(Media::class)
        ->and($media->collection_name)->toBe('featured_image');
});

test('featured_image collection is single file', function () {
    Storage::fake('s3');
    $post = Post::factory()->create();

    $post->addMedia(UploadedFile::fake()->image('image1.jpg'))
        ->toMediaCollection('featured_image');

    $post->addMedia(UploadedFile::fake()->image('image2.jpg'))
        ->toMediaCollection('featured_image');

    expect($post->fresh()->getMedia('featured_image'))->toHaveCount(1);
});

test('post can add multiple media to gallery collection', function () {
    Storage::fake('s3');
    $post = Post::factory()->create();

    $post->addMedia(UploadedFile::fake()->image('image1.jpg'))
        ->toMediaCollection('gallery');

    $post->addMedia(UploadedFile::fake()->image('image2.jpg'))
        ->toMediaCollection('gallery');

    expect($post->getMedia('gallery'))->toHaveCount(2);
});

test('post can add documents to documents collection', function () {
    Storage::fake('s3');
    $post = Post::factory()->create();
    $file = UploadedFile::fake()->create('document.pdf', 100);

    $media = $post->addMedia($file)->toMediaCollection('documents');

    expect($post->getMedia('documents'))->toHaveCount(1)
        ->and($media->mime_type)->toBe('application/pdf');
});

test('post generates thumb conversion for featured_image', function () {
    Storage::fake('s3');

    $post = Post::factory()->create();
    $file = UploadedFile::fake()->image('test.jpg', 1000, 1000);

    $media = $post->addMedia($file)->toMediaCollection('featured_image');

    expect($media->hasGeneratedConversion('thumb'))->toBeTrue()
        ->and($media->hasGeneratedConversion('medium'))->toBeTrue();
});

test('post generates thumb conversion for gallery', function () {
    Storage::fake('s3');

    $post = Post::factory()->create();
    $file = UploadedFile::fake()->image('gallery.jpg', 800, 600);

    $media = $post->addMedia($file)->toMediaCollection('gallery');

    expect($media->hasGeneratedConversion('thumb'))->toBeTrue();
});

test('post can retrieve media url', function () {
    Storage::fake('s3');

    $post = Post::factory()->create();
    $file = UploadedFile::fake()->image('test.jpg');

    $media = $post->addMedia($file)->toMediaCollection('featured_image');

    expect($media->getUrl())->toBeString()
        ->and($media->getUrl('thumb'))->toBeString();
});

test('post can delete media', function () {
    Storage::fake('s3');

    $post = Post::factory()->create();
    $file = UploadedFile::fake()->image('test.jpg');

    $media = $post->addMedia($file)->toMediaCollection('featured_image');

    $mediaId = $media->id;
    $media->delete();

    expect(Media::find($mediaId))->toBeNull()
        ->and($post->fresh()->getMedia('featured_image'))->toHaveCount(0);
});

test('deleting post deletes associated media', function () {
    Storage::fake('s3');

    $post = Post::factory()->create();
    $file = UploadedFile::fake()->image('test.jpg');

    $media = $post->addMedia($file)->toMediaCollection('featured_image');

    $mediaId = $media->id;
    $post->delete();

    expect(Media::find($mediaId))->toBeNull();
});

test('post updates slug when title changes', function () {
    $post = Post::factory()->create(['title' => 'Original Title']);

    expect($post->slug)->toBe('original-title');

    $post->update(['title' => 'Updated Title']);

    expect($post->fresh()->slug)->toBe('updated-title');
});

