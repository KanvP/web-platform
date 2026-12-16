<?php

use App\Http\Controllers\Frontend\ChatbotController;
use App\Models\Category;
use App\Models\Media;
use App\Models\Menu;
use App\Models\Post;
use App\Models\Setting;
use App\Models\Tag;
use App\Models\User;
use App\Models\Widget;
use App\Support\HtmlSanitizer;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

test('public home, category, tag, news, search, sitemap, and chat endpoints work', function () {
    $category = Category::query()->create([
        'name' => 'ຂ່າວພາຍໃນ',
        'slug' => 'domestic-news',
        'color' => '#C8102E',
        'is_active' => true,
    ]);

    $tag = Tag::query()->create([
        'name' => 'ລັດຖະບານ',
        'slug' => 'government',
    ]);

    $published = Post::query()->create([
        'category_id' => $category->id,
        'title' => 'ຂ່າວສຳຄັນປະຈຳວັນ',
        'slug' => 'daily-important-news',
        'excerpt' => 'ສະຫຼຸບຫຍໍ້ຂ່າວສຳຄັນ',
        'body' => '<p>ເນື້ອໃນຂ່າວສຳຄັນ</p>',
        'status' => 'published',
        'is_featured' => true,
        'published_at' => now()->subHour(),
    ]);
    $published->tags()->attach($tag->id);

    $draft = Post::query()->create([
        'category_id' => $category->id,
        'title' => 'ບົດຄວາມສະບັບຮ່າງ',
        'slug' => 'draft-article',
        'status' => 'draft',
    ]);

    $this->get(route('home'))->assertOk();
    $this->get(route('category.show', $category->slug))->assertOk();
    $this->get(route('tag.show', $tag->slug))->assertOk();
    $this->get(route('news.show', $published->slug))->assertOk();
    $this->get(route('news.show', $draft->slug))->assertNotFound();
    $this->get(route('search', ['q' => 'ຂ່າວສຳຄັນ']))->assertOk();

    $this->get(route('sitemap'))
        ->assertOk()
        ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
        ->assertSee(route('news.show', $published->slug), false)
        ->assertDontSee(route('news.show', $draft->slug), false);

    expect($published->fresh()->views)->toBe(1);

    Setting::put('ai_enabled', '0');

    $this->postJson(route('chat.send'), ['message' => 'ສະບາຍດີ'])
        ->assertOk()
        ->assertJsonStructure(['reply']);
});

test('role based access control protects admin and admin-only routes', function () {
    $this->get(route('admin.dashboard'))->assertRedirect(route('login'));

    $viewer = User::factory()->viewer()->create();
    $this->actingAs($viewer);
    $this->get(route('admin.dashboard'))->assertForbidden();
    $this->get(route('admin.posts.index'))->assertForbidden();

    $editor = User::factory()->editor()->create();
    $this->actingAs($editor);
    $this->get(route('admin.dashboard'))->assertOk();
    $this->get(route('admin.posts.index'))->assertOk();
    $this->get(route('admin.users.index'))->assertForbidden();
    $this->get(route('admin.settings.index'))->assertForbidden();

    $admin = User::factory()->admin()->create();
    $this->actingAs($admin);
    $this->get(route('admin.users.index'))->assertOk();
    $this->get(route('admin.settings.index'))->assertOk();
});

test('html sanitizer strips scripts, event handlers, and javascript urls', function () {
    $dirty = '<p onclick="alert(1)" style="position:fixed;inset:0">Hello</p><script>alert("xss")</script><a href="javascript:alert(2)">Bad</a><a href="https://gov.la" target="_blank">Good</a><img src="data:image/svg+xml,<svg onload=alert(1)>"><noscript><img src=x onerror=alert(1)></noscript>';
    $clean = HtmlSanitizer::clean($dirty);

    expect($clean)
        ->toContain('<p>Hello</p>')
        ->toContain('https://gov.la')
        ->toContain('rel="noopener noreferrer"')
        ->not->toContain('<script')
        ->not->toContain('onclick')
        ->not->toContain('style=')
        ->not->toContain('javascript:')
        ->not->toContain('data:image/svg+xml')
        ->not->toContain('<noscript');

    // Unbalanced closing </div> must not truncate subsequent content
    $unbalanced = '<p>Before</p></div><p>After</p>';
    expect(HtmlSanitizer::clean($unbalanced))
        ->toContain('Before')
        ->toContain('After');
});

