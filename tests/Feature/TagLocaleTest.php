<?php

use App\Models\Post;
use App\Models\Tag;
use App\Models\User;
use App\Models\Widget;
use App\Support\PostPresenter;
use App\Support\SiteData;

test('admin can create and filter tags by locale', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)
        ->post('/admin/tags', [
            'locale' => 'en',
            'name' => 'Technology',
            'description' => 'Tech news',
        ])
        ->assertRedirect();

    $this->actingAs($admin)
        ->post('/admin/tags', [
            'locale' => 'lo',
            'name' => 'ເຕັກໂນໂລຊີ',
        ])
        ->assertRedirect();

    expect(Tag::query()->where('locale', 'en')->where('name', 'Technology')->exists())->toBeTrue();
    expect(Tag::query()->where('locale', 'lo')->where('name', 'ເຕັກໂນໂລຊີ')->exists())->toBeTrue();

    $this->actingAs($admin)
        ->get('/admin/tags?locale=en')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('admin/Tags/Index')
            ->where('filters.locale', 'en')
            ->has('tags', 1)
            ->where('tags.0.name', 'Technology')
            ->where('tags.0.locale', 'en')
        );
});

test('post only syncs and presents tags matching its own locale', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $loTag = Tag::query()->create(['locale' => 'lo', 'name' => 'ຂ່າວລາວ', 'slug' => 'lao-news']);
    $enTag = Tag::query()->create(['locale' => 'en', 'name' => 'English News', 'slug' => 'english-news']);

    $this->actingAs($admin)
        ->post('/admin/posts', [
            'locale' => 'en',
            'title' => 'English Post Title',
            'body' => '<p>English content</p>',
            'status' => 'published',
            'tags' => [$loTag->id, $enTag->id],
        ])
        ->assertRedirect(route('admin.posts.index'));

    $post = Post::query()->where('title', 'English Post Title')->firstOrFail();
    $post->load('tags');

    expect($post->tags->pluck('id')->all())->toBe([$enTag->id]);

    $detail = PostPresenter::detail($post);
    expect(collect($detail['tags'])->pluck('name')->all())->toBe(['English News']);
});

test('public tags widget only returns tags for the active locale', function () {
    Tag::query()->create(['locale' => 'lo', 'name' => 'ແທັກລາວ', 'slug' => 'lo-tag']);
    Tag::query()->create(['locale' => 'en', 'name' => 'English Tag', 'slug' => 'en-tag']);

    Widget::query()->create([
        'title' => 'Tags',
        'location' => 'sidebar',
        'type' => 'tags',
        'sort_order' => 1,
        'is_active' => true,
        'settings' => ['limit' => 10],
    ]);

    SiteData::flushCache();

    app()->setLocale('en');
    $enWidgets = SiteData::widgets('sidebar');
    expect(collect($enWidgets[0]['tags'])->pluck('name')->all())->toBe(['English Tag']);

    app()->setLocale('lo');
    $loWidgets = SiteData::widgets('sidebar');
    expect(collect($loWidgets[0]['tags'])->pluck('name')->all())->toBe(['ແທັກລາວ']);
});
