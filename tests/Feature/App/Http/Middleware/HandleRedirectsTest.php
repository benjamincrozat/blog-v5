<?php

use App\Models\Post;
use App\Models\Redirect;
use Illuminate\Http\Request;

use function Pest\Laravel\get;
use function Pest\Laravel\travel;

use App\Http\Middleware\HandleRedirects;

it('redirects to the new slug when a redirect exists', function () {
    $post = Post::factory()->create(['slug' => 'bar']);

    Redirect::query()->create([
        'from' => 'foo',
        'to' => 'bar',
    ]);

    get('/foo')
        ->assertRedirect('/bar')
        ->assertStatus(301);
});

it('serves an article when its old redirect URL is published again', function () {
    Post::factory()->create(['slug' => 'current-article']);

    Redirect::query()->create([
        'from' => 'restored-article',
        'to' => 'current-article',
    ]);

    $restored = Post::factory()->create([
        'slug' => 'restored-article',
        'published_at' => now()->addDay(),
    ]);

    get('/restored-article')->assertRedirect('/current-article');

    travel(2)->days();

    get('/restored-article')
        ->assertOk()
        ->assertViewHas('post', fn (Post $post) => $post->is($restored));
});

it('preserves query string parameters on redirect', function () {
    $post = Post::factory()->create(['slug' => 'bar']);

    Redirect::query()->create([
        'from' => 'foo',
        'to' => 'bar',
    ]);

    get('/foo?utm=abc')
        ->assertRedirect('/bar?utm=abc');
});

it('returns 404 when no post or redirect exists', function () {
    get('/non-existent-slug')
        ->assertNotFound();
});

it('removes trailing slashes and keeps the query string', function () {
    $response = app(HandleRedirects::class)->handle(
        Request::create('/blog/?utm=abc', 'GET'),
        fn () => response('continued'),
    );

    expect($response->getStatusCode())->toBe(301)
        ->and($response->headers->get('Location'))->toEndWith('/blog?utm=abc');
});
