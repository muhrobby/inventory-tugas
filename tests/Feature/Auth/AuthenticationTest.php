<?php

use App\Models\User;
use Illuminate\Support\Facades\RateLimiter;

beforeEach(function () {
    app()->setLocale('id');
});

test('login screen can be rendered', function () {
    $response = $this->get(route('login'));

    $response->assertOk()
        ->assertSee('Masuk')
        ->assertDontSee('<flux:', false)
        ->assertSee('name="email"', false);
});

test('users can authenticate using the login screen', function () {
    $user = User::factory()->create();

    $response = $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticated();
});

test('users can not authenticate with invalid password', function () {
    $user = User::factory()->create();

    $response = $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'wrong-password',
    ]);

    $response->assertSessionHasErrorsIn('email');

    $this->assertGuest();
});

test('users can logout', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->withSession(['private-marker' => 'old']);

    $this->post(route('logout'))
        ->assertRedirect(route('login'))
        ->assertSessionMissing('private-marker');

    $this->assertGuest();
});

test('login rejects missing fields in Indonesian', function () {
    $this->post(route('login.store'), [])->assertSessionHasErrors([
        'email' => 'Email wajib diisi.', 'password' => 'Password wajib diisi.',
    ]);
    $this->assertGuest();
});

test('unknown email and wrong password share a generic error', function () {
    $user = User::factory()->create();

    foreach ([$user->email, 'missing@inventory.test'] as $email) {
        $this->post(route('login.store'), ['email' => $email, 'password' => 'incorrect'])
            ->assertSessionHasErrors(['email' => 'Email atau password tidak sesuai.']);
    }

    $this->assertGuest();
});

test('login rate limit rejects the sixth failed attempt', function () {
    $email = 'throttle@inventory.test';
    RateLimiter::clear($email.'|'.$this->app['request']->ip());

    for ($attempt = 0; $attempt < 5; $attempt++) {
        $this->post(route('login.store'), ['email' => $email, 'password' => 'incorrect']);
    }

    $this->post(route('login.store'), ['email' => $email, 'password' => 'incorrect'])->assertTooManyRequests();

    $this->assertGuest();
    RateLimiter::clear($email.'|'.$this->app['request']->ip());
});

test('logout invalidates session data and dashboard becomes inaccessible', function () {
    $user = User::factory()->create();
    $this->actingAs($user)->withSession(['private-marker' => 'old']);

    $this->post(route('logout'))->assertRedirect(route('login'))->assertSessionMissing('private-marker');

    $this->assertGuest();
    $this->get(route('dashboard'))->assertRedirect(route('login'));
});

test('logout only accepts post requests', function () {
    $this->actingAs(User::factory()->create());

    $this->get('/logout')->assertMethodNotAllowed();

    $this->assertAuthenticated();
});

test('malformed login email is rejected without leaking account details', function () {
    $this->post(route('login.store'), ['email' => 'not-an-email', 'password' => 'incorrect'])
        ->assertSessionHasErrors(['email' => 'Email atau password tidak sesuai.']);

    $this->assertGuest();
});

test('self service registration and password reset are unavailable', function () {
    foreach (['/register', '/forgot-password', '/reset-password/example-token'] as $path) {
        $this->get($path)->assertNotFound();
    }

    $this->post('/register', [])->assertNotFound();
    $this->post('/forgot-password', ['email' => 'someone@inventory.test'])->assertNotFound();
    $this->post('/reset-password', [])->assertNotFound();
});

test('starter settings are not reachable in inventory', function () {
    $this->actingAs(User::factory()->create());

    foreach (['/settings', '/settings/profile', '/settings/security', '/settings/appearance'] as $path) {
        $this->get($path)->assertNotFound();
    }
});
