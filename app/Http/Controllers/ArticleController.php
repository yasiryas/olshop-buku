<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Category;
use App\Models\User;
use App\Notifications\ArticleCreatedNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ArticleController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->input('search');

        $articles = Article::with(['user', 'category'])
            ->when($search, function ($query, $search) {
                $query->where('title', 'like', '%'.$search.'%');
            })
            ->orderBy('id', 'DESC')
            ->paginate(10)
            ->withQueryString();

        if ($request->ajax()) {
            return view('admin.partials.articles_list', compact('articles', 'search'));
        }

        return view('admin.articles.index', [
            'articles' => $articles,
            'search' => $search,
            'categories' => Category::all(),
        ]);
    }

    /**
     * Data edit satu artikel (dimuat on-demand untuk modal edit).
     */
    public function editData(Article $article)
    {
        abort_unless(request()->expectsJson() || request()->ajax(), 404);
        $this->authorizeArticle($article);

        return response()->json([
            'id' => $article->id,
            'title' => $article->title,
            'content' => $article->content,
            'category_id' => $article->category_id,
            'featured_image' => $article->featured_image ? Storage::url($article->featured_image) : null,
        ]);
    }

    public function create()
    {
        $categories = Category::all();

        return view('admin.articles.create', compact('categories'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'content' => 'required|string',
            'featured_image' => 'nullable|image|mimes:jpg,jpeg,png|max:4096',
            'category_id' => 'required|exists:categories,id',
            'is_published' => 'nullable|boolean',
        ]);

        $this->applyPublication($validated, $request);
        $validated['slug'] = Str::slug($validated['title']).'-'.Str::random(5);

        if ($request->hasFile('featured_image')) {
            $path = $request->file('featured_image')->store('articles', 'public');
            $validated['featured_image'] = $path;
        }

        $validated['user_id'] = auth()->id();

        $article = Article::create($validated);

        foreach (User::role('penulis')->get() as $penulis) {
            $penulis->notify(new ArticleCreatedNotification($article));
        }

        return redirect()
            ->route('admin.articles.index')
            ->with('success', 'Artikel berhasil dibuat.');
    }

    public function edit(Article $article)
    {
        $this->authorizeArticle($article);
        $categories = Category::all();

        return view('admin.articles.edit', compact('article', 'categories'));
    }

    public function update(Request $request, Article $article)
    {
        $this->authorizeArticle($article);
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'content' => 'required|string',
            'featured_image' => 'nullable|image|mimes:jpg,jpeg,png|max:4096',
            'category_id' => 'required|exists:categories,id',
            'is_published' => 'nullable|boolean',
        ]);

        $this->applyPublication($validated, $request);

        // Update slug hanya jika judul berubah
        if ($article->title != $validated['title']) {
            $validated['slug'] = Str::slug($validated['title']).'-'.Str::random(5);
        }

        // Handle image update
        if ($request->hasFile('featured_image')) {
            try {
                // Hapus gambar lama jika ada
                if ($article->featured_image && Storage::disk('public')->exists($article->featured_image)) {
                    Storage::disk('public')->delete($article->featured_image);
                }

                // Simpan gambar baru
                $path = $request->file('featured_image')->store('articles', 'public');
                $validated['featured_image'] = $path;
            } catch (\Exception $e) {
                return back()->with('error', 'Gagal mengupdate gambar: '.$e->getMessage());
            }
        } else {
            // Pertahankan gambar lama jika tidak ada upload baru
            $validated['featured_image'] = $article->featured_image;
        }
        $article->update($validated);

        return redirect()
            ->route('admin.articles.index')
            ->with('success', 'Artikel berhasil diperbarui.');
    }

    public function destroy(Request $request, Article $article)
    {
        $this->authorizeArticle($article);

        // Hapus gambar terkait jika ada
        if ($article->featured_image) {
            Storage::disk('public')->delete($article->featured_image);
        }

        $article->delete();

        if ($request->ajax() || $request->expectsJson()) {
            return response()->json(['message' => 'Artikel berhasil dihapus.']);
        }

        return redirect()
            ->route('admin.articles.index')
            ->with('success', 'Artikel berhasil dihapus.');
    }

    private function authorizeArticle(Article $article): void
    {
        $user = auth()->user();

        if ($user?->hasRole('penulis') && $article->user_id !== $user->id) {
            abort(403, 'Anda hanya dapat mengelola artikel milik Anda sendiri.');
        }
    }

    private function applyPublication(array &$validated, Request $request): void
    {
        $validated['is_published'] = $request->boolean('is_published');
        $validated['published_at'] = $validated['is_published'] ? now() : null;
    }
}