test('ai api key is encrypted at rest and decrypted via Setting::getSecret', function () {
    Setting::putSecret('ai_api_key', 'sk-secret-test-key-1234');

    $rawStored = Setting::query()->where('key', 'ai_api_key')->value('value');

    expect($rawStored)->not->toBe('sk-secret-test-key-1234');
    expect(Setting::getSecret('ai_api_key'))->toBe('sk-secret-test-key-1234');
});

test('chatbot builds context from matching published posts', function () {
    app()->setLocale('lo');

    Post::query()->create([
        'title' => 'ແຈ້ງການວັນພັກປີໃໝ່ລາວ 2027',
        'slug' => 'lao-new-year-holiday-2027',
        'excerpt' => 'ກຳນົດວັນພັກລັດຖະການ 3 ວັນ.',
        'body' => '<p>ລາຍລະອຽດວັນພັກ</p>',
        'status' => 'published',
        'published_at' => now()->subDay(),
    ]);

    $controller = app(ChatbotController::class);
    $context = $controller->buildContextForMessage('ວັນພັກປີໃໝ່ລາວ ມີຈັກວັນ?');

    expect($context)->toContain('ແຈ້ງການວັນພັກປີໃໝ່ລາວ 2027');
});

test('authenticated admin can manage posts with cover removal, pdf attachments, users, and settings', function () {
    Storage::fake('public');

    $admin = User::factory()->admin()->create();
    $this->actingAs($admin);

    // Categories CRUD
    $this->post(route('admin.categories.store'), [
        'name' => 'ເສດຖະກິດ',
        'color' => '#0F766E',
        'sort_order' => 1,
        'is_active' => true,
    ])->assertRedirect();

    $category = Category::query()->where('name', 'ເສດຖະກິດ')->firstOrFail();

    // Tags CRUD
    $this->post(route('admin.tags.store'), [
        'name' => 'ການຄ້າ',
    ])->assertRedirect();

    $tag = Tag::query()->where('name', 'ການຄ້າ')->firstOrFail();

    $media = Media::query()->create([
        'user_id' => $admin->id,
        'name' => 'cover',
        'file_name' => 'cover.jpg',
        'path' => 'media/cover.jpg',
        'mime_type' => 'image/jpeg',
        'size' => 1024,
    ]);

    // Posts store with PDF attachment & XSS body sanitization
    $pdf = UploadedFile::fake()->create('decree.pdf', 120, 'application/pdf');

    $this->post(route('admin.posts.store'), [
        'title' => 'ບົດຄວາມທົດສອບ',
        'category_id' => $category->id,
        'excerpt' => 'ບົດສະຫຼຸບ',
        'body' => '<p>ເນື້ອໃນ</p><script>evil()</script>',
        'status' => 'published',
        'is_featured' => true,
        'cover_media_id' => $media->id,
        'tags' => [$tag->id],
        'attachments' => [$pdf],
    ])->assertRedirect(route('admin.posts.index'));

    $post = Post::query()->where('title', 'ບົດຄວາມທົດສອບ')->firstOrFail();
    expect($post->excerpt)->toBe('ບົດສະຫຼຸບ');
    expect($post->body)->not->toContain('<script');
    expect($post->cover_media_id)->toBe($media->id);
    expect($post->attachments()->count())->toBe(1);

    $attachmentId = $post->attachments()->firstOrFail()->id;

    // Update post: remove cover and remove attachment
    $this->put(route('admin.posts.update', $post), [
        'title' => 'ບົດຄວາມທົດສອບ (ແກ້ໄຂ)',
        'category_id' => $category->id,
        'status' => 'published',
        'remove_cover' => true,
        'remove_attachment_ids' => [$attachmentId],
        'tags' => [$tag->id],
    ])->assertRedirect(route('admin.posts.index'));

    $post->refresh();
    expect($post->title)->toBe('ບົດຄວາມທົດສອບ (ແກ້ໄຂ)');
    expect($post->cover_media_id)->toBeNull();
    expect($post->attachments()->count())->toBe(0);

    // Menus & Widgets
    $this->post(route('admin.menus.store'), [
        'title' => 'ເສດຖະກິດ',
        'type' => 'category',
        'target_id' => $category->id,
        'location' => 'header',
        'sort_order' => 1,
        'is_active' => true,
    ])->assertRedirect();

    $this->post(route('admin.widgets.store'), [
        'title' => 'ຂ່າວລ່າສຸດ',
        'type' => 'latest_posts',
        'location' => 'sidebar',
        'limit' => 5,
        'is_active' => true,
    ])->assertRedirect();

    expect(Menu::query()->count())->toBe(1);
    expect(Widget::query()->count())->toBe(1);

    // Users CRUD
    $this->post(route('admin.users.store'), [
        'name' => 'Editor Demo',
        'email' => 'editor-demo@gov.la',
        'password' => 'password123',
        'role' => User::ROLE_EDITOR,
    ])->assertRedirect();

    $createdUser = User::query()->where('email', 'editor-demo@gov.la')->firstOrFail();
    expect($createdUser->role)->toBe(User::ROLE_EDITOR);
    expect($createdUser->email_verified_at)->not->toBeNull();

    $this->delete(route('admin.users.destroy', $createdUser))->assertRedirect();
    expect(User::query()->where('email', 'editor-demo@gov.la')->exists())->toBeFalse();

    // Settings update & test-ai
    $this->put(route('admin.settings.update'), [
        'site_name' => 'ສູນຂ່າວສານລັດຖະບານ',
        'site_primary_color' => '#C8102E',
        'site_accent_color' => '#F2B705',
        'ai_enabled' => false,
        'ai_provider' => 'openai',
        'ai_base_url' => 'https://api.openai.com/v1',
        'ai_model' => 'gpt-4o-mini',
        'ai_api_key' => 'sk-test-1234',
    ])->assertRedirect();

    expect(Setting::get('site_name'))->toBe('ສູນຂ່າວສານລັດຖະບານ');
    expect(Setting::getSecret('ai_api_key'))->toBe('sk-test-1234');
});

