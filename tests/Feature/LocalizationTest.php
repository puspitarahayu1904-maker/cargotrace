<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocalizationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_default_language_is_english(): void
    {
        $this->get('/login')->assertOk()->assertSee('Log in');
    }

    public function test_user_can_switch_to_indonesian_and_back(): void
    {
        $this->get('/lang/id')->assertRedirect();
        $this->get('/login')->assertSee('Masuk')->assertDontSee('Log in');

        $this->get('/lang/en')->assertRedirect();
        $this->get('/login')->assertSee('Log in');
    }

    public function test_unsupported_language_is_rejected(): void
    {
        $this->get('/lang/xx')->assertNotFound();
    }

    public function test_validation_messages_follow_the_selected_language(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        // Indonesian: ":attribute wajib diisi." with the attribute translated to "nama"
        $this->actingAs($admin)->withSession(['locale' => 'id'])->post('/admin/carriers', [])
            ->assertSessionHasErrors(['name' => 'nama wajib diisi.']);

        // English: whatever the framework's English message is for this Laravel version
        $this->actingAs($admin)->withSession(['locale' => 'en'])->post('/admin/carriers', [])
            ->assertSessionHasErrors(['name' => __('validation.required', ['attribute' => 'name'])]);
    }

    public function test_dashboard_is_translated_for_logged_in_user(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->withSession(['locale' => 'id'])->get('/dashboard')
            ->assertOk()->assertSee('Peta armada langsung')->assertSee('Pengaturan');
    }
}
