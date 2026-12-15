<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\CreatesLegacySchema;
use Tests\TestCase;

class PublicPagesTest extends TestCase
{
    use RefreshDatabase;
    use CreatesLegacySchema;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createLegacySchema();
    }

    /**
     * @dataProvider publicRoutes
     */
    public function test_public_pages_render(string $uri): void
    {
        $this->get($uri)->assertOk();
    }

    public function test_layout_uses_configured_recaptcha_site_key(): void
    {
        config(['services.recaptcha.site_key' => 'configured-site-key']);

        $this->get('/contacto')
            ->assertSee('"configured-site-key"', false)
            ->assertDontSee('6Le1UsshAAAAAL93VxqsJYCa67mrcNIP1q3C99v5', false);
    }

    public function test_spanish_pages_declare_spanish_language(): void
    {
        $this->get('/')->assertSee('<html lang="es">', false);
    }

    public function test_english_pages_declare_english_language(): void
    {
        $this->get('/en/privacy-policy')->assertOk()->assertSee('<html lang="en">', false);
        $this->get('/en/terms-conditions')->assertOk()->assertSee('<html lang="en">', false);
    }

    public function publicRoutes(): array
    {
        return [
            'home' => ['/'],
            'creditos' => ['/creditos'],
            'nosotros' => ['/sobre-nosotros'],
            'avaluo' => ['/avaluo-de-propiedad'],
            'amortizacion' => ['/tabla-de-amortizacion'],
            'contacto' => ['/contacto'],
            'hipotecarios' => ['/creditos-hipotecarios'],
            'vip' => ['/credito-vip'],
            'consumo' => ['/creditos-de-consumo'],
            'construccion' => ['/creditos-de-construccion'],
            'consumo hipotecario' => ['/creditos-de-consumo-hipotecario'],
            'microcreditos' => ['/microcreditos'],
            'blog' => ['/blog'],
            'politicas' => ['/politicas-de-privacidad'],
            'terminos' => ['/terminos-y-condiciones'],
            'notaria' => ['/notaria-estados-unidos'],
            'thank you' => ['/thank'],
        ];
    }
}
