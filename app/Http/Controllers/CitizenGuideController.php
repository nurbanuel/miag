<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Guide;
use Illuminate\View\View;

class CitizenGuideController extends Controller
{
    public function index(?string $kategori = null): View
    {
        $articles = Article::with(['category', 'subCategory'])
            ->citizenGuide($kategori)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->latest('published_at')
            ->paginate(9);

        $tabs = [
            null => __('Tümü'),
            'vatandas-rehberi' => __('Vatandaş Rehberi'),
            'belediye-hizmet-rehberi' => __('Belediye Hizmet Rehberi'),
        ];

        return view('pages.vatandas-rehberi', [
            'articles' => $articles,
            'tabs' => $tabs,
            'activeTab' => $kategori,
        ]);
    }

    /** Rehber detayı: Rapor / Politika kurumsal yayın tasarımı, yazar bilgisi gösterilmez. */
    public function show(Guide $guide): View
    {
        $guide->load(['category', 'subCategory']);

        $related = Guide::with('subCategory')
            ->whereKeyNot($guide->getKey())
            ->when($guide->sub_category_id, fn ($q) => $q->where('sub_category_id', $guide->sub_category_id))
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->latest('published_at')
            ->take(5)
            ->get();

        $tabKey = $guide->subCategory
            ? array_search($guide->subCategory->slug, Article::CITIZEN_GUIDE_CATEGORIES, true) ?: null
            : null;

        return view('guides.show', ['item' => $guide, 'related' => $related, 'tabKey' => $tabKey]);
    }
}
