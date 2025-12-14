<?php

use App\Models\Post;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('s3');
});

test('can handle multiple concurrent media uploads', function () {
    $post = Post::factory()->create();
    
    $files = collect(range(1, 5))->map(fn () => 
        UploadedFile::fake()->image('image.jpg')
    );
    
    foreach ($files as $file) {
        $post->addMedia($file)->toMediaCollection('gallery');
    }
    
    expect($post->getMedia('gallery'))->toHaveCount(5);
});

test('can retrieve posts with media efficiently', function () {
    $posts = Post::factory()->count(10)->create();
    
    foreach ($posts as $post) {
        $file = UploadedFile::fake()->image('image.jpg');
        $post->addMedia($file)->toMediaCollection('featured_image');
    }
    
    $loadedPosts = Post::with('media')->get();
    
    expect($loadedPosts)->toHaveCount(10);
    
    foreach ($loadedPosts as $post) {
        expect($post->relationLoaded('media'))->toBeTrue();
    }
});

test('media conversions are generated within acceptable time', function () {
    $post = Post::factory()->create();
    $file = UploadedFile::fake()->image('large.jpg', 2000, 2000);
    
    $startTime = microtime(true);
    $post->addMedia($file)->toMediaCollection('featured_image');
    $endTime = microtime(true);
    
    $executionTime = $endTime - $startTime;
    
    expect($executionTime)->toBeLessThan(5); // Should complete within 5 seconds
});

test('can delete posts with media in bulk efficiently', function () {
    $posts = Post::factory()->count(10)->create();
    
    foreach ($posts as $post) {
        $file = UploadedFile::fake()->image('image.jpg');
        $post->addMedia($file)->toMediaCollection('featured_image');
    }
    
    Post::query()->delete();
    
    expect(Post::count())->toBe(0);
});

test('can create multiple posts efficiently', function () {
    $startTime = microtime(true);
    $posts = Post::factory()->count(50)->create();
    $endTime = microtime(true);
    
    $executionTime = $endTime - $startTime;
    
    expect($posts)->toHaveCount(50)
        ->and($executionTime)->toBeLessThan(2); // Should complete within 2 seconds
});