test('admin can upload album photos into media library and reuse them across multiple posts', function () {
    Storage::fake('public');

    $admin = User::factory()->admin()->create();
    $this->actingAs($admin);

    $img1 = UploadedFile::fake()->image('event-1.jpg', 800, 600);
    $img2 = UploadedFile::fake()->image('event-2.jpg', 800, 600);
    $img3 = UploadedFile::fake()->image('event-3.jpg', 800, 600);

    $this->post(route('admin.posts.store'), [
        'title' => 'ຂ່າວກິດຈະກຳລົງພື້ນທີ່',
        'body' => '<p>ພາບບັນຍາກາດການລົງພື້ນທີ່</p>',
        'status' => 'published',
        'gallery_images' => [$img1, $img2, $img3],
        'gallery_captions' => ['ພິທີເປີດ', 'ການຢ້ຽມຢາມ', 'ຖ່າຍຮູບລວມ'],
    ])->assertRedirect(route('admin.posts.index'));

    $post = Post::query()->where('title', 'ຂ່າວກິດຈະກຳລົງພື້ນທີ່')->firstOrFail();
    expect($post->images()->count())->toBe(3);
    expect(Media::query()->count())->toBe(3);

    $firstImage = $post->images()->firstOrFail();
    $secondImage = $post->images()->skip(1)->firstOrFail();
    expect($firstImage->media_id)->not->toBeNull();
    expect($firstImage->caption)->toBe('ພິທີເປີດ');

    $savedMediaId = $firstImage->media_id;
    $savedMediaPath = Media::query()->findOrFail($savedMediaId)->path;

    // Remove first image from post 1 — Media Library record & file must remain intact!
    $this->put(route('admin.posts.update', $post), [
        'title' => 'ຂ່າວກິດຈະກຳລົງພື້ນທີ່',
        'status' => 'published',
        'existing_image_captions' => [
            $secondImage->id => 'ຄຳອະທິບາຍໃໝ່',
        ],
        'remove_image_ids' => [$firstImage->id],
    ])->assertRedirect(route('admin.posts.index'));

    expect($post->images()->count())->toBe(2);
    expect($secondImage->fresh()->caption)->toBe('ຄຳອະທິບາຍໃໝ່');
    expect(Media::query()->whereKey($savedMediaId)->exists())->toBeTrue();
    Storage::disk('public')->assertExists($savedMediaPath);

    // Create a SECOND post reusing the exact same Media Library items
    $this->post(route('admin.posts.store'), [
        'title' => 'ບົດສະຫຼຸບກິດຈະກຳປະຈຳເດືອນ',
        'body' => '<p>ນຳໃຊ້ຮູບຈາກຄັງສື່</p>',
        'status' => 'published',
        'gallery_media_ids' => [$savedMediaId, $secondImage->media_id],
        'gallery_media_captions' => ['ຮູບໃຊ້ຊ້ຳ 1', 'ຮູບໃຊ້ຊ້ຳ 2'],
    ])->assertRedirect(route('admin.posts.index'));

    $secondPost = Post::query()->where('title', 'ບົດສະຫຼຸບກິດຈະກຳປະຈຳເດືອນ')->firstOrFail();
    expect($secondPost->images()->count())->toBe(2);
    expect($secondPost->images()->pluck('media_id')->all())->toBe([$savedMediaId, $secondImage->media_id]);

    // Both public news pages load cleanly with their albums
    $this->get(route('news.show', $post->slug))->assertOk();
    $this->get(route('news.show', $secondPost->slug))->assertOk();
});

