<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Menu;
use App\Models\Post;
use App\Models\Setting;
use App\Models\Tag;
use App\Models\User;
use App\Models\Widget;
use App\Support\SiteData;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('Refusing to run demo DatabaseSeeder with default credentials in production.');
        }

        $admin = User::query()->firstOrNew(['email' => 'admin@gov.la']);
        $admin->forceFill([
            'name' => 'ຜູ້ດູແລລະບົບ',
            'role' => User::ROLE_ADMIN,
            'password' => 'password',
            'email_verified_at' => now(),
        ])->save();

        $editor = User::query()->firstOrNew(['email' => 'editor@gov.la']);
        $editor->forceFill([
            'name' => 'ບັນນາທິການຂ່າວ',
            'role' => User::ROLE_EDITOR,
            'password' => 'password',
            'email_verified_at' => now(),
        ])->save();

        $viewer = User::query()->firstOrNew(['email' => 'test@example.com']);
        $viewer->forceFill([
            'name' => 'Test User',
            'role' => User::ROLE_VIEWER,
            'password' => 'password',
            'email_verified_at' => now(),
        ])->save();

        Setting::putMany([
            'site_name' => 'ສູນຂໍ້ມູນຂ່າວສານລັດຖະບານ',
            'site_name_en' => 'Government Information Portal',
            'site_name_zh' => '政府新闻信息中心',
            'site_name_vi' => 'Cổng Thông tin Chính phủ',
            'site_tagline' => 'ແຫຼ່ງຂໍ້ມູນຂ່າວສານທາງການ ທັນເຫດການ ແລະ ໂປ່ງໃສ',
            'site_tagline_en' => 'Official, Timely, and Transparent Public Information',
            'site_tagline_zh' => '权威、及时、透明的官方信息门户',
            'site_tagline_vi' => 'Nguồn thông tin chính thức, kịp thời và minh bạch',
            'site_description' => 'ເວັບໄຊຂ່າວສານ ແລະ ບໍລິການຂໍ້ມູນພາກລັດ ສຳລັບປະຊາຊົນ ແລະ ພາກທຸລະກິດ.',
            'site_description_en' => 'Official news and public information portal for citizens and businesses.',
            'site_description_zh' => '面向公众与企业的官方新闻及公共信息服务平台。',
            'site_description_vi' => 'Cổng tin tức và dịch vụ thông tin công dành cho người dân và doanh nghiệp.',
            'site_primary_color' => '#C8102E',
            'site_accent_color' => '#F2B705',
            'site_footer_text' => '© 2026 ສູນຂໍ້ມູນຂ່າວສານລັດຖະບານ. ສະຫງວນລິຂະສິດທັງໝົດ.',
            'site_footer_text_en' => '© 2026 Government Information Portal. All rights reserved.',
            'site_footer_text_zh' => '© 2026 政府新闻信息中心 版权所有。',
            'site_footer_text_vi' => '© 2026 Cổng Thông tin Chính phủ. Bảo lưu mọi quyền.',
            'contact_address' => 'ຖະໜົນລ້ານຊ້າງ, ນະຄອນຫຼວງວຽງຈັນ, ສປປ ລາວ',
            'contact_address_en' => 'Lane Xang Avenue, Vientiane Capital, Lao PDR',
            'contact_address_zh' => '老挝人民民主共和国万象市澜沧大道',
            'contact_address_vi' => 'Đại lộ Lane Xang, Thủ đô Viêng Chăn, CHDCND Lào',
            'contact_phone' => '+856 21 212 000',
            'contact_email' => 'info@gov.la',
            'social_facebook' => 'https://facebook.com',
            'social_youtube' => 'https://youtube.com',
            'ai_enabled' => '0',
            'ai_provider' => 'openai',
            'ai_base_url' => 'https://api.openai.com/v1',
            'ai_model' => 'gpt-4o-mini',
            'ai_temperature' => '0.4',
            'ai_max_tokens' => '800',
            'ai_chat_title' => 'ຜູ້ຊ່ວຍ AI ຂ່າວສານ',
            'ai_chat_title_en' => 'AI News Assistant',
            'ai_chat_title_zh' => 'AI 智能新闻助手',
            'ai_chat_title_vi' => 'Trợ lý AI Tin tức',
            'ai_system_prompt' => '',
        ], 'general');

        $domestic = Category::query()->updateOrCreate(
            ['slug' => 'domestic-news'],
            [
                'name' => 'ຂ່າວພາຍໃນ',
                'description' => 'ຂ່າວສານເຫດການສຳຄັນ ແລະ ການເຄື່ອນໄຫວຂອງພາກລັດພາຍໃນປະເທດ.',
                'translations' => [
                    'en' => ['name' => 'Domestic News', 'description' => 'Key national events and government activities.'],
                    'zh' => ['name' => '国内新闻', 'description' => '国内重要事件与政府动态。'],
                    'vi' => ['name' => 'Tin trong nước', 'description' => 'Các sự kiện quan trọng và hoạt động của chính phủ trong nước.'],
                ],
                'color' => '#C8102E',
                'sort_order' => 1,
                'is_active' => true,
            ],
        );

        $politics = Category::query()->updateOrCreate(
            ['slug' => 'politics-governance'],
            [
                'parent_id' => $domestic->id,
                'name' => 'ການເມືອງ-ການປົກຄອງ',
                'description' => 'ຂ່າວການປະຊຸມລັດຖະບານ, ນະໂຍບາຍ ແລະ ການບໍລິຫານລັດ.',
                'translations' => [
                    'en' => ['name' => 'Politics & Governance', 'description' => 'Cabinet meetings, policies, and public administration.'],
                    'zh' => ['name' => '政治与治理', 'description' => '政府会议、政策法规与公共行政。'],
                    'vi' => ['name' => 'Chính trị - Quản trị', 'description' => 'Họp chính phủ, chính sách và quản lý nhà nước.'],
                ],
                'color' => '#991B1B',
                'sort_order' => 1,
                'is_active' => true,
            ],
        );

        $economy = Category::query()->updateOrCreate(
            ['slug' => 'economy-trade'],
            [
                'parent_id' => $domestic->id,
                'name' => 'ເສດຖະກິດ-ການຄ້າ',
                'description' => 'ການພັດທະນາເສດຖະກິດ, ການລົງທຶນ, ການຄ້າ ແລະ ການທ່ອງທ່ຽວ.',
                'translations' => [
                    'en' => ['name' => 'Economy & Trade', 'description' => 'Economic development, investment, trade, and tourism.'],
                    'zh' => ['name' => '经济与贸易', 'description' => '经济发展、投资、贸易与旅游资讯。'],
                    'vi' => ['name' => 'Kinh tế - Thương mại', 'description' => 'Phát triển kinh tế, đầu tư, thương mại và du lịch.'],
                ],
                'color' => '#0F766E',
                'sort_order' => 2,
                'is_active' => true,
            ],
        );

        $international = Category::query()->updateOrCreate(
            ['slug' => 'international-news'],
            [
                'name' => 'ຂ່າວຕ່າງປະເທດ',
                'description' => 'ການຮ່ວມມືສາກົນ, ອາຊຽນ ແລະ ເຫດການສຳຄັນໃນພາກພື້ນ.',
                'translations' => [
                    'en' => ['name' => 'International News', 'description' => 'International cooperation, ASEAN, and regional affairs.'],
                    'zh' => ['name' => '国际新闻', 'description' => '国际合作、东盟及地区重要动态。'],
                    'vi' => ['name' => 'Tin quốc tế', 'description' => 'Hợp tác quốc tế, ASEAN và các sự kiện khu vực.'],
                ],
                'color' => '#1D4ED8',
                'sort_order' => 2,
                'is_active' => true,
            ],
        );

        $society = Category::query()->updateOrCreate(
            ['slug' => 'culture-society'],
            [
                'name' => 'ວັດທະນະທຳ-ສັງຄົມ',
                'description' => 'ການສຶກສາ, ສາທາລະນະສຸກ, ວັດທະນະທຳ ແລະ ຊີວິດສັງຄົມ.',
                'translations' => [
                    'en' => ['name' => 'Culture & Society', 'description' => 'Education, public health, culture, and social life.'],
                    'zh' => ['name' => '文化与社会', 'description' => '教育、医疗卫生、文化与社会生活。'],
                    'vi' => ['name' => 'Văn hóa - Xã hội', 'description' => 'Giáo dục, y tế, văn hóa và đời sống xã hội.'],
                ],
                'color' => '#047857',
                'sort_order' => 3,
                'is_active' => true,
            ],
        );

        $announcements = Category::query()->updateOrCreate(
            ['slug' => 'announcements-laws'],
            [
                'name' => 'ແຈ້ງການ ແລະ ນິຕິກຳ',
                'description' => 'ແຈ້ງການທາງການ, ດຳລັດ, ຂໍ້ຕົກລົງ ແລະ ລະບຽບການຕ່າງໆ.',
                'translations' => [
                    'en' => ['name' => 'Announcements & Laws', 'description' => 'Official notices, decrees, decisions, and regulations.'],
                    'zh' => ['name' => '公告与法规', 'description' => '官方公告、法令、决议与规章制度。'],
                    'vi' => ['name' => 'Thông báo & Văn bản', 'description' => 'Thông báo chính thức, nghị định, quyết định và quy định.'],
                ],
                'color' => '#B45309',
                'sort_order' => 4,
                'is_active' => true,
            ],
        );

        $digital = Category::query()->updateOrCreate(
            ['slug' => 'digital-technology'],
            [
                'name' => 'ເຕັກໂນໂລຊີ ແລະ ດິຈິຕອນ',
                'description' => 'ການຫັນເປັນດິຈິຕອນ, ລັດຖະບານອີເລັກໂຕຣນິກ ແລະ ນະວັດຕະກຳ.',
                'translations' => [
                    'en' => ['name' => 'Digital & Technology', 'description' => 'Digital transformation, e-government, and innovation.'],
                    'zh' => ['name' => '科技与数字', 'description' => '数字化转型、电子政务与科技创新。'],
                    'vi' => ['name' => 'Công nghệ & Chuyển đổi số', 'description' => 'Chuyển đổi số, chính phủ điện tử và đổi mới sáng tạo.'],
                ],
                'color' => '#6D28D9',
                'sort_order' => 5,
                'is_active' => true,
            ],
        );

        $tagSeeds = [
            // Lao tags
            ['slug' => 'government', 'locale' => 'lo', 'name' => 'ລັດຖະບານ'],
            ['slug' => 'economy', 'locale' => 'lo', 'name' => 'ເສດຖະກິດ'],
            ['slug' => 'development', 'locale' => 'lo', 'name' => 'ການພັດທະນາ'],
            ['slug' => 'digital', 'locale' => 'lo', 'name' => 'ດິຈິຕອນ'],
            ['slug' => 'announcement', 'locale' => 'lo', 'name' => 'ແຈ້ງການ'],
            ['slug' => 'asean', 'locale' => 'lo', 'name' => 'ອາຊຽນ'],
            ['slug' => 'education', 'locale' => 'lo', 'name' => 'ການສຶກສາ'],
            ['slug' => 'public-service', 'locale' => 'lo', 'name' => 'ບໍລິການພາກລັດ'],
            // English tags
            ['slug' => 'government-en', 'locale' => 'en', 'name' => 'Government'],
            ['slug' => 'economy-en', 'locale' => 'en', 'name' => 'Economy'],
            ['slug' => 'digital-en', 'locale' => 'en', 'name' => 'Digital'],
            ['slug' => 'asean-en', 'locale' => 'en', 'name' => 'ASEAN'],
            ['slug' => 'public-service-en', 'locale' => 'en', 'name' => 'Public Service'],
            // Chinese tags
            ['slug' => 'government-zh', 'locale' => 'zh', 'name' => '政府'],
            ['slug' => 'digital-zh', 'locale' => 'zh', 'name' => '数字'],
            ['slug' => 'economy-zh', 'locale' => 'zh', 'name' => '经济'],
            // Vietnamese tags
            ['slug' => 'government-vi', 'locale' => 'vi', 'name' => 'Chính phủ'],
            ['slug' => 'digital-vi', 'locale' => 'vi', 'name' => 'Chuyển đổi số'],
            ['slug' => 'public-service-vi', 'locale' => 'vi', 'name' => 'Dịch vụ công'],
        ];

        $tags = collect($tagSeeds)->mapWithKeys(function (array $item) {
            $tag = Tag::query()->updateOrCreate(
                ['slug' => $item['slug']],
                [
                    'locale' => $item['locale'],
                    'name' => $item['name'],
                ],
            );

            return [$item['slug'] => $tag->id];
        });

        $samplePosts = [
            [
                'slug' => 'government-launches-digital-portal-2026',
                'category_id' => $digital->id,
                'title' => 'ລັດຖະບານເປີດຕົວແພລດຟອມຂໍ້ມູນຂ່າວສານດິຈິຕອນແຫ່ງຊາດ ເພື່ອຍົກລະດັບການບໍລິການປະຊາຊົນ',
                'excerpt' => 'ແພລດຟອມໃໝ່ຊ່ວຍໃຫ້ປະຊາຊົນເຂົ້າເຖິງຂ່າວສານທາງການ, ນິຕິກຳ ແລະ ບໍລິການພາກລັດໄດ້ຢ່າງສະດວກ ວ່ອງໄວ ແລະ ໂປ່ງໃສ.',
                'body' => '<p>ໃນຕອນເຊົ້າວັນທີ 14 ທັນວາ 2026, ກະຊວງເຕັກໂນໂລຊີ ແລະ ການສື່ສານ ຮ່ວມກັບ ຫ້ອງວ່າການສຳນັກງານນາຍົກລັດຖະມົນຕີ ໄດ້ຈັດພິທີເປີດຕົວແພລດຟອມຂໍ້ມູນຂ່າວສານດິຈິຕອນແຫ່ງຊາດຢ່າງເປັນທາງການ.</p><p>ແພລດຟອມດັ່ງກ່າວໄດ້ຮັບການພັດທະນາຂຶ້ນເພື່ອເປັນສູນກາງໃນການເຜີຍແຜ່ຂ່າວສານທາງການ, ແຈ້ງການ, ນິຕິກຳ ແລະ ການຕອບຄຳຖາມອັດຕະໂນມັດດ້ວຍລະບົບ AI ໃຫ້ແກ່ປະຊາຊົນ ແລະ ພາກທຸລະກິດ.</p><h3>ຈຸດເດັ່ນຂອງລະບົບໃໝ່</h3><ul><li>ເຂົ້າເຖິງຂໍ້ມູນຂ່າວສານແຍກຕາມໝວດໝູ່ ແລະ ຄົ້ນຫາໄດ້ທັນທີ.</li><li>ຮອງຮັບການໃຊ້ງານທັງໃນຄອມພິວເຕີ ແລະ ໂທລະສັບມືຖື.</li><li>ມີຜູ້ຊ່ວຍ AI ຊ່ວຍຕອບຄຳຖາມພື້ນຖານຕະຫຼອດ 24 ຊົ່ວໂມງ.</li></ul>',
                'status' => 'published',
                'is_featured' => true,
                'published_at' => now()->subHours(2),
                'views' => 1245,
                'tags' => ['government', 'digital', 'public-service'],
            ],
            [
                'slug' => 'cabinet-meeting-economic-plan-2027',
                'category_id' => $politics->id,
                'title' => 'ກອງປະຊຸມລັດຖະບານສະໄໝສາມັນ ປຶກສາຫາລືແຜນພັດທະນາເສດຖະກິດ-ສັງຄົມ ປະຈຳປີ 2027',
                'excerpt' => 'ລັດຖະບານເນັ້ນໜັກການຮັກສາສະຖຽນລະພາບເສດຖະກິດມະຫາພາກ, ການສົ່ງເສີມການຜະລິດພາຍໃນ ແລະ ການປັບປຸງສະພາບແວດລ້ອມການລົງທຶນ.',
                'body' => '<p>ກອງປະຊຸມລັດຖະບານສະໄໝສາມັນໄດ້ໄຂຂຶ້ນພາຍໃຕ້ການເປັນປະທານຂອງທ່ານນາຍົກລັດຖະມົນຕີ ໂດຍມີບັນດາສະມາຊິກລັດຖະບານເຂົ້າຮ່ວມຢ່າງພ້ອມພຽງ.</p><p>ກອງປະຊຸມໄດ້ພິຈາລະນາ ແລະ ຮັບຮອງຫຼາຍວຽກງານສຳຄັນ ໂດຍສະເພາະແມ່ນມາດຕະການຄວບຄຸມອັດຕາເງິນເຟີ້, ການຊຸກຍູ້ການສົ່ງອອກສິນຄ້າກະສິກຳ ແລະ ພະລັງງານສະອາດ.</p>',
                'status' => 'published',
                'is_featured' => true,
                'published_at' => now()->subHours(6),
                'views' => 980,
                'tags' => ['government', 'economy', 'development'],
            ],
            [
                'slug' => 'trade-and-logistics-corridor-growth',
                'category_id' => $economy->id,
                'title' => 'ການຂົນສົ່ງສິນຄ້າຜ່ານແລວທາງເສດຖະກິດ ແລະ ທາງລົດໄຟ ເຕີບໂຕເກີນ 28% ໃນປີນີ້',
                'excerpt' => 'ການເຊື່ອມໂຍງລະບົບໂລຈິສຕິກພາກພື້ນ ໄດ້ຊ່ວຍຫຼຸດຜ່ອນຕົ້ນທຶນການຂົນສົ່ງ ແລະ ເພີ່ມມູນຄ່າການຄ້າຊາຍແດນຢ່າງຕໍ່ເນື່ອງ.',
                'body' => '<p>ຕາມລາຍງານຂອງກະຊວງອຸດສາຫະກຳ ແລະ ການຄ້າ, ປະລິມານການຂົນສົ່ງສິນຄ້າຜ່ານແດນ ແລະ ການສົ່ງອອກຜ່ານລະບົບທາງລົດໄຟໄດ້ເພີ່ມຂຶ້ນຢ່າງໂດດເດັ່ນໃນປີ 2026.</p><p>ພາກລັດ ແລະ ເອກະຊົນກຳລັງສືບຕໍ່ຂະຫຍາຍທ່າບົກ ແລະ ສູນກະຈາຍສິນຄ້າ ເພື່ອຮອງຮັບຄວາມຕ້ອງການຂອງຕະຫຼາດອາຊຽນ ແລະ ຈີນ.</p>',
                'status' => 'published',
                'is_featured' => true,
                'published_at' => now()->subDays(1),
                'views' => 842,
                'tags' => ['economy', 'development', 'asean'],
            ],
            [
                'slug' => 'asean-digital-ministers-summit',
                'category_id' => $international->id,
                'title' => 'ສປປ ລາວ ເຂົ້າຮ່ວມກອງປະຊຸມລັດຖະມົນຕີດິຈິຕອນອາຊຽນ ເພື່ອສ້າງມາດຕະຖານຄວາມປອດໄພໄຊເບີ',
                'excerpt' => 'ບັນດາປະເທດສະມາຊິກອາຊຽນເຫັນດີເພີ່ມທະວີການແລກປ່ຽນຂໍ້ມູນ ແລະ ການຝຶກອົບຮົມບຸກຄະລາກອນດ້ານຄວາມປອດໄພທາງໄຊເບີ.',
                'body' => '<p>ຄະນະຜູ້ແທນ ສປປ ລາວ ໄດ້ເຂົ້າຮ່ວມກອງປະຊຸມລັດຖະມົນຕີດິຈິຕອນອາຊຽນ ພ້ອມທັງສະເໜີແນວທາງການຮ່ວມມືດ້ານການຄຸ້ມຄອງຂໍ້ມູນຂ້າມແດນ ແລະ ການປ້ອງກັນໄພຄຸກຄາມທາງໄຊເບີ.</p>',
                'status' => 'published',
                'is_featured' => false,
                'published_at' => now()->subDays(2),
                'views' => 615,
                'tags' => ['asean', 'digital'],
            ],
            [
                'slug' => 'public-holiday-announcement-new-year',
                'category_id' => $announcements->id,
                'title' => 'ແຈ້ງການກ່ຽວກັບວັນພັກລັດຖະການ ແລະ ການບໍລິການປະຊາຊົນໃນໄລຍະສົ່ງທ້າຍປີເກົ່າ ຕ້ອນຮັບປີໃໝ່',
                'excerpt' => 'ຫ້ອງວ່າການສຳນັກງານນາຍົກລັດຖະມົນຕີ ອອກແຈ້ງການກຳນົດວັນພັກລັດຖະການ ແລະ ການຈັດຕັ້ງປະຈຳການຂອງໜ່ວຍງານບໍລິການສຸກເສີນ.',
                'body' => '<p>ເພື່ອອຳນວຍຄວາມສະດວກໃຫ້ແກ່ພະນັກງານ, ລັດຖະກອນ ແລະ ປະຊາຊົນທົ່ວໄປ ໃນການວາງແຜນການເດີນທາງ ແລະ ການຕິດຕໍ່ວຽກງານ, ທາງການໄດ້ກຳນົດຕາຕະລາງວັນພັກລັດຖະການຢ່າງຊັດເຈນ.</p><p>ສຳລັບໂຮງໝໍ, ໜ່ວຍງານໄຟຟ້າ, ນ້ຳປະປາ ແລະ ເຈົ້າໜ້າທີ່ຮັກສາຄວາມສະຫງົບ ແມ່ນຍັງຄົງປະຈຳການຕະຫຼອດ 24 ຊົ່ວໂມງ.</p>',
                'status' => 'published',
                'is_featured' => true,
                'published_at' => now()->subDays(2)->subHours(5),
                'views' => 1510,
                'tags' => ['announcement', 'public-service'],
            ],
            [
                'slug' => 'national-education-scholarship-program',
                'category_id' => $society->id,
                'title' => 'ກະຊວງສຶກສາທິການ ແລະ ກິລາ ປະກາດໂຄງການທຶນການສຶກສາດ້ານວິທະຍາສາດ ແລະ ໄອທີ ສຳລັບນັກຮຽນດີເດັ່ນ',
                'excerpt' => 'ເປີດຮັບສະໝັກນັກຮຽນມັດທະຍົມປາຍທົ່ວປະເທດ ເພື່ອຮັບທຶນສຶກສາຕໍ່ລະດັບປະລິນຍາຕີໃນສາຂາວິທະຍາສາດ, ວິສະວະກຳ ແລະ ເຕັກໂນໂລຊີ.',
                'body' => '<p>ໂຄງການທຶນການສຶກສາປະຈຳປີ 2027 ມີເປົ້າໝາຍສ້າງບຸກຄະລາກອນຄຸນນະພາບສູງ ເພື່ອຕອບສະໜອງຄວາມຕ້ອງການຂອງຕະຫຼາດແຮງງານຍຸກດິຈິຕອນ.</p><p>ຜູ້ສົນໃຈສາມາດຍື່ນເອກະສານຜ່ານລະບົບອອນລາຍໄດ້ຕັ້ງແຕ່ມື້ນີ້ຈົນເຖິງທ້າຍເດືອນມັງກອນ.</p>',
                'status' => 'published',
                'is_featured' => false,
                'published_at' => now()->subDays(3),
                'views' => 730,
                'tags' => ['education', 'development'],
            ],
            [
                'slug' => 'green-energy-investment-agreement',
                'category_id' => $economy->id,
                'title' => 'ລົງນາມສັນຍາພັດທະນາໂຄງການພະລັງງານແສງຕາເວັນ ແລະ ພະລັງງານລົມ ຂະໜາດ 600 ເມກາວັດ',
                'excerpt' => 'ໂຄງການພະລັງງານສະອາດແຫ່ງໃໝ່ຈະຊ່ວຍສ້າງວຽກເຮັດງານທຳໃຫ້ທ້ອງຖິ່ນ ແລະ ເພີ່ມຄວາມໝັ້ນຄົງທາງພະລັງງານໃນລະດູແລ້ງ.',
                'body' => '<p>ພິທີລົງນາມສັນຍາພັດທະນາໂຄງການພະລັງງານທົດແທນໄດ້ຈັດຂຶ້ນທີ່ນະຄອນຫຼວງວຽງຈັນ ໂດຍຄາດວ່າຈະເລີ່ມກໍ່ສ້າງໃນໄຕມາດທີ 2 ຂອງປີໜ້າ.</p>',
                'status' => 'published',
                'is_featured' => false,
                'published_at' => now()->subDays(4),
                'views' => 490,
                'tags' => ['economy', 'development'],
            ],
            [
                'slug' => 'heritage-festival-luang-prabang',
                'category_id' => $society->id,
                'title' => 'ງານມະຫະກຳວັດທະນະທຳ ແລະ ການທ່ອງທ່ຽວມໍລະດົກໂລກ ດຶງດູດນັກທ່ອງທ່ຽວຫຼາຍກວ່າ 150,000 ຄົນ',
                'excerpt' => 'ກິດຈະກຳວາງສະແດງຫັດຖະກຳພື້ນເມືອງ, ອາຫານລາວ ແລະ ການສະແດງສິລະປະ ໄດ້ສ້າງລາຍຮັບໃຫ້ຊຸມຊົນທ້ອງຖິ່ນຢ່າງຫຼວງຫຼາຍ.',
                'body' => '<p>ງານມະຫະກຳວັດທະນະທຳປະຈຳປີໄດ້ຈັດຂຶ້ນຢ່າງຄຶກຄື້ນ ໂດຍມີການເຂົ້າຮ່ວມຂອງນັກທ່ອງທ່ຽວທັງພາຍໃນ ແລະ ຕ່າງປະເທດ.</p>',
                'status' => 'published',
                'is_featured' => false,
                'published_at' => now()->subDays(5),
                'views' => 560,
                'tags' => ['development'],
            ],
            [
                'slug' => 'draft-upcoming-tax-modernization',
                'category_id' => $announcements->id,
                'title' => 'ຮ່າງແຈ້ງການປັບປຸງລະບົບການແຈ້ງພາສີອອນລາຍ ສຳລັບວິສາຫະກິດຂະໜາດນ້ອຍ ແລະ ກາງ',
                'excerpt' => 'ບົດຄວາມສະບັບຮ່າງເພື່ອກວດກາຂໍ້ມູນກ່ອນເຜີຍແຜ່ຢ່າງເປັນທາງການ.',
                'body' => '<p>ເນື້ອໃນສະບັບຮ່າງສຳລັບການປັບປຸງລະບົບແຈ້ງພາສີອອນລາຍ.</p>',
                'status' => 'draft',
                'is_featured' => false,
                'published_at' => null,
                'views' => 0,
                'tags' => ['announcement', 'digital'],
            ],
            [
                'slug' => 'lao-digital-portal-launch-en',
                'locale' => 'en',
                'category_id' => $digital->id,
                'title' => 'National Digital Information Portal Launched to Modernize Public Services',
                'body' => '<p>The National Digital Information Portal has officially launched, offering citizens and investors transparent access to official news, announcements, and public service documents in multiple languages.</p><p>The platform features categorized news, downloadable PDF decrees, event photo galleries, and a 24/7 AI assistant.</p>',
                'status' => 'published',
                'is_featured' => true,
                'published_at' => now()->subHours(3),
                'views' => 420,
                'tags' => ['government-en', 'digital-en', 'public-service-en'],
            ],
            [
                'slug' => 'regional-trade-corridor-growth-en',
                'locale' => 'en',
                'category_id' => $economy->id,
                'title' => 'Cross-Border Rail and Logistics Corridor Records Over 28% Freight Growth',
                'body' => '<p>Freight transport volume along the regional economic and railway corridor has increased significantly in 2026, lowering logistics costs and strengthening ASEAN trade connectivity.</p>',
                'status' => 'published',
                'is_featured' => false,
                'published_at' => now()->subDay(),
                'views' => 310,
                'tags' => ['economy-en', 'asean-en'],
            ],
            [
                'slug' => 'lao-digital-portal-launch-zh',
                'locale' => 'zh',
                'category_id' => $digital->id,
                'title' => '国家数字信息门户正式上线，全面提升公共服务效率',
                'body' => '<p>国家数字信息门户平台已正式启用，为公众和企业提供透明、及时的官方新闻、法规公告及多语种信息服务。</p><p>该平台支持分类浏览、PDF文件下载、活动图集展示及全天候AI智能助手咨询。</p>',
                'status' => 'published',
                'is_featured' => true,
                'published_at' => now()->subHours(4),
                'views' => 380,
                'tags' => ['government-zh', 'digital-zh'],
            ],
            [
                'slug' => 'lao-digital-portal-launch-vi',
                'locale' => 'vi',
                'category_id' => $digital->id,
                'title' => 'Chính thức ra mắt Cổng thông tin số quốc gia nâng cao dịch vụ công',
                'body' => '<p>Cổng thông tin số quốc gia đã chính thức đi vào hoạt động, giúp người dân và doanh nghiệp tiếp cận tin tức chính thức, thông báo và văn bản pháp quy một cách nhanh chóng, minh bạch.</p><p>Hệ thống hỗ trợ đa ngôn ngữ, tải xuống tài liệu PDF, thư viện hình ảnh hoạt động và trợ lý AI 24/7.</p>',
                'status' => 'published',
                'is_featured' => true,
                'published_at' => now()->subHours(5),
                'views' => 295,
                'tags' => ['government-vi', 'digital-vi', 'public-service-vi'],
            ],
        ];

        foreach ($samplePosts as $item) {
            $postTags = $item['tags'];
            unset($item['tags']);

            $post = Post::query()->updateOrCreate(
                ['slug' => $item['slug']],
                [
                    'locale' => 'lo',
                    ...$item,
                    'user_id' => $admin->id,
                ],
            );

            $post->tags()->sync(
                collect($postTags)->map(fn (string $slug) => $tags[$slug])->filter()->all()
            );
        }

        $menuSeeds = [
            ['location' => 'header', 'title' => 'ໜ້າຫຼັກ', 'type' => 'custom', 'url' => '/', 'target_id' => null, 'parent_title' => null, 'sort_order' => 1, 'en' => 'Home', 'zh' => '首页', 'vi' => 'Trang chủ'],
            ['location' => 'header', 'title' => 'ຂ່າວພາຍໃນ', 'type' => 'category', 'url' => null, 'target_id' => $domestic->id, 'parent_title' => null, 'sort_order' => 2, 'en' => 'Domestic', 'zh' => '国内新闻', 'vi' => 'Trong nước'],
            ['location' => 'header', 'title' => 'ການເມືອງ-ການປົກຄອງ', 'type' => 'category', 'url' => null, 'target_id' => $politics->id, 'parent_title' => 'ຂ່າວພາຍໃນ', 'sort_order' => 1, 'en' => 'Politics & Governance', 'zh' => '政治与治理', 'vi' => 'Chính trị - Quản trị'],
            ['location' => 'header', 'title' => 'ເສດຖະກິດ-ການຄ້າ', 'type' => 'category', 'url' => null, 'target_id' => $economy->id, 'parent_title' => 'ຂ່າວພາຍໃນ', 'sort_order' => 2, 'en' => 'Economy & Trade', 'zh' => '经济与贸易', 'vi' => 'Kinh tế - Thương mại'],
            ['location' => 'header', 'title' => 'ຂ່າວຕ່າງປະເທດ', 'type' => 'category', 'url' => null, 'target_id' => $international->id, 'parent_title' => null, 'sort_order' => 3, 'en' => 'International', 'zh' => '国际新闻', 'vi' => 'Quốc tế'],
            ['location' => 'header', 'title' => 'ວັດທະນະທຳ-ສັງຄົມ', 'type' => 'category', 'url' => null, 'target_id' => $society->id, 'parent_title' => null, 'sort_order' => 4, 'en' => 'Culture & Society', 'zh' => '文化社会', 'vi' => 'Văn hóa - Xã hội'],
            ['location' => 'header', 'title' => 'ແຈ້ງການ-ນິຕິກຳ', 'type' => 'category', 'url' => null, 'target_id' => $announcements->id, 'parent_title' => null, 'sort_order' => 5, 'en' => 'Announcements', 'zh' => '公告法规', 'vi' => 'Thông báo'],
            ['location' => 'header', 'title' => 'ເຕັກໂນໂລຊີ', 'type' => 'category', 'url' => null, 'target_id' => $digital->id, 'parent_title' => null, 'sort_order' => 6, 'en' => 'Technology', 'zh' => '科技数字', 'vi' => 'Công nghệ'],
            ['location' => 'footer', 'title' => 'ໜ້າຫຼັກ', 'type' => 'custom', 'url' => '/', 'target_id' => null, 'parent_title' => null, 'sort_order' => 1, 'en' => 'Home', 'zh' => '首页', 'vi' => 'Trang chủ'],
            ['location' => 'footer', 'title' => 'ແຈ້ງການ ແລະ ນິຕິກຳ', 'type' => 'category', 'url' => null, 'target_id' => $announcements->id, 'parent_title' => null, 'sort_order' => 2, 'en' => 'Announcements & Laws', 'zh' => '公告与法规', 'vi' => 'Thông báo & Văn bản'],
            ['location' => 'footer', 'title' => 'ຄົ້ນຫາຂ່າວສານ', 'type' => 'custom', 'url' => '/search', 'target_id' => null, 'parent_title' => null, 'sort_order' => 3, 'en' => 'Search News', 'zh' => '搜索新闻', 'vi' => 'Tìm kiếm tin tức'],
        ];

        $createdMenus = [];
        foreach ($menuSeeds as $seed) {
            $parentId = $seed['parent_title'] ? ($createdMenus[$seed['location'].':'.$seed['parent_title']] ?? null) : null;
            $menu = Menu::query()->updateOrCreate(
                ['location' => $seed['location'], 'title' => $seed['title']],
                [
                    'parent_id' => $parentId,
                    'type' => $seed['type'],
                    'url' => $seed['url'],
                    'target_id' => $seed['target_id'],
                    'sort_order' => $seed['sort_order'],
                    'is_active' => true,
                    'translations' => [
                        'en' => ['title' => $seed['en']],
                        'zh' => ['title' => $seed['zh']],
                        'vi' => ['title' => $seed['vi']],
                    ],
                ],
            );
            $createdMenus[$seed['location'].':'.$seed['title']] = $menu->id;
        }

        $widgetSeeds = [
            [
                'location' => 'sidebar',
                'title' => 'ຂ່າວລ່າສຸດ',
                'type' => 'latest_posts',
                'content' => null,
                'sort_order' => 1,
                'settings' => ['limit' => 5],
                'translations' => [
                    'en' => ['title' => 'Latest News', 'content' => null],
                    'zh' => ['title' => '最新动态', 'content' => null],
                    'vi' => ['title' => 'Tin mới nhất', 'content' => null],
                ],
            ],
            [
                'location' => 'sidebar',
                'title' => 'ໝວດໝູ່ຂ່າວສານ',
                'type' => 'categories',
                'content' => null,
                'sort_order' => 2,
                'settings' => ['limit' => 8],
                'translations' => [
                    'en' => ['title' => 'Categories', 'content' => null],
                    'zh' => ['title' => '新闻分类', 'content' => null],
                    'vi' => ['title' => 'Chuyên mục', 'content' => null],
                ],
            ],
            [
                'location' => 'sidebar',
                'title' => 'ແທັກຍອດນິຍົມ',
                'type' => 'tags',
                'content' => null,
                'sort_order' => 3,
                'settings' => ['limit' => 12],
                'translations' => [
                    'en' => ['title' => 'Popular Tags', 'content' => null],
                    'zh' => ['title' => '热门标签', 'content' => null],
                    'vi' => ['title' => 'Thẻ phổ biến', 'content' => null],
                ],
            ],
            [
                'location' => 'sidebar',
                'title' => 'ສາຍດ່ວນບໍລິການປະຊາຊົນ',
                'type' => 'html',
                'content' => '<p class="text-sm leading-relaxed">ຕິດຕໍ່ສອບຖາມຂໍ້ມູນຂ່າວສານ ແລະ ບໍລິການພາກລັດ ໄດ້ໃນໂມງລັດຖະການ (ຈັນ–ສຸກ 08:00–16:00).</p><p class="mt-2 text-lg font-bold text-primary">ໂທ: 1516 / +856 21 212 000</p>',
                'sort_order' => 4,
                'settings' => ['limit' => 5],
                'translations' => [
                    'en' => [
                        'title' => 'Public Service Hotline',
                        'content' => '<p class="text-sm leading-relaxed">Contact us for official information and public services during office hours (Mon–Fri, 08:00–16:00).</p><p class="mt-2 text-lg font-bold text-primary">Tel: 1516 / +856 21 212 000</p>',
                    ],
                    'zh' => [
                        'title' => '公共服务热线',
                        'content' => '<p class="text-sm leading-relaxed">办公时间（周一至周五 08:00–16:00）欢迎致电咨询官方信息与公共服务。</p><p class="mt-2 text-lg font-bold text-primary">电话: 1516 / +856 21 212 000</p>',
                    ],
                    'vi' => [
                        'title' => 'Đường dây nóng dịch vụ công',
                        'content' => '<p class="text-sm leading-relaxed">Liên hệ hỏi đáp thông tin chính thức và dịch vụ công trong giờ hành chính (Thứ 2–Thứ 6, 08:00–16:00).</p><p class="mt-2 text-lg font-bold text-primary">ĐT: 1516 / +856 21 212 000</p>',
                    ],
                ],
            ],
            [
                'location' => 'footer',
                'title' => 'ຂ່າວສານແນະນຳ',
                'type' => 'latest_posts',
                'content' => null,
                'sort_order' => 1,
                'settings' => ['limit' => 3],
                'translations' => [
                    'en' => ['title' => 'Featured Updates', 'content' => null],
                    'zh' => ['title' => '推荐阅读', 'content' => null],
                    'vi' => ['title' => 'Tin tiêu điểm', 'content' => null],
                ],
            ],
        ];

        foreach ($widgetSeeds as $seed) {
            Widget::query()->updateOrCreate(
                ['location' => $seed['location'], 'title' => $seed['title']],
                [
                    'type' => $seed['type'],
                    'content' => $seed['content'],
                    'sort_order' => $seed['sort_order'],
                    'is_active' => true,
                    'settings' => $seed['settings'],
                    'translations' => $seed['translations'],
                ],
            );
        }

        SiteData::flushCache();
    }
}
