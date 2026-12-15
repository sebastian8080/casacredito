<?php

namespace Tests\Feature;

use App\Models\Admin\Blog\Article;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\CreatesLegacySchema;
use Tests\TestCase;

class BlogTest extends TestCase
{
    use RefreshDatabase;
    use CreatesLegacySchema;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createLegacySchema();
    }

    public function test_published_article_is_shown(): void
    {
        Article::create(['title' => 'Cómo pedir un crédito', 'slug' => 'como-pedir-un-credito', 'status' => 1, 'body_html' => '<p>Contenido</p>']);

        $this->get('/blog/como-pedir-un-credito')->assertOk()->assertSee('Cómo pedir un crédito');
    }

    public function test_missing_article_returns_404(): void
    {
        $this->get('/blog/no-existe')->assertNotFound();
    }

    public function test_draft_article_is_hidden_from_visitors(): void
    {
        Article::create(['title' => 'Borrador', 'slug' => 'borrador', 'status' => 0]);

        $this->get('/blog/borrador')->assertNotFound();
    }

    public function test_draft_article_is_visible_to_logged_in_editors(): void
    {
        Article::create(['title' => 'Borrador', 'slug' => 'borrador', 'status' => 0]);

        $this->actingAs(User::factory()->create())
            ->get('/blog/borrador')
            ->assertOk();
    }
}
