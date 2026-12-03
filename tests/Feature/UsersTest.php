<?php

use App\Models\User;
use Database\Seeders\InventoryAccessSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

beforeEach(function () {
    $this->seed(InventoryAccessSeeder::class);
    $this->admin = User::factory()->create(['role_id' => DB::table('roles')->where('name', 'Admin')->value('id')]);
    $this->payload = ['name' => 'Akun uji', 'email' => 'akun@example.test',
        'role_id' => DB::table('roles')->where('name', 'Staff')->value('id'), 'password' => 'OnlyForTests123!'];
});

test('admin creates updates resets password and deletes another account', function () {
    $this->actingAs($this->admin)->post(route('users.store'), $this->payload)->assertRedirect(route('users.index'));
    $account = DB::table('users')->where('email', $this->payload['email'])->first();
    expect(Hash::check($this->payload['password'], $account->password))->toBeTrue();
    $oldHash = $account->password;
    $this->put(route('users.update', $account->id), array_replace($this->payload, ['password' => '', 'name' => 'Diubah']))
        ->assertSessionHasNoErrors();
    expect(DB::table('users')->where('id', $account->id)->value('password'))->toBe($oldHash);
    DB::table('users')->where('id', $account->id)->update(['remember_token' => 'old-token']);
    $this->put(route('users.update', $account->id), array_replace($this->payload, ['password' => 'Replacement123!']))
        ->assertSessionHasNoErrors();
    $fresh = DB::table('users')->where('id', $account->id)->first();
    expect(Hash::check('Replacement123!', $fresh->password))->toBeTrue();
    expect(Hash::check($this->payload['password'], $fresh->password))->toBeFalse();
    expect($fresh->remember_token)->toBeNull();
    $this->delete(route('users.destroy', $account->id))->assertRedirect(route('users.index'));
    $this->assertDatabaseMissing('users', ['id' => $account->id]);
});

test('email uniqueness ignores current record but rejects other accounts', function () {
    $this->actingAs($this->admin)->post(route('users.store'), $this->payload)->assertSessionHasNoErrors();
    $id = DB::table('users')->where('email', $this->payload['email'])->value('id');
    $this->post(route('users.store'), array_replace($this->payload, ['email' => strtoupper($this->payload['email'])]))->assertSessionHasErrors('email');
    $this->put(route('users.update', $id), array_replace($this->payload, ['password' => '']))->assertSessionHasNoErrors();
    $this->put(route('users.update', $id), array_replace($this->payload, ['email' => $this->admin->email]))->assertSessionHasErrors('email');
});

test('invalid user fields fail create and update without changing data', function (string $field, mixed $value) {
    $target = User::factory()->create();
    $before = DB::table('users')->where('id', $target->id)->first();
    $input = array_replace($this->payload, [$field => $value]);
    $this->actingAs($this->admin)->post(route('users.store'), $input)->assertSessionHasErrors($field);
    $this->put(route('users.update', $target->id), $input)->assertSessionHasErrors($field);
    $this->assertDatabaseCount('users', 2);
    $this->assertDatabaseHas('users', ['id' => $target->id, 'name' => $before->name, 'email' => $before->email, 'password' => $before->password]);
})->with([
    ['name', ''], ['name', str_repeat('x', 101)], ['email', 'bad'], ['email', str_repeat('a', 140).'@example.test'],
    ['role_id', null], ['role_id', 999999], ['role_id', ['invalid']],
    ['password', 'short'], ['password', str_repeat('x', 73)], ['password', str_repeat('界', 30)],
]);

test('create requires password and validation never flashes it', function () {
    $this->actingAs($this->admin)->post(route('users.store'), array_replace($this->payload, ['password' => '']))->assertSessionHasErrors('password');
    $this->post(route('users.store'), array_replace($this->payload, ['email' => 'bad']))->assertSessionHasErrors('email');
    expect(session()->getOldInput('password'))->toBeNull();
});

test('user pages escape identities and never render passwords', function () {
    $target = User::factory()->create(['name' => '<script>alert(1)</script>']);
    $this->actingAs($this->admin)->get(route('users.index'))->assertOk()
        ->assertSee(e($target->name), false)->assertDontSee($target->name, false)->assertDontSee($target->password, false);
    $this->get(route('users.create'))->assertOk()->assertSeeText('Admin')->assertSeeText('Staff')->assertSeeText('Manager');
    $this->get(route('users.edit', $target->id))->assertOk()->assertDontSee($target->password, false)
        ->assertDontSee('value="'.$this->payload['password'].'"', false);
});

test('self deletion is blocked in backend and hidden in list', function () {
    $this->actingAs($this->admin)->delete(route('users.destroy', $this->admin->id))
        ->assertRedirect(route('users.index'))->assertSessionHasErrors('user');
    $this->assertDatabaseHas('users', ['id' => $this->admin->id]);

    $this->get(route('users.index'))->assertSeeText('Akun Anda')
        ->assertDontSee('action="'.route('users.destroy', $this->admin->id).'"', false);
});

test('missing user endpoints return not found', function () {
    $this->actingAs($this->admin)->get(route('users.edit', 999999))->assertNotFound();
    $this->put(route('users.update', 999999), $this->payload)->assertNotFound();
    $this->delete(route('users.destroy', 999999))->assertNotFound();
});

