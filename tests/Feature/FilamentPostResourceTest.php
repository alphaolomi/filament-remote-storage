<?php

use App\Filament\Resources\PostResource;
use App\Models\Post;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    Storage::fake('s3');
    $this->admin = User::factory()->create();
    $this->actingAs($this->admin);
});

test('can render post resource index page', function () {
    Livewire::test(\App\Filament\Resources\PostResource\Pages\ListPosts::class)
        ->assertSuccessful();
});

test('can list posts in table', function () {
    $posts = Post::factory()->count(10)->create();
    
    Livewire::test(\App\Filament\Resources\PostResource\Pages\ListPosts::class)
        ->assertCanSeeTableRecords($posts);
});

test('can search posts by title', function () {
    $posts = Post::factory()->count(5)->create();
    $searchPost = Post::factory()->create(['title' => 'Unique Search Title']);
    
    Livewire::test(\App\Filament\Resources\PostResource\Pages\ListPosts::class)
        ->searchTable('Unique Search Title')
        ->assertCanSeeTableRecords([$searchPost])
        ->assertCanNotSeeTableRecords($posts);
});

test('can sort posts by title', function () {
    $posts = Post::factory()->count(5)->create();
    
    Livewire::test(\App\Filament\Resources\PostResource\Pages\ListPosts::class)
        ->sortTable('title')
        ->assertCanSeeTableRecords($posts->sortBy('title')->values(), inOrder: true)
        ->sortTable('title', 'desc')
        ->assertCanSeeTableRecords($posts->sortByDesc('title')->values(), inOrder: true);
});

test('can sort posts by published_at', function () {
    $posts = Post::factory()->count(5)->published()->create();
    
    Livewire::test(\App\Filament\Resources\PostResource\Pages\ListPosts::class)
        ->sortTable('published_at')
        ->assertCanSeeTableRecords($posts->sortBy('published_at')->values(), inOrder: true);
});

test('can render post create page', function () {
    Livewire::test(\App\Filament\Resources\PostResource\Pages\CreatePost::class)
        ->assertSuccessful();
});

test('can create post with required fields', function () {
    $newData = Post::factory()->make();
    
    Livewire::test(\App\Filament\Resources\PostResource\Pages\CreatePost::class)
        ->fillForm([
            'title' => $newData->title,
            'content' => $newData->content,
        ])
        ->call('create')
        ->assertHasNoFormErrors();
    
    $this->assertDatabaseHas('posts', [
        'title' => $newData->title,
        'content' => $newData->content,
    ]);
});

test('can create post with published_at date', function () {
    $newData = Post::factory()->published()->make();
    
    Livewire::test(\App\Filament\Resources\PostResource\Pages\CreatePost::class)
        ->fillForm([
            'title' => $newData->title,
            'content' => $newData->content,
            'published_at' => $newData->published_at,
        ])
        ->call('create')
        ->assertHasNoFormErrors();
    
    $this->assertDatabaseHas('posts', [
        'title' => $newData->title,
    ]);
});

test('title is required when creating post', function () {
    Livewire::test(\App\Filament\Resources\PostResource\Pages\CreatePost::class)
        ->fillForm([
            'title' => null,
        ])
        ->call('create')
        ->assertHasFormErrors(['title' => 'required']);
});

test('title cannot exceed 255 characters', function () {
    Livewire::test(\App\Filament\Resources\PostResource\Pages\CreatePost::class)
        ->fillForm([
            'title' => str_repeat('a', 256),
        ])
        ->call('create')
        ->assertHasFormErrors(['title']);
});

test('can create post with featured image', function () {
    $file = UploadedFile::fake()->image('featured.jpg', 640, 480);
    
    Livewire::test(\App\Filament\Resources\PostResource\Pages\CreatePost::class)
        ->fillForm([
            'title' => 'Test Post',
            'featured_image' => [$file],
        ])
        ->call('create')
        ->assertHasNoFormErrors();
    
    $post = Post::latest()->first();
    
    expect($post->getMedia('featured_image'))->toHaveCount(1)
        ->and($post->getFirstMediaUrl('featured_image'))->toBeString();
    
    Storage::disk('s3')->assertExists($post->getFirstMedia('featured_image')->getPath());
});

test('can create post with multiple gallery images', function () {
    $files = [
        UploadedFile::fake()->image('gallery1.jpg'),
        UploadedFile::fake()->image('gallery2.jpg'),
        UploadedFile::fake()->image('gallery3.jpg'),
    ];
    
    Livewire::test(\App\Filament\Resources\PostResource\Pages\CreatePost::class)
        ->fillForm([
            'title' => 'Test Post',
            'gallery' => $files,
        ])
        ->call('create')
        ->assertHasNoFormErrors();
    
    $post = Post::latest()->first();
    
    expect($post->getMedia('gallery'))->toHaveCount(3);
});

test('featured image must be valid image file', function () {
    $file = UploadedFile::fake()->create('document.pdf', 100);
    
    Livewire::test(\App\Filament\Resources\PostResource\Pages\CreatePost::class)
        ->fillForm([
            'title' => 'Test Post',
            'featured_image' => [$file],
        ])
        ->call('create')
        ->assertHasFormErrors(['featured_image']);
});

test('can create post with documents', function () {
    $files = [
        UploadedFile::fake()->create('document.pdf', 100),
        UploadedFile::fake()->create('document.docx', 100),
    ];
    
    Livewire::test(\App\Filament\Resources\PostResource\Pages\CreatePost::class)
        ->fillForm([
            'title' => 'Test Post',
            'documents' => $files,
        ])
        ->call('create')
        ->assertHasNoFormErrors();
    
    $post = Post::latest()->first();
    
    expect($post->getMedia('documents'))->toHaveCount(2);
});

