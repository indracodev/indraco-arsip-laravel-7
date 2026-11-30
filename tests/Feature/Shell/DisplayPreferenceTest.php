<?php

namespace Tests\Feature\Shell;

use App\Models\AppSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Display preferences per account (users.font_size, theme, notification_sound): "Simpan" in
 * Pengaturan Tampilan and the theme toggle post them, the layout renders them on <html> for
 * public/js/prefs.js / sound.js. One user's choice never shows up for another user.
 */
class DisplayPreferenceTest extends TestCase
{
    use RefreshDatabase;

    public function test_saved_preferences_are_rendered_on_the_next_page_for_that_user_only(): void
    {
        $user = User::factory()->create(['role' => 'pic_dept']);
        $other = User::factory()->create(['role' => 'pic_dept']);

        $this->actingAs($user)->postJson('/profile/display', ['font_size' => 23, 'theme' => 'dark', 'notification_sound' => false])
            ->assertOk()->assertJson(['status' => 'success', 'font_size' => 23, 'theme' => 'dark', 'notification_sound' => false]);

        $this->actingAs($user)->get('/archives')->assertOk()
            ->assertSee('data-user-prefs', false)
            ->assertSee('data-user-font-size="23"', false)
            ->assertSee('data-user-theme="dark"', false)
            ->assertSee('data-user-sound="0"', false);
        $this->actingAs($other)->get('/archives')->assertOk()
            ->assertSee('data-user-prefs', false)
            ->assertDontSee('data-user-font-size', false)
            ->assertDontSee('data-user-theme', false)
            ->assertDontSee('data-user-sound', false);
    }

    public function test_only_the_fields_sent_are_changed(): void
    {
        $user = User::factory()->create(['role' => 'admin', 'font_size' => 19]);

        $this->actingAs($user)->postJson('/profile/display', ['theme' => 'system'])->assertOk();

        $this->assertSame([19, 'system', null], [$user->fresh()?->font_size, $user->fresh()?->theme, $user->fresh()?->notification_sound]);
    }

    public function test_invalid_or_empty_preferences_are_rejected(): void
    {
        $user = User::factory()->create(['role' => 'admin']);

        foreach ([['font_size' => 9], ['font_size' => 27], ['font_size' => 'besar'], ['theme' => 'blue'], ['notification_sound' => 'mungkin']] as $invalid) {
            $this->actingAs($user)->postJson('/profile/display', $invalid)->assertUnprocessable();
        }
        $this->actingAs($user)->postJson('/profile/display', [])->assertUnprocessable();
        $this->actingAs($user)->postJson('/profile/display', ['font_size' => 10])->assertOk();
        $this->actingAs($user)->postJson('/profile/display', ['font_size' => 26])->assertOk();
        $this->assertSame(26, $user->fresh()?->font_size);
    }

    public function test_guest_cannot_save_and_the_login_page_has_no_account_preferences(): void
    {
        $this->post('/profile/display', ['font_size' => 20])->assertRedirect('/login');
        $this->get('/login')->assertOk()->assertDontSee('data-user-prefs', false)->assertDontSee('data-user-font-size', false);
    }

    public function test_logged_in_pages_never_use_preferences_kept_in_the_browser(): void
    {
        $prefs = (string) file_get_contents(public_path('js/prefs.js'));
        $app = (string) file_get_contents(public_path('js/app.js'));
        $sound = (string) file_get_contents(public_path('js/sound.js'));

        $this->assertStringContainsString("hasAttribute('data-user-prefs')", $prefs);
        $this->assertStringNotContainsString("getItem('app_font_size')", $prefs);
        $this->assertStringNotContainsString("getItem('dms_theme')", $prefs);
        // app.js keeps only the desktop client's last page in localStorage, no display preference.
        $this->assertStringNotContainsString('app_font_size', $app);
        $this->assertStringNotContainsString('dms_theme', $app);
        $this->assertStringNotContainsString('localStorage', $sound);
        $this->assertStringContainsString("'/profile/display'", $prefs);
        // The login page follows the last user's theme on this PC; only pages without login read it.
        $this->assertStringContainsString('if (account) { prefs.rememberForLogin(prefs.theme); }', $prefs);
        $this->assertSame(1, substr_count($prefs, "getItem('dms_login_theme')"));
    }

    public function test_default_font_size_is_always_14px_regardless_of_legacy_app_setting(): void
    {
        AppSetting::query()->updateOrCreate(['key' => 'app_font_size'], ['value' => '17px']);

        $this->get('/login')->assertOk()->assertSee('data-font-size="14px"', false);
        $this->actingAs(User::factory()->create(['role' => 'pic_dept']))
            ->get('/archives')->assertOk()
            ->assertSee('data-font-size="14px"', false)
            ->assertDontSee('data-user-font-size', false);
    }
}
