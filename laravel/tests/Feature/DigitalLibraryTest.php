<?php

namespace Tests\Feature;

use App\Enums\CategoryType;
use App\Enums\Feature;
use App\Enums\Permission;
use App\Models\AccessPlan;
use App\Models\Activity;
use App\Models\Category;
use App\Models\Design;
use App\Models\DigitalTitle;
use App\Models\Order;
use App\Models\User;
use App\Services\Library;
use App\Services\Orders;
use App\Support\Settings;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class DigitalLibraryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Mail::fake();
        app(Settings::class)->set(Feature::DigitalLibrary->settingKey(), 'live');
    }

    /** With a small picture for every page. */
    private function title(array $state = []): DigitalTitle
    {
        $title = DigitalTitle::factory()->create($state);
        ob_start();
        imagewebp(imagecreatetruecolor(300, 400));
        $picture = ob_get_clean();

        foreach (range(1, $title->pages_ready) as $page) {
            Storage::disk('local')->put($title->pagePath($page), $picture);
        }
        Storage::disk('local')->put($title->coverPath(), $picture);

        return $title;
    }

    private function buyer(Model $item): User
    {
        $user = User::factory()->create();
        app(Orders::class)->add($user, $item, 0, 12, false, null, null, null, 'Test', User::factory()->admin()->create());

        return $user;
    }

    private function collection(string $name, ?Category $parent = null): Category
    {
        return Category::create(['type' => CategoryType::Title, 'name' => $name, 'parent_id' => $parent?->id]);
    }

    public function test_visitors_read_only_the_preview_pages(): void
    {
        $title = $this->title(['preview_pages' => '1-2, 5']);

        $this->get("/read/{$title->slug}")->assertOk()->assertSee('data-pages="[1,2,5]"', false);
        $this->get("/read/{$title->slug}/pages/5")->assertOk()->assertHeader('Content-Type', 'image/webp');
        $this->get("/read/{$title->slug}/pages/3")->assertUnauthorized();
        $this->actingAs(User::factory()->create())->get("/read/{$title->slug}/pages/3")->assertForbidden();
    }

    public function test_a_buyer_reads_every_page_and_nothing_is_stored_by_the_browser(): void
    {
        $title = $this->title();
        $this->actingAs($this->buyer($title));

        $page = $this->get("/read/{$title->slug}/pages/10")->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringContainsString('no-store', $page->headers->get('Cache-Control'));
        $this->assertStringContainsString('private', $page->headers->get('Cache-Control'));
        $this->get("/read/{$title->slug}/pages/11")->assertForbidden();
        $this->get("/read/{$this->title()->slug}/pages/3")->assertForbidden();
    }

    public function test_each_reader_gets_pages_with_their_own_mark(): void
    {
        $title = $this->title();
        $stored = Storage::disk('local')->get($title->pagePath(1));

        $first = $this->actingAs(User::factory()->create())->get("/read/{$title->slug}/pages/1")->getContent();
        $second = $this->actingAs(User::factory()->create())->get("/read/{$title->slug}/pages/1")->getContent();

        $this->assertNotSame($stored, $first);
        $this->assertNotSame($first, $second);
    }

    public function test_access_ends_on_its_last_day(): void
    {
        $title = $this->title();
        $user = $this->buyer($title);

        $this->travelTo($user->accessGrants()->sole()->ends_at->subMinute());
        $this->assertTrue(app(Library::class)->canRead($user, $title));
        $this->travel(2)->minutes();
        $this->assertFalse(app(Library::class)->canRead($user, $title));
        $this->actingAs($user)->get("/read/{$title->slug}/pages/9")->assertForbidden();
    }

    public function test_plans_open_only_what_they_say(): void
    {
        $bridal = $this->collection('Bridal');
        $inBridal = DigitalTitle::factory()->create(['category_id' => $bridal->id]);
        $inPart = DigitalTitle::factory()->create(['category_id' => $this->collection('Polki', $bridal)->id]);
        $other = DigitalTitle::factory()->create();
        $library = app(Library::class);

        $pass = $this->buyer(AccessPlan::factory()->collection($bridal)->create());
        $this->assertSame([true, true, false], [$library->canRead($pass, $inBridal), $library->canRead($pass, $inPart), $library->canRead($pass, $other)]);

        $all = $this->buyer(AccessPlan::factory()->create());
        $this->assertSame([true, true], [$library->canRead($all, $inBridal), $library->canRead($all, $other)]);

        $vault = $this->buyer(AccessPlan::factory()->vault()->create());
        $this->assertSame([false, true, false], [$library->canRead($vault, $other), $library->hasVault($vault), $library->hasVault($all)]);
    }

    /** @return array<string, array{array<string, mixed>}> */
    public static function offTheSite(): array
    {
        return ['hidden' => [['is_active' => false]], 'rights withdrawn' => [['rights_cleared_at' => null]], 'pages not ready' => [['pages_total' => 20]]];
    }

    #[DataProvider('offTheSite')]
    public function test_a_title_off_the_site_is_closed_for_buyers_but_not_for_the_team(array $state): void
    {
        $title = $this->title($state);
        $this->actingAs($this->buyer($title));

        $this->get("/digital/{$title->slug}")->assertNotFound();
        $this->get("/digital/{$title->slug}/cover")->assertNotFound();
        $this->get("/read/{$title->slug}")->assertNotFound();
        $this->get("/read/{$title->slug}/pages/1")->assertForbidden();
        $this->actingAs(User::factory()->staff(Permission::Catalogues)->create())->get("/read/{$title->slug}/pages/3")->assertOk();
    }

    public function test_switching_the_library_off_stops_all_reading(): void
    {
        $title = $this->title();
        $this->actingAs($this->buyer($title));
        app(Settings::class)->set(Feature::DigitalLibrary->settingKey(), 'off');

        $this->get("/read/{$title->slug}/pages/1")->assertNotFound();
        $this->get('/digital')->assertNotFound();
        $this->get('/archive')->assertOk()->assertDontSee('From our archives');
        $this->get('/')->assertOk()->assertDontSee('Digital Catalogues');
    }

    public function test_archives_are_free_for_everyone_and_kept_out_of_the_shop(): void
    {
        $free = $this->title(['title' => 'Old Archive Book', 'is_free' => true, 'price_paise' => 0]);

        $this->get('/archive')->assertOk()->assertSee('Old Archive Book');
        $this->get('/digital')->assertOk()->assertDontSee('Old Archive Book');
        $this->get("/read/{$free->slug}/pages/10")->assertOk();
    }

    public function test_reading_too_fast_is_slowed_down_and_noted_once(): void
    {
        config(['vbc.reader.pages_per_minute' => 2]);
        $title = $this->title();
        $this->actingAs($this->buyer($title));

        foreach ([200, 200, 429] as $status) {
            $this->get("/read/{$title->slug}/pages/1")->assertStatus($status);
        }

        config(['vbc.reader.pages_per_minute' => 100, 'vbc.reader.pages_per_day' => 3]);
        foreach ([200, 429, 429] as $status) {
            $this->get("/read/{$title->slug}/pages/1")->assertStatus($status);
        }
        $this->assertSame(1, Activity::where('description', 'like', 'Unusual reading%')->count());
    }

    public function test_demo_titles_never_reach_visitors_of_the_live_site(): void
    {
        $title = $this->title(['title' => 'Demo Book', 'is_demo' => true]);
        $this->get('/digital')->assertSee('Demo Book');

        $this->app['env'] = 'production';
        $this->get('/digital')->assertDontSee('Demo Book');
        $this->get("/read/{$title->slug}/pages/1")->assertUnauthorized();
    }

    public function test_members_only_designs_need_a_membership(): void
    {
        $design = Design::factory()->approved()->create(['title' => 'Secret Choker', 'is_members_only' => true]);
        $url = $design->url();
        $visitor = User::factory()->create();

        $this->get('/designs')->assertDontSee('Secret Choker')->assertSee('1 more design for members');
        $this->actingAs($visitor)->get($url)->assertNotFound();

        $this->actingAs($this->buyer(AccessPlan::factory()->vault()->create()));
        $this->get('/designs')->assertSee('Secret Choker')->assertDontSee('for members');
        $this->get($url)->assertOk();
    }

    public function test_the_account_shows_titles_and_orders_of_this_customer_only(): void
    {
        $mine = $this->title(['title' => 'My <b>Book</b>']);
        $other = $this->title(['title' => 'Other Book']);
        $this->buyer($other);

        $this->actingAs($this->buyer($mine))->get('/account')->assertOk()
            ->assertSee('My &lt;b&gt;Book&lt;/b&gt;', false)->assertDontSee('My <b>Book</b>', false)->assertDontSee('Other Book')
            ->assertSee(Order::where('item_id', $mine->id)->sole()->code());
    }

    public function test_subscription_shows_plans_when_there_are_any(): void
    {
        $this->get('/subscription')->assertOk()->assertDontSee('Choose a plan');
        AccessPlan::factory()->create(['name' => 'Year Pass']);
        AccessPlan::factory()->create(['name' => 'Hidden Pass', 'is_active' => false]);

        $this->get('/subscription')->assertSee('Year Pass')->assertDontSee('Hidden Pass');
    }
}