test('admin can upload pdf and document attachments into media library and reuse them across multiple posts', function () {
    Storage::fake('public');

    $admin = User::factory()->admin()->create();
    $this->actingAs($admin);

    $pdf = UploadedFile::fake()->create('official-decree.pdf', 250, 'application/pdf');
    $docx = UploadedFile::fake()->create('form-template.docx', 120, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document');

    $this->post(route('admin.posts.store'), [
        'title' => 'ແຈ້ງການທາງການ ສະບັບທີ 1',
        'status' => 'published',
        'attachments' => [$pdf, $docx],
    ])->assertRedirect(route('admin.posts.index'));

    $post1 = Post::query()->where('title', 'ແຈ້ງການທາງການ ສະບັບທີ 1')->firstOrFail();
    expect($post1->attachments()->count())->toBe(2);
    expect(Media::query()->count())->toBe(2);

    $firstAttachment = $post1->attachments()->firstOrFail();
    expect($firstAttachment->media_id)->not->toBeNull();

    $pdfMediaId = $firstAttachment->media_id;
    $pdfMediaPath = Media::query()->findOrFail($pdfMediaId)->path;

    // Remove attachment from post 1 — Media Library record & file must remain intact
    $this->put(route('admin.posts.update', $post1), [
        'title' => 'ແຈ້ງການທາງການ ສະບັບທີ 1',
        'status' => 'published',
        'remove_attachment_ids' => [$firstAttachment->id],
    ])->assertRedirect(route('admin.posts.index'));

    expect($post1->attachments()->count())->toBe(1);
    expect(Media::query()->whereKey($pdfMediaId)->exists())->toBeTrue();
    Storage::disk('public')->assertExists($pdfMediaPath);

    // Reuse the exact same PDF from Media Library in post 2
    $this->post(route('admin.posts.store'), [
        'title' => 'ແຈ້ງການທາງການ ສະບັບທີ 2',
        'status' => 'published',
        'attachment_media_ids' => [$pdfMediaId],
    ])->assertRedirect(route('admin.posts.index'));

    $post2 = Post::query()->where('title', 'ແຈ້ງການທາງການ ສະບັບທີ 2')->firstOrFail();
    expect($post2->attachments()->count())->toBe(1);
    expect($post2->attachments()->firstOrFail()->media_id)->toBe($pdfMediaId);
    $this->get(route('news.show', $post2->slug))->assertOk();
});

test('admin can quick-upload media via json endpoint into media library', function () {
    Storage::fake('public');

    $admin = User::factory()->admin()->create();
    $this->actingAs($admin);

    $image = UploadedFile::fake()->image('inline-photo.jpg', 640, 480);

    $this->postJson(route('admin.media.quick-upload'), [
        'file' => $image,
    ])
        ->assertCreated()
        ->assertJsonStructure([
            'media' => ['id', 'name', 'file_name', 'path', 'mime_type', 'size', 'url'],
        ]);

    expect(Media::query()->where('file_name', 'inline-photo.jpg')->exists())->toBeTrue();
});

test('admin can reorder album photos across existing, library, and uploaded items', function () {
    Storage::fake('public');

    $admin = User::factory()->admin()->create();
    $this->actingAs($admin);

    $img1 = UploadedFile::fake()->image('first.jpg', 800, 600);
    $img2 = UploadedFile::fake()->image('second.jpg', 800, 600);

    $this->post(route('admin.posts.store'), [
        'title' => 'ຂ່າວຈັດລຳດັບຮູບ',
        'status' => 'published',
        'gallery_images' => [$img1, $img2],
        'gallery_captions' => ['ຮູບ 1', 'ຮູບ 2'],
    ])->assertRedirect(route('admin.posts.index'));

    $post = Post::query()->where('title', 'ຂ່າວຈັດລຳດັບຮູບ')->firstOrFail();
    [$first, $second] = $post->images()->get()->all();

    $img3 = UploadedFile::fake()->image('third.jpg', 800, 600);

    // Drag order: new upload first, then second, then first
    $this->put(route('admin.posts.update', $post), [
        'title' => 'ຂ່າວຈັດລຳດັບຮູບ',
        'status' => 'published',
        'gallery_images' => [$img3],
        'gallery_captions' => ['ຮູບ 3'],
        'gallery_order' => ['upload:0', "existing:{$second->id}", "existing:{$first->id}"],
    ])->assertRedirect(route('admin.posts.index'));

    $orderedCaptions = $post->images()->pluck('caption')->all();
    expect($orderedCaptions)->toBe(['ຮູບ 3', 'ຮູບ 2', 'ຮູບ 1']);
});

test('admin can create and edit tags inline via json endpoints', function () {
    $admin = User::factory()->admin()->create();
    $this->actingAs($admin);

    $createRes = $this->postJson(route('admin.tags.store'), [
        'name' => 'ຂ່າວດ່ວນ',
    ])->assertCreated();

    $tagId = $createRes->json('tag.id');
    expect($tagId)->not->toBeNull();
    expect($createRes->json('tag.name'))->toBe('ຂ່າວດ່ວນ');

    $this->putJson(route('admin.tags.update', $tagId), [
        'name' => 'ຂ່າວດ່ວນພິເສດ',
    ])
        ->assertOk()
        ->assertJsonPath('tag.name', 'ຂ່າວດ່ວນພິເສດ');

    expect(Tag::query()->findOrFail($tagId)->name)->toBe('ຂ່າວດ່ວນພິເສດ');
});

test('admin can reorder categories and menus via drag and drop endpoints', function () {
    $admin = User::factory()->admin()->create();
    $this->actingAs($admin);

    $catA = Category::query()->create(['name' => 'Cat A', 'slug' => 'cat-a', 'sort_order' => 1, 'is_active' => true]);
    $catB = Category::query()->create(['name' => 'Cat B', 'slug' => 'cat-b', 'sort_order' => 2, 'is_active' => true]);
    $catC = Category::query()->create(['name' => 'Cat C', 'slug' => 'cat-c', 'sort_order' => 3, 'is_active' => true]);

    $this->postJson(route('admin.categories.reorder'), [
        'ids' => [$catC->id, $catA->id, $catB->id],
    ])->assertOk()->assertJson(['ok' => true]);

    expect($catC->fresh()->sort_order)->toBe(1);
    expect($catA->fresh()->sort_order)->toBe(2);
    expect($catB->fresh()->sort_order)->toBe(3);

    $menuA = Menu::query()->create(['title' => 'Menu A', 'type' => 'custom', 'url' => '/a', 'location' => 'header', 'sort_order' => 1, 'is_active' => true]);
    $menuB = Menu::query()->create(['title' => 'Menu B', 'type' => 'custom', 'url' => '/b', 'location' => 'header', 'sort_order' => 2, 'is_active' => true]);

    $this->postJson(route('admin.menus.reorder'), [
        'ids' => [$menuB->id, $menuA->id],
    ])->assertOk()->assertJson(['ok' => true]);

    expect($menuB->fresh()->sort_order)->toBe(1);
    expect($menuA->fresh()->sort_order)->toBe(2);

    $widgetA = Widget::query()->create(['title' => 'Widget A', 'type' => 'latest_posts', 'location' => 'sidebar', 'sort_order' => 1, 'is_active' => true]);
    $widgetB = Widget::query()->create(['title' => 'Widget B', 'type' => 'categories', 'location' => 'sidebar', 'sort_order' => 2, 'is_active' => true]);

    $this->postJson(route('admin.widgets.reorder'), [
        'ids' => [$widgetB->id, $widgetA->id],
    ])->assertOk()->assertJson(['ok' => true]);

    expect($widgetB->fresh()->sort_order)->toBe(1);
    expect($widgetA->fresh()->sort_order)->toBe(2);
});

test('multi-language locale switcher separates posts by lo, en, zh, and vi', function () {
    $admin = User::factory()->admin()->create();
    $this->actingAs($admin);

    $this->post(route('admin.posts.store'), [
        'locale' => 'en',
        'title' => 'English Policy Update',
        'body' => '<p>English content</p>',
        'status' => 'published',
    ])->assertRedirect(route('admin.posts.index'));

    $this->post(route('admin.posts.store'), [
        'locale' => 'zh',
        'title' => '中文新闻更新',
        'body' => '<p>中文内容</p>',
        'status' => 'published',
    ])->assertRedirect(route('admin.posts.index'));

    $this->post(route('admin.posts.store'), [
        'locale' => 'vi',
        'title' => 'Cập nhật chính sách tiếng Việt',
        'body' => '<p>Nội dung tiếng Việt</p>',
        'status' => 'published',
    ])->assertRedirect(route('admin.posts.index'));

    expect(Post::query()->forLocale('en')->count())->toBe(1);
    expect(Post::query()->forLocale('zh')->count())->toBe(1);
    expect(Post::query()->forLocale('vi')->count())->toBe(1);

    // Switch locale to English and verify home shows English post only
    $this->post(route('locale.switch'), ['locale' => 'en'])->assertRedirect();
    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('public/Home')
            ->where('locale', 'en')
            ->has('heroPosts', 1)
            ->where('heroPosts.0.title', 'English Policy Update')
        );

    // Switch locale to Vietnamese
    $this->post(route('locale.switch'), ['locale' => 'vi'])->assertRedirect();
    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('public/Home')
            ->where('locale', 'vi')
            ->has('heroPosts', 1)
            ->where('heroPosts.0.title', 'Cập nhật chính sách tiếng Việt')
        );

    // Admin filter by locale works
    $this->get(route('admin.posts.index', ['locale' => 'zh']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('admin/Posts/Index')
            ->has('posts.data', 1)
            ->where('posts.data.0.title', '中文新闻更新')
        );
});

