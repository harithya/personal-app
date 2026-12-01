<?php

test('page title follows the configured app name', function () {
    config(['app.name' => 'Channel Desk']);

    $this->get(route('login'))
        ->assertOk()
        ->assertSee('<title>Channel Desk</title>', false)
        ->assertSee('<meta name="app-name" content="Channel Desk">', false);
});
