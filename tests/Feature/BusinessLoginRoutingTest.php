<?php

namespace Tests\Feature;

use App\Livewire\Signup;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use Tests\TestCase;

class BusinessLoginRoutingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.tenant_domain' => 'wifi.test', 'app.url' => 'http://wifi.test']);
    }

    public function test_main_domain_asks_for_the_business_and_sends_you_to_its_login(): void
    {
        $cafe = Tenant::create(['name' => 'Cafe', 'slug' => 'cafe']);
        User::factory()->create(['tenant_id' => $cafe->id, 'email' => 'cafe@example.test']);

        $this->get('http://wifi.test/login')->assertOk()->assertSee('Business address')->assertDontSee('Forgot your password');

        foreach (['cafe', ' Cafe ', 'cafe.wifi.test', 'https://cafe.wifi.test/portal'] as $typed) {
            $this->post('http://wifi.test/login/find', ['business' => $typed])->assertRedirect('http://cafe.wifi.test/login');
        }
        $this->post('http://wifi.test/login/find', ['business' => 'nope'])->assertSessionHasErrors('business');

        // No password sign-in on the main domain any more.
        $this->post('http://wifi.test/login', ['email' => 'cafe@example.test', 'password' => 'password'])->assertRedirect(route('login'));
        $this->assertGuest();

        $this->get('http://cafe.wifi.test/login')->assertOk()->assertSee('Forgot your password');
    }

    public function test_signup_lands_the_owner_signed_in_at_their_own_address_once(): void
    {
        $component = Livewire::test(Signup::class)
            ->set('business', 'Lynx Net')->set('name', 'Asha')->set('email', 'asha@example.test')
            ->set('phone', '0712345678')->set('password', 'secret-pass-123')->set('password_confirmation', 'secret-pass-123')
            ->call('register')->assertHasNoErrors();
        $this->assertGuest(); // not signed in on the main domain

        $user = User::where('email', 'asha@example.test')->sole();
        $link = $component->effects['redirect'];
        $this->assertStringStartsWith("http://{$user->tenant->slug}.wifi.test/welcome/{$user->id}?", $link);

        $this->get($link)->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($user);

        auth()->logout();
        $this->get($link)->assertForbidden(); // single use
    }

    public function test_welcome_link_only_works_at_that_business_and_while_fresh(): void
    {
        $cafe = Tenant::create(['name' => 'Cafe', 'slug' => 'cafe']);
        Tenant::create(['name' => 'Duka', 'slug' => 'duka']);
        $owner = User::factory()->create(['tenant_id' => $cafe->id]);
        $path = URL::temporarySignedRoute('login.welcome', now()->addMinutes(5), ['user' => $owner->id], absolute: false);

        $this->get("http://duka.wifi.test{$path}")->assertForbidden(); // another business's address
        $this->get('http://cafe.wifi.test'.str_replace('signature=', 'signature=x', $path))->assertForbidden(); // tampered

        $this->travel(6)->minutes();
        $this->get("http://cafe.wifi.test{$path}")->assertForbidden(); // expired
        $this->assertGuest();
    }
}
