<?php

it('returns the API root payload', function () {
    $response = $this->get('/');

    $response->assertOk()
        ->assertJson([
            'name' => 'Task Management System API',
        ]);
});
