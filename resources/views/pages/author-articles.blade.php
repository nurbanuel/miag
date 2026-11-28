<x-layout :title="$author->name">
    <div class="border-b border-navy-100 bg-navy-50/60">
        <x-container class="py-10 sm:py-12">
            <nav class="mb-6 text-sm text-navy-500" aria-label="{{ __('Sayfa konumu') }}">
                <a href="{{ lroute('home') }}" class="hover:text-turquoise-700">{{ __('Ana Sayfa') }}</a>
                <span class="mx-1.5">/</span>
                <a href="{{ lroute('articles.index') }}" class="hover:text-turquoise-700">{{ __('Yazılar') }}</a>
                <span class="mx-1.5">/</span>
                <span class="text-navy-800">{{ $author->name }}</span>
            </nav>

            <div class="flex flex-col gap-6 sm:flex-row sm:items-start">
                <x-author-avatar :author="$author" size="3xl" class="ring-4" />
                <div class="min-w-0 flex-1">
                    <p class="text-xs font-semibold uppercase tracking-[0.2em] text-turquoise-700">{{ __('Yazar') }}</p>
                    <h1 class="mt-1 text-3xl font-bold text-navy-900 sm:text-4xl">{{ $author->name }}</h1>
                    @if ($author->title)
                        <p class="mt-1 text-navy-500">{{ $author->title }}</p>
                    @endif
                    @if ($author->bio_html)
                        <div class="prose mt-4 max-w-3xl leading-relaxed text-navy-700 prose-p:my-3 prose-a:text-turquoise-700 prose-strong:text-navy-900 prose-headings:text-navy-900">
                            {!! $author->bio_html !!}
                        </div>
                    @endif
                </div>
            </div>
        </x-container>
    </div>

    <x-container class="py-12">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <h2 class="text-xl font-bold text-navy-900">{{ __('Yazarın Yazıları') }}</h2>
            @if ($articles->total())
                <span class="text-sm text-navy-500">{{ trans_choice(':count yazı', $articles->total(), ['count' => $articles->total()]) }}</span>
            @endif
        </div>

        {{-- Yazılar listesindeki kart yapısının aynısı --}}
        <div class="mt-6 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            @forelse ($articles as $article)
                <x-card class="flex h-full flex-col overflow-hidden">
                    @if ($article->featured_image)
                        <a href="{{ lroute('articles.show', $article) }}" tabindex="-1" aria-hidden="true">
                            <img src="{{ asset('storage/'.$article->featured_image) }}" alt="" loading="lazy" class="h-40 w-full object-cover" />
                        </a>
                    @endif
                    <div class="flex flex-1 flex-col gap-3 p-5">
                        @if ($article->category)
                            <span class="text-[11px] font-semibold uppercase tracking-wide text-turquoise-700">{{ $article->category->name }}</span>
                        @endif
                        <h3 class="text-lg font-semibold text-navy-900">
                            <a href="{{ lroute('articles.show', $article) }}" class="hover:text-turquoise-700">{{ $article->title }}</a>
                        </h3>
                        <p class="flex-1 text-sm text-navy-600">{{ $article->lead }}</p>
                        <div class="flex items-center justify-between border-t border-navy-100 pt-3 text-xs text-navy-500">
                            <time datetime="{{ $article->published_at }}">{{ $article->published_at?->translatedFormat('d F Y') }}</time>
                            <span class="font-medium">{{ $article->reading_time }}</span>
                        </div>
                    </div>
                </x-card>
            @empty
                <p class="col-span-full rounded-lg border border-navy-100 bg-navy-50 p-6 text-navy-600">{{ __('Bu yazara ait yayımlanmış yazı bulunmuyor.') }}</p>
            @endforelse
        </div>

        <div class="mt-10">{{ $articles->links() }}</div>
    </x-container>
</x-layout>
