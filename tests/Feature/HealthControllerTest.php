<?php

it('reports ok when the language is installed', function () {
    fakeOcrEngine();

    $this->getJson(route('api.v1.health'))
        ->assertOk()
        ->assertExactJson(['data' => [
            'status' => 'ok',
            'tesseract' => '5.5.1',
            'language' => 'ckb',
            'language_available' => true,
            'model_version' => 'ckb-v1.0',
        ]]);
});

it('returns 503 and degraded when the language is missing', function () {
    fakeOcrEngine()->withLanguages(['eng']);

    $this->getJson(route('api.v1.health'))
        ->assertServiceUnavailable()
        ->assertJsonPath('data.status', 'degraded')
        ->assertJsonPath('data.language_available', false);
});

it('caches the engine probe', function () {
    fakeOcrEngine();
    $this->getJson(route('api.v1.health'))->assertOk();

    fakeOcrEngine()->withLanguages([]);

    $this->getJson(route('api.v1.health'))->assertOk();
});