test('guests cannot access user endpoints', function () {
    $target = User::factory()->create();

    $this->get(route('users.index'))->assertRedirect(route('login'));
    $this->get(route('users.create'))->assertRedirect(route('login'));
    $this->get(route('users.edit', $target->id))->assertRedirect(route('login'));
    $this->post(route('users.store'), $this->payload)->assertRedirect(route('login'));
    $this->put(route('users.update', $target->id), $this->payload)->assertRedirect(route('login'));
    $this->delete(route('users.destroy', $target->id))->assertRedirect(route('login'));
    $this->assertDatabaseCount('users', 2);
});

test('staff and manager cannot access user management endpoints', function (string $role) {
    $target = User::factory()->create();
    $actor = User::factory()->create(['role_id' => DB::table('roles')->where('name', $role)->value('id')]);

    $this->actingAs($actor)->get(route('users.index'))->assertForbidden();
    $this->get(route('users.create'))->assertForbidden();
    $this->get(route('users.edit', $target->id))->assertForbidden();
    $this->post(route('users.store'), $this->payload)->assertForbidden();
    $this->put(route('users.update', $target->id), $this->payload)->assertForbidden();
    $this->delete(route('users.destroy', $target->id))->assertForbidden();
    $this->assertDatabaseCount('users', 3);
    $this->assertDatabaseHas('users', ['id' => $target->id, 'email' => $target->email]);
})->with(['Staff', 'Manager']);

test('user permissions remain independent and revocation takes effect', function () {
    $target = User::factory()->create();
    $view = DB::table('permissions')->where('key', 'users.view')->value('id');
    DB::table('role_permissions')->where('role_id', $this->admin->role_id)->where('permission_id', $view)->delete();
    $this->actingAs($this->admin)->get(route('users.index'))->assertForbidden();

    $this->post(route('users.store'), $this->payload)->assertRedirect(route('users.create'));
    $this->put(route('users.update', $target->id), array_replace($this->payload, ['email' => 'other@example.test', 'password' => '']))
        ->assertRedirect(route('users.edit', $target->id));
    $this->delete(route('users.destroy', $this->admin->id))->assertUnprocessable()
        ->assertJson(['message' => 'Akun yang sedang digunakan tidak dapat dihapus.']);
    $this->delete(route('users.destroy', $target->id))->assertNoContent();
    $this->assertDatabaseMissing('users', ['id' => $target->id]);

    $create = DB::table('permissions')->where('key', 'users.create')->value('id');
    DB::table('role_permissions')->where('role_id', $this->admin->role_id)->where('permission_id', $create)->delete();
    $this->post(route('users.store'), array_replace($this->payload, ['email' => 'denied@example.test']))->assertForbidden();
    $this->assertDatabaseMissing('users', ['email' => 'denied@example.test']);
});

test('created account can login and reset replaces old credentials', function () {
    $this->actingAs($this->admin)->post(route('users.store'), $this->payload)->assertSessionHasNoErrors();
    $id = DB::table('users')->where('email', $this->payload['email'])->value('id');
    $this->post(route('logout'))->assertRedirect(route('login'));
    $this->post(route('login.store'), ['email' => $this->payload['email'], 'password' => $this->payload['password']])
        ->assertRedirect(route('dashboard'));
    $this->assertAuthenticatedAs(User::findOrFail($id));

    $this->post(route('logout'));
    $this->actingAs($this->admin)->put(route('users.update', $id), array_replace($this->payload, ['password' => 'Replacement123!']))
        ->assertSessionHasNoErrors();
    $this->post(route('logout'));
    $this->post(route('login.store'), ['email' => $this->payload['email'], 'password' => $this->payload['password']])
        ->assertSessionHasErrors();
    $this->assertGuest();
    $this->post(route('login.store'), ['email' => $this->payload['email'], 'password' => 'Replacement123!'])
        ->assertRedirect(route('dashboard'));
    $this->assertAuthenticatedAs(User::findOrFail($id));
});

test('self role or password change ends current session', function (bool $changeRole) {
    $input = ['name' => $this->admin->name, 'email' => $this->admin->email,
        'role_id' => $changeRole ? $this->payload['role_id'] : $this->admin->role_id,
        'password' => $changeRole ? '' : 'NewSelfPassword123!'];

    $this->actingAs($this->admin)->put(route('users.update', $this->admin->id), $input)->assertRedirect(route('login'));
    $this->assertGuest();
    $this->get(route('dashboard'))->assertRedirect(route('login'));
})->with([true, false]);

test('user list paginates and request cannot overwrite technical fields', function () {
    User::factory()->count(15)->create();
    $this->actingAs($this->admin)->get(route('users.index'))->assertOk()
        ->assertViewHas('users', fn ($rows): bool => $rows->count() === 10 && $rows->total() === 16);

    $this->get(route('users.index', ['page' => 2]))->assertOk()
        ->assertViewHas('users', fn ($rows): bool => $rows->count() === 6);

    $this->post(route('users.store'), $this->payload + ['id' => 999999, 'remember_token' => 'injected'])->assertSessionHasNoErrors();
    $this->assertDatabaseMissing('users', ['id' => 999999]);
    $this->assertDatabaseHas('users', ['email' => $this->payload['email'], 'remember_token' => null]);
});
