<?php

namespace App\Http\Controllers;

use App\Models\Author;
use Illuminate\View\View;

class AuthorController extends Controller
{
    /** Yazar arşivi: fotoğraf, biyografi ve yazarın yayındaki tüm yazıları (en yeniden eskiye). */
    public function show(Author $author): View
    {
        // Pasif yazılar, Article modelinin "active" global kapsamıyla zaten listelenmez.
        $articles = $author->articles()
            ->excludingCitizenGuide()
            ->with(['category', 'author'])
            ->latest('published_at')
            ->latest('id')
            ->paginate(12);

        return view('pages.author-articles', compact('author', 'articles'));
    }
}