test('categories, menus, widgets, and site settings store and render 4-language translations', function () {
    $admin = User::factory()->admin()->create();
    $this->actingAs($admin);

    $this->post(route('admin.categories.store'), [
        'name' => 'ເສດຖະກິດ',
        'description' => 'ຂ່າວເສດຖະກິດ',
        'translations' => [
            'en' => ['name' => 'Economy', 'description' => 'Economic news'],
            'zh' => ['name' => '经济', 'description' => '经济新闻'],
            'vi' => ['name' => 'Kinh tế', 'description' => 'Tin kinh tế'],
        ],
        'is_active' => true,
    ])->assertRedirect();

    $category = Category::query()->where('name', 'ເສດຖະກິດ')->firstOrFail();
    expect($category->translated('name', 'en'))->toBe('Economy');
    expect($category->translated('name', 'zh'))->toBe('经济');
    expect($category->translated('name', 'vi'))->toBe('Kinh tế');

    $this->post(route('admin.menus.store'), [
        'title' => 'ໜ້າຫຼັກ',
        'translations' => [
            'en' => ['title' => 'Home'],
            'zh' => ['title' => '首页'],
            'vi' => ['title' => 'Trang chủ'],
        ],
        'type' => 'custom',
        'url' => '/',
        'location' => 'header',
        'is_active' => true,
    ])->assertRedirect();

    $menu = Menu::query()->where('title', 'ໜ້າຫຼັກ')->firstOrFail();
    expect($menu->translated('title', 'en'))->toBe('Home');
    expect($menu->translated('title', 'zh'))->toBe('首页');
    expect($menu->translated('title', 'vi'))->toBe('Trang chủ');

    $this->post(route('admin.widgets.store'), [
        'title' => 'ຂ່າວລ່າສຸດ',
        'translations' => [
            'en' => ['title' => 'Latest News', 'content' => ''],
            'zh' => ['title' => '最新新闻', 'content' => ''],
            'vi' => ['title' => 'Tin mới nhất', 'content' => ''],
        ],
        'type' => 'latest_posts',
        'location' => 'sidebar',
        'limit' => 5,
        'is_active' => true,
    ])->assertRedirect();

    $widget = Widget::query()->where('title', 'ຂ່າວລ່າສຸດ')->firstOrFail();
    expect($widget->translated('title', 'en'))->toBe('Latest News');
    expect($widget->translated('title', 'vi'))->toBe('Tin mới nhất');

    $this->put(route('admin.settings.update'), [
        'site_name' => 'ສູນຂ່າວສານ',
        'site_name_en' => 'News Portal',
        'site_name_zh' => '新闻门户',
        'site_name_vi' => 'Cổng Tin tức',
        'ai_provider' => 'openai',
        'ai_base_url' => 'https://api.openai.com/v1',
        'ai_model' => 'gpt-4o-mini',
    ])->assertRedirect();

    expect(Setting::getTranslated('site_name', 'en'))->toBe('News Portal');
    expect(Setting::getTranslated('site_name', 'zh'))->toBe('新闻门户');
    expect(Setting::getTranslated('site_name', 'vi'))->toBe('Cổng Tin tức');

    $this->post(route('admin.tags.store'), [
        'locale' => 'en',
        'name' => 'Digital',
        'description' => 'Digital news',
    ])->assertRedirect();

    $tag = Tag::query()->where('name', 'Digital')->firstOrFail();
    expect($tag->locale)->toBe('en');
});

