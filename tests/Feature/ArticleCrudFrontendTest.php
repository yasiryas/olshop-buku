<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class ArticleCrudFrontendTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_penulis_membuat_artikel_terbit_yang_muncul_di_frontend(): void
    {
        $penulis = User::where('email', 'penulis@mail.com')->firstOrFail();
        $title = 'Artikel CRUD Penulis '.Str::random(6);

        $this->actingAs($penulis)
            ->post(route('admin.articles.store'), [
                'title' => $title,
                'content' => 'Konten artikel baru dari penulis.',
                'category_id' => Category::firstOrFail()->id,
                'is_published' => 1,
            ])
            ->assertRedirect(route('admin.articles.index'));

        $article = Article::where('title', $title)->firstOrFail();
        $this->assertTrue($article->is_published);
        $this->assertNotNull($article->published_at);

        $this->getJson(route('front.search.article.ajax', ['q' => $title]))
            ->assertOk()
            ->assertJsonFragment(['title' => $title]);
    }

    public function test_penulis_menerbitkan_artikel_lama_maka_muncul_di_frontend(): void
    {
        $penulis = User::where('email', 'penulis@mail.com')->firstOrFail();
        $title = 'Artikel Draft Penulis '.Str::random(6);

        $article = Article::create([
            'title' => $title,
            'content' => 'Konten awal.',
            'slug' => Str::slug($title),
            'user_id' => $penulis->id,
            'category_id' => Category::firstOrFail()->id,
            'is_published' => false,
        ]);

        $this->getJson(route('front.search.article.ajax', ['q' => $title]))
            ->assertOk()
            ->assertJsonMissing(['title' => $title]);

        $this->actingAs($penulis)
            ->put(route('admin.articles.update', $article), [
                'title' => $title,
                'content' => 'Konten awal.',
                'category_id' => $article->category_id,
                'is_published' => 1,
            ])
            ->assertRedirect(route('admin.articles.index'));

        $this->assertTrue($article->fresh()->is_published);
        $this->getJson(route('front.search.article.ajax', ['q' => $title]))
            ->assertOk()
            ->assertJsonFragment(['title' => $title]);
    }

    public function test_penulis_menghapus_artikel_mengembalikan_json_sukses(): void
    {
        $penulis = User::where('email', 'penulis@mail.com')->firstOrFail();
        $title = 'Artikel Hapus Penulis '.Str::random(6);

        $article = Article::create([
            'title' => $title,
            'content' => 'Konten akan dihapus.',
            'slug' => Str::slug($title),
            'user_id' => $penulis->id,
            'category_id' => Category::firstOrFail()->id,
            'is_published' => true,
        ]);

        $response = $this->actingAs($penulis)
            ->deleteJson(route('admin.articles.destroy', $article));

        $response->assertOk()
            ->assertJson(['message' => 'Artikel berhasil dihapus.']);

        $this->assertNull(Article::find($article->id));
    }

    public function test_artikel_yang_sudah_dihapus_tidak_bisa_diakses_tampilkan_404(): void
    {
        $penulis = User::where('email', 'penulis@mail.com')->firstOrFail();
        $title = 'Artikel Hapus Frontend '.Str::random(6);

        $article = Article::create([
            'title' => $title,
            'content' => 'Konten akan dihapus.',
            'slug' => Str::slug($title),
            'user_id' => $penulis->id,
            'category_id' => Category::firstOrFail()->id,
            'is_published' => true,
        ]);

        $this->actingAs($penulis)
            ->delete(route('admin.articles.destroy', $article));

        $this->get(route('front.article.details', $article->slug))
            ->assertNotFound();
    }

    public function test_penulis_tidak_bisa_mengelola_artikel_penulis_lain(): void
    {
        $penulis = User::where('email', 'penulis@mail.com')->firstOrFail();
        $penulisLain = User::factory()->create();
        $penulisLain->assignRole('penulis');

        $article = Article::create([
            'title' => 'Artikel Milik Lain',
            'content' => 'Konten',
            'slug' => 'artikel-milik-lain-'.Str::random(5),
            'user_id' => $penulisLain->id,
            'category_id' => Category::firstOrFail()->id,
            'is_published' => true,
        ]);

        $this->actingAs($penulis)
            ->put(route('admin.articles.update', $article), [
                'title' => 'Diubah',
                'content' => 'Konten',
                'category_id' => $article->category_id,
                'is_published' => 1,
            ])->assertForbidden();

        $this->actingAs($penulis)
            ->deleteJson(route('admin.articles.destroy', $article))
            ->assertForbidden();

        $this->assertNotNull(Article::find($article->id));
    }
}
