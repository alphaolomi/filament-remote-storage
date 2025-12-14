<?php

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind a different classes or traits.
|
*/

use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, LazilyRefreshDatabase::class)->in('Feature');

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

// Helper functions for tests
function actingAsAdmin()
{
    $admin = \App\Models\User::factory()->create([
        'email' => 'admin@test.com',
        'name' => 'Admin User',
    ]);
    
    return test()->actingAs($admin);
}

function createPost(array $attributes = [])
{
    return \App\Models\Post::factory()->create($attributes);
}

function createPostWithMedia(string $collection = 'featured_image', int $count = 1)
{
    $post = createPost();
    
    for ($i = 0; $i < $count; $i++) {
        $post->addMediaFromUrl('https://via.placeholder.com/640x480.png')
            ->toMediaCollection($collection);
    }
    
    return $post->fresh();
}
