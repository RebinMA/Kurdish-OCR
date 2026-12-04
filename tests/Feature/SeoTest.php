<?php

beforeEach(function () {
    config(['app.url' => 'https://ocr.example.test']);
});

it('points the canonical URL and share image at APP_URL, whatever host the request used', function () {
    $this->get('http://other-host.test/')
        ->assertOk()
        ->assertSee('<link rel="canonical" href="https://ocr.example.test/">', escape: false)
        ->assertSee('<meta property="og:image" content="https://ocr.example.test/og-image.png">', escape: false)
        ->assertSee('<meta name="robots" content="index, follow, max-image-preview:large">', escape: false);
});

it('embeds valid WebApplication structured data', function () {
    $html = $this->get(route('home'))->assertOk()->getContent();

    preg_match('#<script type="application/ld\+json">(.+?)</script>#s', (string) $html, $matches);
    $data = json_decode($matches[1] ?? '', true, flags: JSON_THROW_ON_ERROR);

    expect($data)
        ->{'@type'}->toBe('WebApplication')
        ->url->toBe('https://ocr.example.test/')
        ->alternateName->toContain('ناسینەوەی دەقی کوردی');
});

it('embeds FAQPage structured data for the accuracy and fonts questions', function () {
    $html = (string) $this->get(route('home'))->assertOk()->getContent();

    preg_match_all('#<script type="application/ld\+json">(.+?)</script>#s', $html, $matches);
    $blocks = array_map(fn (string $json): array => json_decode($json, true, flags: JSON_THROW_ON_ERROR), $matches[1]);
    $faq = array_values(array_filter($blocks, fn (array $block): bool => $block['@type'] === 'FAQPage'))[0] ?? null;

    expect($faq)->not->toBeNull()
        ->and(array_column($faq['mainEntity'], 'name'))->toBe(['How accurate is it?', 'Which fonts was it trained on?'])
        ->and($faq['mainEntity'][0]['acceptedAnswer']['text'])->toContain('about 92% of characters correctly')
        ->and($faq['mainEntity'][1]['acceptedAnswer']['text'])->toStartWith('The current model was trained on 95 Kurdish and Arabic-script fonts, including:')
        ->toContain('Unikurd (32)')
        ->not->toContain('Chimen');
});

it('serves robots.txt that keeps crawlers out of private areas and links the sitemap', function () {
    $this->get('/robots.txt')
        ->assertOk()
        ->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
        ->assertSee('Disallow: /api/')
        ->assertSee('Disallow: /login')
        ->assertSee('Disallow: /register')
        ->assertSee('Sitemap: https://ocr.example.test/sitemap.xml')
        ->assertDontSee('Disallow: /'."\n");
});

it('lists the home page in sitemap.xml', function () {
    $this->get('/sitemap.xml')
        ->assertOk()
        ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
        ->assertSee('<loc>https://ocr.example.test/</loc>', escape: false);
});

it('keeps account pages out of search results', function () {
    $this->get(route('login'))
        ->assertOk()
        ->assertSee('<meta name="robots" content="noindex, nofollow" />', escape: false);
});

it('builds HTTPS links behind a trusted reverse proxy', function () {
    config(['trustedproxy.proxies' => '*']);

    $this->get('http://ocr.example.test/', ['X-Forwarded-Proto' => 'https', 'X-Forwarded-Port' => '443'])
        ->assertOk()
        ->assertSee('action="https://ocr.example.test/demo/ocr"', escape: false);
});

it('ignores forwarded headers when no proxy is trusted', function () {
    $this->get('http://ocr.example.test/', ['X-Forwarded-Proto' => 'https'])
        ->assertOk()
        ->assertSee('action="http://ocr.example.test/demo/ocr"', escape: false);
});

it('shows a large Twitter card', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertSee('<meta name="twitter:card" content="summary_large_image">', escape: false);
});

it('links to Kurdish handwriting recognition', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertSee('href="https://hcr.rebin.info"', escape: false);
});

it('ships the 1200x630 share image', function () {
    expect(array_slice((array) getimagesize(public_path('og-image.png')), 0, 2))->toBe([1200, 630]);
});
