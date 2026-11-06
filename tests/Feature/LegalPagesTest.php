<?php

declare(strict_types=1);

test('public legal pages are available', function (string $route, string $heading) {
    $this->get(route($route))
        ->assertOk()
        ->assertSee($heading)
        ->assertSee('Última atualização')
        ->assertDontSee('Rascunho para validação jurídica')
        ->assertSee('Código-fonte correspondente')
        ->assertSee(route('legal.source'))
        ->assertSee(route('legal.license'));
})->with([
    'terms' => ['legal.terms', 'Termos de Uso'],
    'privacy' => ['legal.privacy', 'Política de Privacidade'],
    'cookies' => ['legal.cookies', 'Política de Cookies'],
]);

test('the x publishing credit policy is highlighted in the terms', function () {
    $this->get(route('legal.terms'))
        ->assertOk()
        ->assertSee('class="highlight"', false)
        ->assertSee('Política de créditos do X/Twitter')
        ->assertSee('1 crédito')
        ->assertSee('15 créditos')
        ->assertSee('não acumulam')
        ->assertSee('defuse');
});

test('the legal pages disclose what is shared with external AI providers', function () {
    $this->get(route('legal.terms'))
        ->assertOk()
        ->assertSee('provedores externos de IA')
        ->assertSee('cotas gratuitas de alguns provedores')
        ->assertSee(route('legal.privacy'));

    $this->get(route('legal.privacy'))
        ->assertOk()
        ->assertSee('texto do post ou da automação')
        ->assertSee('texto extraído do site informado')
        ->assertSee('revisão humana')
        ->assertSee('Gemini API')
        ->assertSee('qual provedor e modalidade de tratamento');
});

test('the public AGPL offer has stable links', function () {
    $this->get(route('legal.source'))
        ->assertRedirect(config('app.source_url'));

    $this->get(route('legal.license'))
        ->assertRedirect(config('app.license_url'));

    $this->get(route('legal.terms'))
        ->assertSee('Código-fonte correspondente')
        ->assertSee(route('legal.source'))
        ->assertSee(route('legal.license'));
});
