<?php

test('the superadmin login page is accessible', function () {
    $response = $this->get('/superadmin/login');

    $response->assertStatus(200);
});