test('security hardening blocks dangerous uploads, ssrf, unsafe urls, and verifies user access', function () {
    Storage::fake('public');

    $admin = User::factory()->admin()->create();
    $this->actingAs($admin);

    // Block dangerous file uploads (.svg, .html, .php)
    $svg = UploadedFile::fake()->create('xss.svg', 10, 'image/svg+xml');
    $html = UploadedFile::fake()->create('evil.html', 10, 'text/html');

    $this->post(route('admin.media.store'), ['files' => [$svg]])
        ->assertSessionHasErrors('files.0');

    $this->postJson(route('admin.media.quick-upload'), ['file' => $html])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('file');

    // Block SSRF base URLs and unsafe social links in settings
    $this->put(route('admin.settings.update'), [
        'site_name' => 'Portal',
        'social_facebook' => 'javascript:alert(1)',
        'ai_provider' => 'custom',
        'ai_base_url' => 'http://169.254.169.254/latest/meta-data',
        'ai_model' => 'gpt-4o-mini',
    ])->assertSessionHasErrors(['social_facebook', 'ai_base_url']);

    // Changing ai_base_url host clears existing API key to prevent exfiltration
    Setting::put('ai_base_url', 'https://api.openai.com/v1');
    Setting::putSecret('ai_api_key', 'sk-original-secret-key');

    $this->put(route('admin.settings.update'), [
        'site_name' => 'Portal',
        'ai_provider' => 'custom',
        'ai_base_url' => 'https://example.org/v1',
        'ai_model' => 'gpt-4o-mini',
    ])->assertRedirect();

    expect(Setting::getSecret('ai_api_key'))->toBe('');

    // Block javascript: URLs and cross-location parent in menus
    $this->post(route('admin.menus.store'), [
        'title' => 'Bad Link',
        'type' => 'custom',
        'url' => 'javascript:alert(1)',
        'location' => 'header',
    ])->assertSessionHasErrors('url');

    $headerMenu = Menu::query()->create([
        'title' => 'Header Item',
        'type' => 'custom',
        'url' => '/',
        'location' => 'header',
        'is_active' => true,
    ]);

    $this->post(route('admin.menus.store'), [
        'title' => 'Footer Child',
        'type' => 'custom',
        'url' => '/about',
        'location' => 'footer',
        'parent_id' => $headerMenu->id,
    ])->assertSessionHasErrors('parent_id');

    // Admin-created users receive lowercased email + email_verified_at and can access /admin
    $this->post(route('admin.users.store'), [
        'name' => 'Mixed Case Editor',
        'email' => 'Editor.Case@Gov.LA',
        'password' => 'StrongPass123!',
        'role' => User::ROLE_EDITOR,
    ])->assertRedirect();

    $editor = User::query()->where('email', 'editor.case@gov.la')->firstOrFail();
    expect($editor->email_verified_at)->not->toBeNull();
    $this->actingAs($editor)->get(route('admin.dashboard'))->assertOk();

    // Viewer redirected from /dashboard to home instead of 403
    $viewer = User::factory()->viewer()->create();
    $this->actingAs($viewer)->get(route('dashboard'))->assertRedirect(route('home'));

    // LocaleController ignores external Referer
    $this->from('https://evil.example/phish')
        ->post(route('locale.switch'), ['locale' => 'en'])
        ->assertRedirect(route('home'));
});
