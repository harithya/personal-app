<?php

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    Cache::flush();
    $this->actingAs(User::factory()->create());
});

test('returns open graph metadata for a link', function () {
    Http::fake([
        'https://93.184.216.34/*' => Http::response(<<<'HTML'
            <html>
                <head>
                    <meta property="og:title" content="Judul &amp; Artikel" />
                    <meta property="og:description" content="Ringkasan artikel." />
                    <meta property="og:site_name" content="Contoh" />
                    <meta property="og:image" content="/images/og.png" />
                </head>
            </html>
            HTML, 200, ['Content-Type' => 'text/html; charset=utf-8']),
    ]);

    $this->getJson(route('app.whatsapp.link-preview', ['url' => 'https://93.184.216.34/artikel']))
        ->assertOk()
        ->assertJsonPath('preview.title', 'Judul & Artikel')
        ->assertJsonPath('preview.description', 'Ringkasan artikel.')
        ->assertJsonPath('preview.site', 'Contoh')
        ->assertJsonPath('preview.image', 'https://93.184.216.34/images/og.png');
});

test('does not fetch private addresses', function () {
    Http::fake();

    $this->getJson(route('app.whatsapp.link-preview', ['url' => 'http://127.0.0.1/rahasia']))
        ->assertOk()
        ->assertJsonPath('preview', null);

    Http::assertNothingSent();
});

test('returns null when the page has no preview metadata', function () {
    Http::fake([
        'https://93.184.216.34/*' => Http::response('<html><head></head><body>Halo</body></html>', 200, ['Content-Type' => 'text/html']),
    ]);

    $this->getJson(route('app.whatsapp.link-preview', ['url' => 'https://93.184.216.34/kosong']))
        ->assertOk()
        ->assertJsonPath('preview', null);
});

test('requires an http url', function () {
    $this->getJson(route('app.whatsapp.link-preview', ['url' => 'javascript:alert(1)']))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('url');
});

test('does not fetch private or loopback ipv6 addresses', function (string $url) {
    Http::fake();

    $this->getJson(route('app.whatsapp.link-preview', ['url' => $url]))
        ->assertOk()
        ->assertJsonPath('preview', null);

    Http::assertNothingSent();
})->with([
    'loopback' => ['http://[::1]/rahasia'],
    'link-local' => ['http://[fe80::1]/rahasia'],
    'unique-local' => ['http://[fc00::1]/rahasia'],
]);

test('rejects link preview responses exceeding the size limit', function () {
    $oversizedBody = '<html><head><meta property="og:title" content="Judul" /></head><body>'
        .str_repeat('a', 2_100_000)
        .'</body></html>';

    Http::fake([
        'https://93.184.216.34/*' => Http::response($oversizedBody, 200, ['Content-Type' => 'text/html']),
    ]);

    $this->getJson(route('app.whatsapp.link-preview', ['url' => 'https://93.184.216.34/besar']))
        ->assertOk()
        ->assertJsonPath('preview', null);
});
