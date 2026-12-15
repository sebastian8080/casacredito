<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\Support\CreatesLegacySchema;
use Tests\TestCase;

class PropertiesPageTest extends TestCase
{
    use RefreshDatabase;
    use CreatesLegacySchema;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createLegacySchema();

        config([
            'services.properties_api.url' => 'https://api.test/api',
            'services.properties_api.key' => 'test-api-key',
        ]);
    }

    public function test_properties_page_calls_the_api_with_the_configured_key(): void
    {
        Http::fake(['api.test/*' => Http::response($this->emptyPage())]);

        $this->get('/propiedades/casas-en-venta-en-cuenca')->assertOk();

        Http::assertSent(function (Request $request) {
            return str_starts_with($request->url(), 'https://api.test/api/list-activated-properties')
                && $request->hasHeader('api-key', 'test-api-key')
                && $request['property_type'] === 'casas'
                && $request['listing_title'] === 'venta'
                && $request['location_code'] === 'cuenca';
        });
    }

    public function test_properties_page_without_search_term_renders(): void
    {
        Http::fake(['api.test/*' => Http::response($this->emptyPage())]);

        $this->get('/propiedades')->assertOk();
    }

    public function test_api_key_is_not_exposed_in_the_page_source(): void
    {
        Http::fake(['api.test/*' => Http::response($this->emptyPage())]);

        $this->get('/propiedades')
            ->assertDontSee('test-api-key')
            ->assertDontSee('api-key', false);
    }

    public function test_public_search_endpoint_works_without_api_key(): void
    {
        $this->getJson('/propiedades-buscar')
            ->assertOk()
            ->assertJsonStructure(['data', 'total', 'per_page', 'current_page']);
    }

    private function emptyPage(): array
    {
        return ['data' => [], 'total' => 0, 'per_page' => 10, 'current_page' => 1, 'last_page' => 1];
    }
}