test('can render post edit page', function () {
    $post = Post::factory()->create();
    
    Livewire::test(\App\Filament\Resources\PostResource\Pages\EditPost::class, ['record' => $post->getRouteKey()])
        ->assertSuccessful()
        ->assertFormSet([
            'title' => $post->title,
            'content' => $post->content,
        ]);
});

test('can retrieve post data in edit form', function () {
    $post = Post::factory()->create();
    
    Livewire::test(\App\Filament\Resources\PostResource\Pages\EditPost::class, ['record' => $post->getRouteKey()])
        ->assertFormSet([
            'title' => $post->title,
            'content' => $post->content,
        ]);
});

test('can update post', function () {
    $post = Post::factory()->create();
    $newData = Post::factory()->make();
    
    Livewire::test(\App\Filament\Resources\PostResource\Pages\EditPost::class, ['record' => $post->getRouteKey()])
        ->fillForm([
            'title' => $newData->title,
            'content' => $newData->content,
        ])
        ->call('save')
        ->assertHasNoFormErrors();
    
    expect($post->refresh())
        ->title->toBe($newData->title)
        ->content->toBe($newData->content);
});

test('can update post published_at', function () {
    $post = Post::factory()->draft()->create();
    $publishedAt = now()->addDays(5);
    
    Livewire::test(\App\Filament\Resources\PostResource\Pages\EditPost::class, ['record' => $post->getRouteKey()])
        ->fillForm([
            'published_at' => $publishedAt,
        ])
        ->call('save')
        ->assertHasNoFormErrors();
    
    expect($post->refresh()->published_at->toDateString())
        ->toBe($publishedAt->toDateString());
});

test('can add featured image to existing post', function () {
    $post = Post::factory()->create();
    $file = UploadedFile::fake()->image('new-featured.jpg');
    
    Livewire::test(\App\Filament\Resources\PostResource\Pages\EditPost::class, ['record' => $post->getRouteKey()])
        ->fillForm([
            'featured_image' => [$file],
        ])
        ->call('save')
        ->assertHasNoFormErrors();
    
    expect($post->refresh()->getMedia('featured_image'))->toHaveCount(1);
});

test('can replace featured image', function () {
    Storage::fake('s3');
    $post = Post::factory()->create();
    $oldFile = UploadedFile::fake()->image('old.jpg');
    $post->addMedia($oldFile)->toMediaCollection('featured_image');
    
    $newFile = UploadedFile::fake()->image('new.jpg');
    
    Livewire::test(\App\Filament\Resources\PostResource\Pages\EditPost::class, ['record' => $post->getRouteKey()])
        ->fillForm([
            'featured_image' => [$newFile],
        ])
        ->call('save')
        ->assertHasNoFormErrors();
    
    expect($post->refresh()->getMedia('featured_image'))->toHaveCount(1);
});

test('can add gallery images to existing post', function () {
    $post = Post::factory()->create();
    
    $files = [
        UploadedFile::fake()->image('gallery1.jpg'),
        UploadedFile::fake()->image('gallery2.jpg'),
    ];
    
    Livewire::test(\App\Filament\Resources\PostResource\Pages\EditPost::class, ['record' => $post->getRouteKey()])
        ->fillForm([
            'gallery' => $files,
        ])
        ->call('save')
        ->assertHasNoFormErrors();
    
    expect($post->refresh()->getMedia('gallery'))->toHaveCount(2);
});

test('can delete post from edit page', function () {
    $post = Post::factory()->create();
    
    Livewire::test(\App\Filament\Resources\PostResource\Pages\EditPost::class, ['record' => $post->getRouteKey()])
        ->callAction(DeleteAction::class);
    
    $this->assertModelMissing($post);
});

test('can delete post from table', function () {
    $post = Post::factory()->create();
    
    Livewire::test(\App\Filament\Resources\PostResource\Pages\ListPosts::class)
        ->callTableAction('delete', $post);
    
    $this->assertModelMissing($post);
});

test('deleting post removes media from storage', function () {
    Storage::fake('s3');
    $post = Post::factory()->create();
    $file = UploadedFile::fake()->image('featured.jpg');
    $media = $post->addMedia($file)->toMediaCollection('featured_image');
    $path = $media->getPath();
    
    Storage::disk('s3')->assertExists($path);
    
    Livewire::test(\App\Filament\Resources\PostResource\Pages\ListPosts::class)
        ->callTableAction('delete', $post);
    
    Storage::disk('s3')->assertMissing($path);
});

test('can bulk delete posts', function () {
    $posts = Post::factory()->count(3)->create();
    
    Livewire::test(\App\Filament\Resources\PostResource\Pages\ListPosts::class)
        ->callTableBulkAction('delete', $posts);
    
    foreach ($posts as $post) {
        $this->assertModelMissing($post);
    }
});

test('post table displays featured image thumbnail', function () {
    Storage::fake('s3');
    $post = Post::factory()->create();
    $file = UploadedFile::fake()->image('featured.jpg');
    $post->addMedia($file)->toMediaCollection('featured_image');
    
    Livewire::test(\App\Filament\Resources\PostResource\Pages\ListPosts::class)
        ->assertCanRenderTableColumn('featured_image');
});

test('can validate title is required on update', function () {
    $post = Post::factory()->create();
    
    Livewire::test(\App\Filament\Resources\PostResource\Pages\EditPost::class, ['record' => $post->getRouteKey()])
        ->fillForm([
            'title' => null,
        ])
        ->call('save')
        ->assertHasFormErrors(['title' => 'required']);
});

test('navigation icon is set correctly', function () {
    expect(PostResource::getNavigationIcon())
        ->toBe('heroicon-o-document-text');
});

test('model is set correctly', function () {
    expect(PostResource::getModel())
        ->toBe(Post::class);
});

