<?php

use App\Models\User;
use Database\Seeders\InventoryAccessSeeder;
use Illuminate\Support\Facades\DB;

beforeEach(function (): void {
    $this->seed(InventoryAccessSeeder::class);
    $this->adminRole = (int) DB::table('roles')->where('name', 'Admin')->value('id');
    $this->staffRole = (int) DB::table('roles')->where('name', 'Staff')->value('id');
    $this->admin = User::factory()->create(['role_id' => $this->adminRole]);
});

test('role permissions are replaced exactly and other roles stay unchanged', function (): void {
    $ids = DB::table('permissions')->whereIn('key', ['dashboard.view', 'products.view'])->pluck('id')->map(fn ($id): int => (int) $id)->all();
    $before = DB::table('role_permissions')->where('role_id', $this->adminRole)->pluck('permission_id')->all();

    $this->actingAs($this->admin)->put(route('roles.update', $this->staffRole), ['permissions' => $ids])
        ->assertRedirect(route('roles.edit', $this->staffRole));

    $actual = DB::table('role_permissions')->where('role_id', $this->staffRole)->orderBy('permission_id')->pluck('permission_id')->map(fn ($id): int => (int) $id)->all();
    sort($ids);
    expect($actual)->toBe($ids);
    expect(DB::table('role_permissions')->where('role_id', $this->adminRole)->pluck('permission_id')->all())->toBe($before);

    $this->put(route('roles.update', $this->staffRole), [])->assertSessionHasNoErrors();
    expect(DB::table('role_permissions')->where('role_id', $this->staffRole)->count())->toBe(0);
});

test('admin access cannot be removed even by an empty forged request', function (): void {
    $this->actingAs($this->admin)->put(route('roles.update', $this->adminRole), [])->assertSessionHasNoErrors();
    $keys = DB::table('role_permissions')->join('permissions', 'permissions.id', '=', 'role_permissions.permission_id')
        ->where('role_id', $this->adminRole)->orderBy('permissions.key')->pluck('permissions.key')->all();

    expect($keys)->toBe(['roles.update', 'roles.view']);
});

test('invalid permission input leaves pivot unchanged', function (mixed $input): void {
    $before = DB::table('role_permissions')->where('role_id', $this->staffRole)->pluck('permission_id')->all();

    $this->actingAs($this->admin)->put(route('roles.update', $this->staffRole), ['permissions' => $input])->assertSessionHasErrors();

    expect(DB::table('role_permissions')->where('role_id', $this->staffRole)->pluck('permission_id')->all())->toBe($before);
})->with([
    'null' => [null],
    'scalar' => ['dashboard.view'],
    'nested' => [[[1]]],
    'unknown id' => [999999],
    'duplicate' => [[1, 1]],
]);

test('role pages group permissions and hide save action without update access', function (): void {
    $this->actingAs($this->admin)->get(route('roles.index'))->assertOk()
        ->assertSeeText('Admin')->assertSeeText('Staff')->assertSeeText('Manager');

    $response = $this->get(route('roles.edit', $this->staffRole))->assertOk()
        ->assertSeeText('Barang')->assertSeeText('Pengguna');
    $document = new DOMDocument;
    @$document->loadHTML($response->getContent());
    expect((new DOMXPath($document))->query('//input[@name="permissions[]"]')->length)->toBe(19);

    $permission = DB::table('permissions')->where('key', 'roles.update')->value('id');
    DB::table('role_permissions')->where('role_id', $this->adminRole)->where('permission_id', $permission)->delete();

    $this->get(route('roles.edit', $this->staffRole))->assertOk()->assertDontSeeText('Simpan Permission');
    $this->put(route('roles.update', $this->staffRole), [])->assertForbidden();
});

