<?php

use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('the login page uses https links behind the vercel proxy', function () {
    $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.1'])
        ->withHeaders(['X-Forwarded-Proto' => 'https'])
        ->get('/login')
        ->assertOk()
        ->assertSee('action="https://', false)
        ->assertDontSee('action="http://', false);
});
