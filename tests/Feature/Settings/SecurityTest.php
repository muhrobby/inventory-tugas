<?php

use App\Models\User;

test('retired security page remains unavailable', function () {
    $this->actingAs(User::factory()->create());

    $this->get('/settings/security')->assertNotFound();
});
