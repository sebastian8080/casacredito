<?php

namespace Tests\Support;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Builds a minimal copy of the tables this app shares with Grupo Housing.
 *
 * Those tables are owned by another system and have no migrations here,
 * so the schema lives only in the test suite (never run against production).
 */
trait CreatesLegacySchema
{
    protected function createLegacySchema(): void
    {
        Schema::create('info_states', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->unsignedInteger('country_id');
        });

        Schema::create('info_cities', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->unsignedInteger('state_id');
        });

        Schema::create('listing_types', function (Blueprint $table) {
            $table->id();
            $table->string('type_title');
            $table->string('code')->nullable();
            $table->integer('status')->default(1);
            $table->timestamps();
        });

        Schema::create('listings', function (Blueprint $table) {
            $table->id();
            $table->string('listing_title')->nullable();
            $table->string('product_code')->nullable();
            $table->string('slug')->nullable();
            $table->text('listing_description')->nullable();
            $table->string('address')->nullable();
            $table->string('sector')->nullable();
            $table->string('state')->nullable();
            $table->string('city')->nullable();
            $table->decimal('property_price', 12, 2)->nullable();
            $table->text('images')->nullable();
            $table->unsignedInteger('listingtype')->nullable();
            $table->string('listingtypestatus')->nullable();
            $table->integer('status')->default(1);
            $table->integer('available')->default(1);
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->string('owner_name')->nullable();
            $table->string('identificacion')->nullable();
            $table->string('phone_number')->nullable();
            $table->string('owner_email')->nullable();
            $table->string('owner_address')->nullable();
            $table->string('cadastral_key')->nullable();
            $table->string('num_factura')->nullable();
            $table->string('payment')->nullable();
            $table->text('deactivate_reason')->nullable();
            $table->text('activate_reason')->nullable();
            $table->string('entity_mortgaged')->nullable();
            $table->text('observations_type_property')->nullable();
            $table->unsignedInteger('user_id')->nullable();
            $table->timestamps();
        });

        Schema::create('articles', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->nullable();
            $table->string('title');
            $table->string('h1')->nullable();
            $table->string('metadescription')->nullable();
            $table->string('reading_time')->nullable();
            $table->longText('body_html')->nullable();
            $table->string('banner_image')->nullable();
            $table->integer('status')->default(1);
            $table->timestamps();
        });
    }

    protected function createListingCatalogTables(): void
    {
        foreach (['listing_characteristics', 'listing_services', 'listing_general_characteristics', 'listing_environments', 'listing_status'] as $name) {
            Schema::create($name, function (Blueprint $table) {
                $table->id();
                $table->string('title')->nullable();
            });
        }
    }
}
