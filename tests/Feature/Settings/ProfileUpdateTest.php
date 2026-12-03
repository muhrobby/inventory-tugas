<?php

use App\Models\User;

test('retired profile and appearance pages remain unavailable', function () {
    $this->actingAs(User::factory()->create());

    foreach (['/settings', '/settings/profile', '/settings/appearance'] as $path) {
        $this->get($path)->assertNotFound();
    }
});