test('saving permissions changes endpoint and sidebar access on the next request', function (): void {
    $staff = User::factory()->create(['role_id' => $this->staffRole]);
    $dashboard = (int) DB::table('permissions')->where('key', 'dashboard.view')->value('id');
    $products = (int) DB::table('permissions')->where('key', 'products.view')->value('id');

    $this->actingAs($staff)->get(route('products.index'))->assertOk();
    $this->actingAs($this->admin)->put(route('roles.update', $this->staffRole), ['permissions' => [$dashboard]])
        ->assertRedirect(route('roles.edit', $this->staffRole));
    $this->actingAs($staff)->get(route('products.index'))->assertForbidden();
    $this->get(route('dashboard'))->assertOk()->assertDontSee('href="'.route('products.index').'"', false);

    $this->actingAs($this->admin)->put(route('roles.update', $this->staffRole), ['permissions' => [$dashboard, $products]])
        ->assertRedirect(route('roles.edit', $this->staffRole));
    $this->actingAs($staff)->get(route('products.index'))->assertOk();
});

test('staff and manager cannot access role management endpoints', function (string $roleName): void {
    $roleId = (int) DB::table('roles')->where('name', $roleName)->value('id');
    $actor = User::factory()->create(['role_id' => $roleId]);
    $before = DB::table('role_permissions')->where('role_id', $this->staffRole)->pluck('permission_id')->all();

    $this->actingAs($actor)->get(route('roles.index'))->assertForbidden();
    $this->get(route('roles.edit', $this->staffRole))->assertForbidden();
    $this->put(route('roles.update', $this->staffRole), [])->assertForbidden();

    expect(DB::table('role_permissions')->where('role_id', $this->staffRole)->pluck('permission_id')->all())->toBe($before);
})->with(['Staff', 'Manager']);

test('guests and missing roles are handled safely without role creation or deletion routes', function (): void {
    $this->get(route('roles.index'))->assertRedirect(route('login'));
    $this->get(route('roles.edit', $this->staffRole))->assertRedirect(route('login'));
    $this->put(route('roles.update', $this->staffRole), [])->assertRedirect(route('login'));

    $this->actingAs($this->admin)->get(route('roles.edit', 999999))->assertNotFound();
    $this->put(route('roles.update', 999999), [])->assertNotFound();
    $this->post('/roles', ['name' => 'New'])->assertMethodNotAllowed();
    $this->delete('/roles/'.$this->staffRole)->assertMethodNotAllowed();
    $this->assertDatabaseCount('roles', 3);
});

test('update permission works without view and self revocation returns no content', function (): void {
    $update = (int) DB::table('permissions')->where('key', 'roles.update')->value('id');
    DB::table('role_permissions')->insert(['role_id' => $this->staffRole, 'permission_id' => $update]);
    $staff = User::factory()->create(['role_id' => $this->staffRole]);

    $this->actingAs($staff)->put(route('roles.update', $this->staffRole), [])->assertNoContent();
    $this->put(route('roles.update', $this->staffRole), [])->assertForbidden();
    $this->get(route('roles.index'))->assertForbidden();
});

test('malformed permission selection renders a validation message safely', function (): void {
    $this->actingAs($this->admin)->from(route('roles.edit', $this->staffRole))
        ->followingRedirects()->put(route('roles.update', $this->staffRole), ['permissions' => 'invalid'])
        ->assertOk()->assertSeeText('Daftar permission harus berupa pilihan yang valid.');
});

test('admin protected controls and role navigation render correctly', function (): void {
    $response = $this->actingAs($this->admin)->get(route('roles.edit', $this->adminRole))->assertOk();
    $document = new DOMDocument;
    @$document->loadHTML($response->getContent());
    $xpath = new DOMXPath($document);
    $ids = DB::table('permissions')->whereIn('key', ['roles.view', 'roles.update'])->pluck('id');

    foreach ($ids as $id) {
        expect($xpath->query('//input[@id="permission-'.$id.'" and @checked and @disabled]')->length)->toBe(1);
    }
    expect($xpath->query('//a[@href="'.route('roles.index').'" and @aria-current="page"]')->length)->toBeGreaterThan(0);

    $this->actingAs(User::factory()->create())->get(route('dashboard'))->assertOk()
        ->assertDontSee('href="'.route('roles.index').'"', false);
});
