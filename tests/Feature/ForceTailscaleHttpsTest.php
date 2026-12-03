<?php

use App\Http\Middleware\ForceTailscaleHttps;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;

afterEach(function () {
    URL::forceScheme(null);
});

it('forces https urls for tailscale hosts', function () {
    $request = Request::create('http://vm-0-12-ubuntu.taila621e3.ts.net:8443/login');

    (new ForceTailscaleHttps)->handle($request, fn () => response('ok'));

    expect($request->isSecure())->toBeTrue()
        ->and(URL::to('/app/dashboard'))->toStartWith('https://');
});

it('leaves other hosts untouched', function () {
    $request = Request::create('http://100.105.208.108:8080/login');

    (new ForceTailscaleHttps)->handle($request, fn () => response('ok'));

    expect($request->isSecure())->toBeFalse()
        ->and(URL::to('/app/dashboard'))->toStartWith('http://');
});

it('rewrites a stale http intended url', function () {
    $this->withSession(['url.intended' => 'http://vm-0-12-ubuntu.taila621e3.ts.net:8443/app/dashboard'])
        ->get('http://vm-0-12-ubuntu.taila621e3.ts.net:8443/login')
        ->assertOk();

    expect(session('url.intended'))->toBe('https://vm-0-12-ubuntu.taila621e3.ts.net:8443/app/dashboard');
});
