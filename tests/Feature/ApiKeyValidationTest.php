<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\CreatesLegacySchema;
use Tests\TestCase;

class ApiKeyValidationTest extends TestCase
{
    use RefreshDatabase;
    use CreatesLegacySchema;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createLegacySchema();
        config(['services.properties_api.key' => 'test-api-key']);
    }

    public function test_request_without_api_key_is_rejected(): void
    {
        $this->getJson('/api/get-details')->assertUnauthorized();
    }

    public function test_request_with_wrong_api_key_is_rejected(): void
    {
        $this->getJson('/api/get-details', ['api-key' => 'wrong'])->assertUnauthorized();
    }

    public function test_request_with_valid_api_key_is_accepted(): void
    {
        $this->createListingCatalogTables();

        $this->getJson('/api/get-details', ['api-key' => 'test-api-key'])->assertOk();
    }

    public function test_all_requests_are_rejected_when_no_key_is_configured(): void
    {
        config(['services.properties_api.key' => null]);

        $this->getJson('/api/get-details', ['api-key' => ''])->assertUnauthorized();
    }

    public function test_legacy_hardcoded_key_no_longer_works(): void
    {
        $this->getJson('/api/get-details', ['api-key' => 'Cc2022*@Notify'])->assertUnauthorized();
    }
}
