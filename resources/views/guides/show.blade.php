{{-- Rehber detayı: Rapor ve Analizler / Politika ve Mevzuat ile aynı kurumsal yayın tasarımı. Yazar bilgisi gösterilmez. --}}
<x-layout :title="$item->title">
    <x-container class="py-12">
        <nav class="mb-6 text-sm text-navy-500" aria-label="{{ __('Sayfa konumu') }}">
            <a href="{{ lroute('citizen-guide.index') }}" class="hover:text-turquoise-700">{{ __('Rehberler') }}</a>
            <span class="mx-1.5">/</span>
            <span class="text-navy-800">{{ $item->title }}</span>
        </nav>

        <div class="grid gap-10 lg:grid-cols-[2fr_1fr]">
            <article>
                @if ($item->featured_image)
                    <img src="{{ asset('storage/'.$item->featured_image) }}" alt="{{ $item->title }}" class="mb-6 h-auto w-full rounded-xl object-contain" />
                @endif

                <div class="flex flex-wrap items-center gap-2">
                    <x-badge tone="turquoise">{{ __('Rehberler') }}</x-badge>
                    @if ($item->subCategory)
                        <x-badge tone="navy">{{ __($item->subCategory->name) }}</x-badge>
                    @endif
                </div>
                <h1 class="mt-3 text-3xl font-bold text-navy-900">{{ $item->title }}</h1>
                @if ($item->published_at)
                    <p class="mt-2 text-sm text-navy-500">{{ __('Yayım Tarihi') }}: {{ $item->published_at->translatedFormat('d F Y') }}</p>
                @endif

                @if ($item->lead)
                    <p class="mt-6 text-lg font-medium leading-relaxed text-navy-800">{{ $item->lead }}</p>
                @endif

                @if ($item->content)
                    <div class="prose max-w-none prose-p:my-4 prose-p:leading-relaxed prose-headings:text-navy-900 prose-a:text-turquoise-700 prose-strong:text-navy-900 leading-relaxed text-navy-700 mt-6">{!! $item->content !!}</div>
                @endif

                <div class="mt-8 rounded-lg border border-navy-100 bg-navy-50 p-5 text-sm text-navy-600">
                    <p class="font-semibold text-navy-800">{{ __('Künye') }}</p>
                    <p class="mt-1">{{ __('Yayıncı') }}: MİARGEM</p>
                    <p>{{ __('Kategori') }}: {{ __('Rehberler') }}@if ($item->subCategory) / {{ __($item->subCategory->name) }}@endif</p>
                    @if ($item->published_at)
                        <p>{{ __('Yayım Tarihi') }}: {{ $item->published_at->translatedFormat('d F Y') }}</p>
                    @endif
                </div>
            </article>

            <aside class="space-y-6">
                <div class="rounded-xl border border-navy-100 p-6">
                    <h3 class="font-semibold text-navy-900">{{ $item->subCategory ? __($item->subCategory->name) : __('Rehberler') }}</h3>
                    @if ($related->isNotEmpty())
                        <ul class="mt-4 divide-y divide-navy-100">
                            @foreach ($related as $guide)
                                <li class="py-3 first:pt-0 last:pb-0">
                                    <a href="{{ lroute('guides.show', $guide) }}" class="text-sm font-medium leading-snug text-navy-800 hover:text-turquoise-700">{{ $guide->title }}</a>
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <p class="mt-2 text-sm text-navy-600">{{ __('Bu kategoride henüz başka rehber yayımlanmadı.') }}</p>
                    @endif
                    <x-button href="{{ lroute('citizen-guide.index', $tabKey ? ['kategori' => $tabKey] : []) }}" variant="turquoise" class="mt-5 w-full justify-center">
                        {{ __('Tüm Rehberler') }}
                    </x-button>
                </div>
            </aside>
        </div>
    </x-container>
</x-layout>
