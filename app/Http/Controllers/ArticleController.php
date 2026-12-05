<?php

namespace App\Http\Controllers;

use App\Models\Article;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ArticleController extends Controller
{
    public function index(): View
    {
        $articles = Article::with(['author', 'category'])->excludingCitizenGuide()->latest('published_at')->paginate(9);

        return view('articles.index', compact('articles'));
    }

    public function show(Article $article): View|RedirectResponse
    {
        $article->load(['author', 'category', 'subCategory']);

        // Rehber kayıtları Yazılar şablonunda açılmaz; eski /yazilar/{slug} adresi kalıcı yönlendirilir.
        if ($article->isCitizenGuide()) {
            return redirect()->to(lroute('guides.show', $article), 301);
        }

        return view('articles.show', compact('article'));
    }
}
