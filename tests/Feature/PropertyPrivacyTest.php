<?php

namespace Tests\Feature;

use App\Models\Property;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\CreatesLegacySchema;
use Tests\TestCase;

class PropertyPrivacyTest extends TestCase
{
    use RefreshDatabase;
    use CreatesLegacySchema;

    private const PRIVATE_FIELDS = [
        'owner_name',
        'identificacion',
        'phone_number',
        'owner_email',
        'owner_address',
        'cadastral_key',
        'num_factura',
        'user_id',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->createLegacySchema();
        config(['services.properties_api.key' => 'test-api-key']);

        Property::create([
            'listing_title' => 'Casa en venta en Cuenca',
            'product_code' => '1001',
            'slug' => 'casa-en-venta-en-cuenca',
            'status' => 1,
            'available' => 1,
            'owner_name' => 'Juan Propietario',
            'identificacion' => '0102030405',
            'phone_number' => '0999999999',
            'owner_email' => 'owner@example.com',
            'owner_address' => 'Calle Privada 123',
            'cadastral_key' => 'CAT-123',
            'num_factura' => 'F-001',
            'user_id' => 7,
        ]);
    }

    public function test_property_detail_api_does_not_expose_owner_data(): void
    {
        $response = $this->getJson('/api/get-property-by-slug/casa-en-venta-en-cuenca', ['api-key' => 'test-api-key'])
            ->assertOk()
            ->assertJsonFragment(['product_code' => '1001']);

        foreach (self::PRIVATE_FIELDS as $field) {
            $response->assertJsonMissing([$field => Property::first()->getAttribute($field)]);
            $this->assertArrayNotHasKey($field, $response->json());
        }
    }

    public function test_property_listing_does_not_expose_owner_data(): void
    {
        $response = $this->getJson('/propiedades-buscar')->assertOk();

        $first = $response->json('data.0');
        $this->assertSame('1001', $first['product_code']);

        foreach (self::PRIVATE_FIELDS as $field) {
            $this->assertArrayNotHasKey($field, $first);
        }
    }
}
