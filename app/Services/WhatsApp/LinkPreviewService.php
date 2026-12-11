<?php

namespace App\Services\WhatsApp;

use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class LinkPreviewService
{
    private const MAX_BYTES = 2_000_000;

    private const REDIRECT_LIMIT = 3;

    /**
     * @return array{url: string, title: string|null, description: string|null, image: string|null, site: string|null}|null
     */
    public function forUrl(string $url): ?array
    {
        $url = trim($url);

        if (! $this->isSafeUrl($url)) {
            return null;
        }

        $cached = Cache::remember(
            'whatsapp-link-preview:'.sha1($url),
            now()->addDay(),
            fn (): array => ['preview' => $this->fetch($url)],
        );

        return $cached['preview'] ?? null;
    }

    /**
     * @return array{url: string, title: string|null, description: string|null, image: string|null, site: string|null}|null
     */
    private function fetch(string $url): ?array
    {
        $current = $url;

        for ($attempt = 0; $attempt <= self::REDIRECT_LIMIT; $attempt++) {
            if (! $this->isSafeUrl($current)) {
                return null;
            }

            try {
                $response = Http::timeout(5)
                    ->connectTimeout(3)
                    ->withHeaders([
                        'User-Agent' => 'Mozilla/5.0 (compatible; PersonalAppLinkPreview/1.0)',
                        'Accept' => 'text/html,application/xhtml+xml',
                    ])
                    ->withOptions(['stream' => true])
                    ->withoutRedirecting()
                    ->get($current);
            } catch (\Throwable) {
                return null;
            }

            if ($response->redirect()) {
                $location = $response->header('Location');
                $response->toPsrResponse()->getBody()->close();

                if ($location === '') {
                    return null;
                }

                $current = $this->resolveUrl($current, $location);

                continue;
            }

            if (! $response->successful()) {
                $response->toPsrResponse()->getBody()->close();

                return null;
            }

            $contentType = strtolower($response->header('Content-Type'));

            if ($contentType !== '' && ! str_contains($contentType, 'text/html') && ! str_contains($contentType, 'application/xhtml')) {
                $response->toPsrResponse()->getBody()->close();

                return null;
            }

            $html = $this->readBoundedBody($response);

            if ($html === null) {
                return null;
            }

            return $this->parse($html, $current);
        }

        return null;
    }

    private function readBoundedBody(Response $response): ?string
    {
        $length = (int) $response->header('Content-Length');
        $stream = $response->toPsrResponse()->getBody();

        try {
            if ($length > self::MAX_BYTES) {
                return null;
            }

            $buffer = '';

            while (! $stream->eof()) {
                $chunk = $stream->read(65536);

                if ($chunk === '') {
                    break;
                }

                $buffer .= $chunk;

                if (strlen($buffer) > self::MAX_BYTES) {
                    return null;
                }
            }

            return $buffer;
        } finally {
            $stream->close();
        }
    }

    /**
     * @return array{url: string, title: string|null, description: string|null, image: string|null, site: string|null}|null
     */
    private function parse(string $html, string $url): ?array
    {
        $previous = libxml_use_internal_errors(true);
        $document = new DOMDocument;
        $loaded = $document->loadHTML('<?xml encoding="utf-8" ?>'.$html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        if (! $loaded) {
            return null;
        }

        $xpath = new DOMXPath($document);
        $meta = [];

        foreach ($xpath->query('//meta[@content]') ?: [] as $node) {
            if (! $node instanceof DOMElement) {
                continue;
            }

            $key = strtolower($node->getAttribute('property') ?: $node->getAttribute('name'));
            $content = trim($node->getAttribute('content'));

            if ($key !== '' && $content !== '' && ! isset($meta[$key])) {
                $meta[$key] = $this->decode($content);
            }
        }

        $title = $meta['og:title'] ?? $meta['twitter:title'] ?? $this->documentTitle($xpath);

        $description = $meta['og:description'] ?? $meta['twitter:description'] ?? $meta['description'] ?? null;
        $image = $meta['og:image'] ?? $meta['og:image:url'] ?? $meta['twitter:image'] ?? null;
        $site = $meta['og:site_name'] ?? null;

        if ($title === null && $description === null && $image === null) {
            return null;
        }

        $host = parse_url($url, PHP_URL_HOST);

        return [
            'url' => $url,
            'title' => $title,
            'description' => $description,
            'image' => $image !== null ? $this->resolveUrl($url, $image) : null,
            'site' => $site ?? (is_string($host) ? $host : null),
        ];
    }

    private function documentTitle(DOMXPath $xpath): ?string
    {
        $nodes = $xpath->query('//title');

        if ($nodes === false || $nodes->length === 0) {
            return null;
        }

        $node = $nodes->item(0);

        if (! $node instanceof DOMElement) {
            return null;
        }

        $title = trim($node->textContent);

        return $title !== '' ? $this->decode($title) : null;
    }

    private function decode(string $value): string
    {
        return trim(html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }

    private function resolveUrl(string $base, string $path): string
    {
        if (preg_match('#^https?://#i', $path) === 1) {
            return $path;
        }

        $parts = parse_url($base);

        if (! is_array($parts) || ! isset($parts['scheme'], $parts['host'])) {
            return $base;
        }

        if (str_starts_with($path, '//')) {
            return $parts['scheme'].':'.$path;
        }

        $origin = $parts['scheme'].'://'.$parts['host'].(isset($parts['port']) ? ':'.$parts['port'] : '');

        if (str_starts_with($path, '/')) {
            return $origin.$path;
        }

        $directory = isset($parts['path']) ? rtrim(dirname($parts['path']), '/\\') : '';

        return $origin.($directory !== '' && $directory !== '.' ? $directory : '').'/'.ltrim($path, '/');
    }

    private function isSafeUrl(string $url): bool
    {
        $parts = parse_url($url);

        if (! is_array($parts) || ! isset($parts['host'])) {
            return false;
        }

        $scheme = strtolower($parts['scheme'] ?? '');

        if (! in_array($scheme, ['http', 'https'], true)) {
            return false;
        }

        $host = strtolower(trim($parts['host'], '[]'));

        if ($host === '' || $host === 'localhost' || str_ends_with($host, '.local') || str_ends_with($host, '.internal')) {
            return false;
        }

        $port = $parts['port'] ?? null;

        if ($port !== null && ! in_array($port, [80, 443], true)) {
            return false;
        }

        $addresses = $this->resolveHostAddresses($host);

        if ($addresses === []) {
            return false;
        }

        foreach ($addresses as $address) {
            if (filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
                return false;
            }
        }

        return true;
    }

    /**
     * @return array<int, string>
     */
    private function resolveHostAddresses(string $host): array
    {
        if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
            return [$host];
        }

        $addresses = gethostbynamel($host) ?: [];
        $records = @dns_get_record($host, DNS_A | DNS_AAAA);

        if (is_array($records)) {
            foreach ($records as $record) {
                foreach (['ip', 'ipv6'] as $key) {
                    if (isset($record[$key]) && is_string($record[$key]) && $record[$key] !== '') {
                        $addresses[] = $record[$key];
                    }
                }
            }
        }

        return array_values(array_unique($addresses));
    }
}
