<?php

use App\Models\Post;

test('post factory creates valid post', function () {
    $post = Post::factory()->create();
    
    expect($post)->toBeInstanceOf(Post::class)
        ->and($post->title)->toBeString()
        ->and($post->content)->toBeString();
});

test('post factory can create published post', function () {
    $post = Post::factory()->published()->create();
    
    expect($post->published_at)->not->toBeNull()
        ->and($post->published_at)->toBeLessThanOrEqual(now());
});

test('post factory can create draft post', function () {
    $post = Post::factory()->draft()->create();
    
    expect($post->published_at)->toBeNull();
});

test('post factory can create scheduled post', function () {
    $post = Post::factory()->scheduled()->create();
    
    expect($post->published_at)->not->toBeNull()
        ->and($post->published_at)->toBeGreaterThan(now());
});

test('post factory creates unique titles', function () {
    $posts = Post::factory()->count(10)->create();
    
    $titles = $posts->pluck('title')->toArray();
    $uniqueTitles = array_unique($titles);
    
    expect(count($titles))->toBe(count($uniqueTitles));
});

test('post factory can override attributes', function () {
    $customTitle = 'Custom Title';
    $post = Post::factory()->create(['title' => $customTitle]);
    
    expect($post->title)->toBe($customTitle);
});

test('post factory creates multiple posts', function () {
    $count = 5;
    $posts = Post::factory()->count($count)->create();
    
    expect($posts)->toHaveCount($count);
});

test('post factory generates ulid automatically', function () {
    $post = Post::factory()->create();
    
    expect($post->ulid)->toBeString()
        ->and(strlen($post->ulid))->toBe(26);
});

test('post factory generates slug automatically', function () {
    $post = Post::factory()->create(['title' => 'Test Post Title']);
    
    expect($post->slug)->toBe('test-post-title');
});

