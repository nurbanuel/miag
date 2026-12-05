{{--
    Ana Sayfa. Header (x-header) global layout üzerinden geliyor.
--}}
<x-layout>
{{-- Manşet slider'ı (Alpine.js; Livewire ile gelen Alpine başlamadan önce kaydedilir) --}}
<script>
    document.addEventListener('alpine:init', () => {
        window.Alpine.data('heroSlider', (count) => ({
            active: 0,
            count,
            interval: 6000,
            timer: null,
            paused: false,
            touchX: null,
            init() {
                const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                if (this.count > 1 && ! reduced) this.start();
                document.addEventListener('visibilitychange', () => document.hidden ? this.stop() : (! this.paused && this.start()));
            },
            start() {
                this.stop();
                if (this.count < 2) return;
                this.timer = setInterval(() => this.next(), this.interval);
            },
            stop() {
                if (this.timer) clearInterval(this.timer);
                this.timer = null;
            },
            pause() { this.paused = true; this.stop(); },
            resume() {
                this.paused = false;
                if (! window.matchMedia('(prefers-reduced-motion: reduce)').matches) this.start();
            },
            go(index) {
                this.active = (index + this.count) % this.count;
                if (! this.paused) this.start(); // elle geçişte sayaç sıfırlanır
            },
            next() { this.go(this.active + 1); },
            prev() { this.go(this.active - 1); },
            touchStart(event) { this.touchX = event.changedTouches[0].clientX; this.stop(); },
            touchEnd(event) {
                if (this.touchX === null) return;
                const dx = event.changedTouches[0].clientX - this.touchX;
                this.touchX = null;
                if (Math.abs(dx) > 40) dx < 0 ? this.next() : this.prev();
                else if (! this.paused) this.start();
            },
        }));
    });
</script>

    {{-- Ana Manşet (Hero Section ve Sağ Sütun) --}}
    <section style="background-color: #f5f7f6;" class="w-full py-10 sm:py-14">
        <x-container>
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

                {{-- Sol: Büyük araştırma manşeti kartı (3 kolonun 2'si) — düz lacivert-turkuaz degrade, çizgisiz --}}
                {{-- Manşet slider'ı: "Manşette Yer Alsın" işaretli en son 5 yayın. Her slayt mevcut tekli manşet
                     kartının birebir aynısıdır; slaytlar aynı ızgara hücresinde üst üste durur, böylece kutunun
                     boyutu değişmez ve geçişte yükseklik sıçraması olmaz. --}}
                @php
                    $slides = $heroSlides->isNotEmpty() ? $heroSlides : collect([null]);
                @endphp
                <div
                    class="relative grid lg:col-span-2"
                    x-data="heroSlider({{ $slides->count() }})"
                    x-on:mouseenter="pause()"
                    x-on:mouseleave="resume()"
                    x-on:focusin="pause()"
                    x-on:focusout="resume()"
                    x-on:touchstart.passive="touchStart($event)"
                    x-on:touchend.passive="touchEnd($event)"
                    x-on:keydown.arrow-left="prev()"
                    x-on:keydown.arrow-right="next()"
                    role="region"
                    aria-roledescription="carousel"
                    aria-label="{{ __('Manşet') }}"
                >
                    @foreach ($slides as $featuredContent)
                    <div
                        @if (! empty($featuredContent['image']))
                            style="background-color: #061024; background-image: url('{{ $featuredContent['image'] }}');"
                        @else
                            style="background: linear-gradient(135deg, #061024 0%, #0c2b42 100%);"
                        @endif
                        class="relative flex flex-col justify-between overflow-hidden rounded-2xl bg-cover bg-center p-8 text-white lg:p-10 [grid-area:1/1] transition-opacity duration-700 ease-in-out {{ $loop->first ? '' : 'pointer-events-none opacity-0' }}"
                            :class="{ 'opacity-100 z-10': active === {{ $loop->index }}, 'pointer-events-none opacity-0 z-0': active !== {{ $loop->index }} }"
                            x-bind:aria-hidden="(active !== {{ $loop->index }}).toString()"
                            role="group"
                            aria-roledescription="slayt"
                            aria-label="{{ $loop->iteration }} / {{ $loop->count }}"
                    >
                        {{-- Görsel varsa üzerine koyu lacivert karartma katmanı --}}
                        @if (! empty($featuredContent['image']))
                            {{-- Hafif genel ton + yalnızca metnin bulunduğu sol bölgede yumuşak geçiş --}}
                            <div class="absolute inset-0 bg-gradient-to-r from-[#0f172a]/75 via-[#0f172a]/30 to-transparent"></div>
                            <div class="absolute inset-x-0 bottom-0 h-1/3 bg-gradient-to-t from-[#0f172a]/45 to-transparent"></div>
                        @endif

                        {{-- Üst blok: kicker + başlık --}}
                        <div class="relative z-10">
                            <div class="flex items-center gap-2">
                                <span class="h-px w-6 shrink-0 bg-turquoise-400"></span>
                                <span class="text-xs font-semibold uppercase tracking-[0.2em] text-turquoise-300 drop-shadow-sm">
                                    {{ $featuredContent ? ($featuredContent['type_label'] ?? __($featuredContent['module'])) : __('Rapor ve Analizler') }}
                                </span>
                            </div>

                            <{{ $loop->first ? 'h1' : 'h2' }} class="mt-6 max-w-2xl text-3xl font-bold leading-tight [text-shadow:0_2px_12px_rgba(15,23,42,0.55)] sm:text-4xl lg:text-[2.75rem] lg:leading-[1.15]">
                                {{ $featuredContent['title'] ?? __('Mahallî idarelerin ortak sorunları için ortak akıl') }}
                            </{{ $loop->first ? 'h1' : 'h2' }}>
                        </div>

                        {{-- Alt blok: buton + tarih (solda), 360° rozeti (sağda) --}}
                        <div class="relative z-10 mt-10 flex flex-wrap items-end justify-between gap-x-6 gap-y-4 pb-1 pr-1">
                            <div class="flex flex-wrap items-center gap-x-6 gap-y-3">
                                <a href="{{ $featuredContent['url'] ?? lroute('reports.index') }}" x-bind:tabindex="active === {{ $loop->index }} ? 0 : -1" class="inline-flex shrink-0 items-center gap-2 rounded-lg bg-white px-5 py-2.5 text-sm font-semibold text-slate-900 hover:bg-slate-100">
                                    @if ($featuredContent)
                                        {{ match ($featuredContent['type']) {
                                            'report' => ! empty($featuredContent['is_analysis']) ? __('Analizi İncele') : __('Raporu İncele'),
                                            'news' => __('Haberi Oku'),
                                            'article' => __('Yazıyı Oku'),
                                            'event' => __('Etkinliği İncele'),
                                            default => __('İncele'),
                                        } }} →
                                    @else
                                        {{ __('Rapor ve analizleri incele') }} →
                                    @endif
                                </a>
                                @if (! empty($featuredContent['date']))
                                    <span class="shrink-0 text-sm text-white/80 drop-shadow-sm">{{ $featuredContent['date']->translatedFormat('j F Y') }}</span>
                                @endif
                            </div>

                            {{-- 360° etki analizi rozeti (yalnızca içerikte işaretliyse; koyu kare kutu, sağda) --}}
                            @if (! empty($featuredContent['has_360_badge']))
                                <div style="background-color: #0b1a2e;" class="mb-2 flex h-14 w-14 shrink-0 flex-col items-center justify-center rounded-lg border border-white/10 text-center leading-none">
                                    <span class="text-sm font-bold">{{ __('360°') }}</span>
                                    <span class="mt-1 text-[8px] font-medium text-white/60">{{ __('etki analizi') }}</span>
                                </div>
                            @endif
                        </div>
                    </div>

                    @endforeach

                    {{-- Nokta navigasyonu: kartın alt iç boşluğunda, alt orta hizada (içerikle çakışmaz) --}}
                    @if ($slides->count() > 1)
                        <div class="pointer-events-none absolute inset-x-0 bottom-3 z-20 flex justify-center lg:bottom-4">
                            <div class="pointer-events-auto flex items-center gap-2" role="tablist" aria-label="{{ __('Manşet slaytları') }}">
                                @foreach ($slides as $slide)
                                    <button
                                        type="button"
                                        role="tab"
                                        x-on:click="go({{ $loop->index }})"
                                        x-bind:aria-selected="(active === {{ $loop->index }}).toString()"
                                        aria-label="{{ $loop->iteration }}. {{ __('manşet') }}: {{ $slide['title'] ?? '' }}"
                                        class="h-2 rounded-full transition-all duration-300 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white {{ $loop->first ? 'w-6 bg-turquoise-400' : 'w-2 bg-white/40 hover:bg-white/70' }}"
                                        x-bind:class="{ 'w-6 bg-turquoise-400': active === {{ $loop->index }}, 'w-2 bg-white/40 hover:bg-white/70': active !== {{ $loop->index }} }"
                                    ></button>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>

                {{-- Sağ: 4'lü promosyon sütunu (3 kolonun kalan 1'i) --}}
                <div class="flex flex-col gap-4 lg:col-span-1">

                    {{-- Kart 1: Etkinlikler (yaklaşan etkinlik varsa onu, yoksa genel takvim erişimini gösterir) --}}
                    @if ($upcomingEvent)
                        <a href="{{ lroute('events.show', $upcomingEvent) }}" class="group flex items-center gap-4 rounded-2xl bg-gradient-to-br from-[#0891B2] to-[#0E7490] p-4 text-white shadow-sm ring-1 ring-white/10 transition hover:shadow-md hover:brightness-110">
                            <span class="flex h-12 w-12 shrink-0 flex-col items-center justify-center rounded-full bg-white text-[#0E7490] leading-none shadow-sm">
                                <span class="text-sm font-bold">{{ $upcomingEvent->starts_at->format('d') }}</span>
                                <span class="text-[10px] font-semibold uppercase">{{ mb_strtoupper((string) $upcomingEvent->starts_at->translatedFormat('M')) }}</span>
                            </span>
                            <span class="min-w-0">
                                <span class="block text-xs font-semibold uppercase tracking-wide text-cyan-100">{{ __('YAKLAŞAN ETKİNLİK') }}</span>
                                <span class="mt-0.5 block truncate font-semibold text-white">{{ $upcomingEvent->title }}</span>
                                <span class="mt-0.5 block text-xs font-medium text-cyan-50/90 group-hover:text-white">{{ $upcomingEvent->starts_at->translatedFormat('j F Y, H:i') }} →</span>
                            </span>
                        </a>
                    @else
                        <a href="{{ lroute('events.index') }}" class="group flex items-center gap-4 rounded-2xl bg-gradient-to-br from-[#0891B2] to-[#0E7490] p-4 text-white shadow-sm ring-1 ring-white/10 transition hover:shadow-md hover:brightness-110">
                            <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-white text-[#0E7490] shadow-sm">
                                <svg class="h-5 w-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="3" y="4.5" width="14" height="12" rx="2"/><path stroke-linecap="round" d="M3 8.5h14M7 3v3M13 3v3"/></svg>
                            </span>
                            <span class="min-w-0">
                                <span class="block text-xs font-semibold uppercase tracking-wide text-cyan-100">{{ __('ETKİNLİK TAKVİMİ') }}</span>
                                <span class="mt-0.5 block truncate font-semibold text-white">{{ __('Tüm etkinlikler ve arşiv') }}</span>
                                <span class="mt-0.5 block text-xs font-medium text-cyan-50/90 group-hover:text-white">{{ __('Takvimi görüntüle') }} →</span>
                            </span>
                        </a>
                    @endif

                    {{-- Kart 2: İK ve Kariyer --}}
                    <div class="rounded-2xl bg-turquoise-900 p-4 text-white">
                        <span class="inline-flex items-center rounded-full bg-white/10 px-2.5 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-turquoise-200">
                            {{ __('MAHALLÎ İDARELER İÇİN') }}
                        </span>
                        <p class="mt-2 font-semibold">{{ __('İnsan Kaynakları ve Kariyer') }}</p>
                        <div class="mt-3 flex flex-wrap gap-2">
                            <a href="{{ lroute('career.personnel-request') }}" class="rounded-full border border-white/20 px-2.5 py-1 text-xs font-medium hover:bg-white/10">
                                {{ __('Personel Talebi') }}
                            </a>
                            <a href="{{ lroute('career.transfer-network') }}" class="rounded-full border border-white/20 px-2.5 py-1 text-xs font-medium hover:bg-white/10">
                                {{ __('Nakil Ağı') }}
                            </a>
                            <a href="{{ lroute('career.job-internship') }}" class="rounded-full border border-white/20 px-2.5 py-1 text-xs font-medium hover:bg-white/10">
                                {{ __('İş / Staj') }}
                            </a>
                        </div>
                    </div>

                    {{-- Kart 3: Etkin Belediye Proje Yarışması --}}
                    <a href="https://etkinbelediye.com.tr" target="_blank" rel="noopener noreferrer" style="background-color: #8b1e3f;" class="group flex items-center justify-between gap-4 rounded-2xl p-4 text-white hover:brightness-110">
                        <span>
                            <span class="block text-xs font-semibold uppercase tracking-wide text-bordo-100">{{ __('BELEDİYE PROJE GÜNLERİ') }}</span>
                            <span class="mt-0.5 block font-semibold">{{ __('Etkin Belediye Proje Yarışması') }}<span class="sr-only"> ({{ __('yeni sekmede açılır') }})</span></span>
                        </span>
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-white/15 group-hover:bg-white/25">
                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M7.5 4.5l6 5.5-6 5.5"/></svg>
                        </span>
                    </a>

                    {{-- Kart 4: Mevzuat Takip Sistemi --}}
                    <a href="https://mevzuattakip.com.tr" target="_blank" rel="noopener noreferrer" class="group flex items-center justify-between gap-4 rounded-2xl bg-turquoise-500 p-4 text-white hover:bg-turquoise-600">
                        <span>
                            <span class="block text-xs font-semibold uppercase tracking-wide text-turquoise-50">{{ __('MEVZUAT DESTEĞİ') }}</span>
                            <span class="mt-0.5 block font-semibold">{{ __('Mevzuat Takip Sistemi') }}<span class="sr-only"> ({{ __('yeni sekmede açılır') }})</span></span>
                        </span>
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-white/15 group-hover:bg-white/25">
                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M7.5 4.5l6 5.5-6 5.5"/></svg>
                        </span>
                    </a>
                </div>
            </div>
        </x-container>
    </section>

    {{-- MİARGEM’den (Haberler) --}}
    <section style="background-color: #f5f7f6;" class="w-full py-14 sm:py-16">
        <x-container>

            {{-- Haberler --}}
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <div class="flex items-center gap-2">
                        <span class="h-px w-6 shrink-0 bg-turquoise-500"></span>
                        <span class="text-xs font-semibold uppercase tracking-[0.2em] text-turquoise-700">{{ __('GÜNCEL') }}</span>
                    </div>
                    <h2 class="mt-3 font-serif text-2xl font-bold text-navy-900 sm:text-3xl">{{ __('MİARGEM’den') }}</h2>
                </div>
                <a href="{{ lroute('news.index') }}" class="text-sm font-semibold text-turquoise-700 hover:text-turquoise-800 hover:underline">
                    {{ __('Tümünü Gör') }} →
                </a>
            </div>

            <div class="mt-8 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
                @forelse ($news as $item)
                    <a href="{{ $item['url'] }}" class="group flex h-full flex-col overflow-hidden rounded-xl bg-white shadow-sm hover:shadow-md">
                        {{-- Görsel alanı (görsel yoksa kurumsal lacivert yedek zemin) --}}
                        @if ($item['image'])
                            <img src="{{ $item['image'] }}" alt="{{ $item['title'] }}" loading="lazy" class="h-40 w-full shrink-0 object-cover" />
                        @else
                            <span style="background: linear-gradient(135deg, #061024 0%, #0c2b42 100%);" class="flex h-40 w-full shrink-0 items-center justify-center" aria-hidden="true">
                                <svg class="h-8 w-8 text-white/25" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><rect x="3" y="4" width="18" height="16" rx="2"/><path stroke-linecap="round" d="M7 9h10M7 13h10M7 17h6"/></svg>
                            </span>
                        @endif

                        {{-- İçerik: tarih + kategori üstte, başlık altta --}}
                        <span class="flex flex-1 flex-col p-5">
                            <span class="flex items-center gap-2 text-[11px] font-semibold uppercase tracking-wide">
                                @if ($item['date'])
                                    <span class="shrink-0 text-red-700">{{ mb_strtoupper((string) $item['date']->translatedFormat('j M')) }}</span>
                                @endif
                                @if ($item['date'])
                                    <span class="h-3 w-px shrink-0 bg-navy-200" aria-hidden="true"></span>
                                @endif
                                {{-- Yayının alt kategorisi: Haber / Duyuru / Açıklama / Rapor / Analiz … --}}
                                <span class="truncate text-turquoise-700">{{ $item['label'] }}</span>
                            </span>
                            <span class="mt-2 block text-base font-semibold leading-snug text-navy-900 group-hover:text-turquoise-700">{{ $item['title'] }}</span>
                        </span>
                    </a>
                @empty
                    <p class="col-span-full text-sm text-navy-500">{{ __('Henüz haber eklenmedi.') }}</p>
                @endforelse
            </div>
        </x-container>
    </section>

    {{-- Kurumsal Yaklaşım (Haberler ile Rapor ve Analizler arasında) --}}
    <section style="background-color: #f5f7f6;" class="w-full pb-14 sm:pb-16">
        <x-container>
            <div class="rounded-2xl bg-[#0a1120] p-8 text-gray-300 md:p-12">
                {{-- Üst başlık --}}
                <div class="flex items-center gap-3">
                    <span class="h-px w-8 shrink-0 bg-teal-400" aria-hidden="true"></span>
                    <span class="text-xs font-semibold uppercase tracking-[0.2em] text-teal-400">{{ __('KURUMSAL YAKLAŞIM') }}</span>
                </div>

                <h2 class="mt-5 text-2xl font-bold leading-tight tracking-tight text-white sm:text-3xl lg:whitespace-nowrap lg:text-[26px] xl:text-[32px]">
                    {{ __('Sorunu görünür kılan, veriye dayalı çözüm üreten merkez') }}
                </h2>
                <p class="mt-3 text-lg font-semibold text-teal-400">
                    {{ __('Ortak sorunları araştırıyor, uygulanabilir çözümler geliştiriyoruz.') }}
                </p>
                <p class="mt-4 w-full leading-relaxed text-gray-300">
                    {{ __('MİARGEM, mahallî idareler için bağımsız bir araştırma ve politika merkezidir. Hukuk, veri ve saha bilgisine dayalı çalışmalarıyla kurumsal kapasitenin ve kamu hizmetlerinin geliştirilmesine katkı sağlar.') }}
                </p>

                {{-- 6 aşamalı yöntem kartları --}}
                @php
                    $approachSteps = [
                        ['title' => 'Sorunun Belirlenmesi', 'desc' => 'Mahallî idarelerin ve görevlilerinin ortak sorunlarını ve gelişim ihtiyaçlarını belirliyoruz.'],
                        ['title' => 'Araştırma ve Analiz', 'desc' => 'Hukuk, veri ve saha bilgisiyle doğruluyor; etkileri ölçüyor, farklı uygulamaları karşılaştırıyoruz.'],
                        ['title' => 'Çözüm Geliştirme', 'desc' => 'Politika, mevzuat ve sistem seçeneklerini uygulanabilirlik, maliyet ve etki bakımından değerlendiriyoruz.'],
                        ['title' => 'Önerinin Hazırlanması', 'desc' => 'Çözümü gerekçeli düzenleme metinlerine, modellere ve standartlara dönüştürüyoruz.'],
                        ['title' => 'Karar Süreçlerine Katkı', 'desc' => 'Paydaşlarla değerlendirdiğimiz önerileri, kurumsal onayın ardından ilgili karar mercilerine sunuyoruz.'],
                        ['title' => 'İzleme ve Öğrenme', 'desc' => 'Önerilerin mevzuata ve uygulamaya yansımalarını izliyor, sonuçları raporlayarak kurumsal hafızaya aktarıyoruz.'],
                    ];
                @endphp
                <div class="mt-10 grid grid-cols-1 gap-4 md:grid-cols-3">
                    @foreach ($approachSteps as $step)
                        <div class="flex h-full flex-col rounded-xl border border-slate-700 bg-slate-800/50 p-6 transition hover:border-teal-900/50 hover:bg-slate-800/70">
                            <span class="text-sm font-bold text-teal-400">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                            <h3 class="mt-2 text-base font-semibold text-white">{{ __($step['title']) }}</h3>
                            <p class="mt-2 text-sm leading-relaxed text-gray-300">{{ __($step['desc']) }}</p>
                        </div>
                    @endforeach
                </div>

                {{-- Alt bilgi şeridi --}}
                <p class="mt-8 border-t border-slate-700 pt-5 text-sm leading-relaxed">
                    <span class="font-semibold text-teal-400">{{ __('YÖNTEMİN AYRINTILARI') }} |</span>
                    <span class="text-gray-300">{{ __('Sorunu toplama, doğrulama ve ölçme; hukukî inceleme ve karşılaştırma; seçenek geliştirme ve düzenleme metni hazırlama; paydaşlarla değerlendirme ve kurumsal onay; karar vericilere sunma ve kamuoyuna açıklama; sonuçları izleme.') }}</span>
                </p>
            </div>
        </x-container>
    </section>

    {{-- Rapor ve Analizler --}}
    <section style="background-color: #f5f7f6;" class="w-full py-14 sm:py-16">
        <x-container>

            <div class="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <div class="flex items-center gap-2">
                        <span class="h-px w-6 shrink-0 bg-turquoise-500"></span>
                        <span class="text-xs font-semibold uppercase tracking-[0.2em] text-turquoise-700">{{ __('SEÇKİ') }}</span>
                    </div>
                    <h2 class="mt-3 font-serif text-2xl font-bold text-navy-900 sm:text-3xl">{{ __('Rapor ve Analizler') }}</h2>
                </div>
                <a href="{{ lroute('reports.index') }}" class="text-sm font-semibold text-turquoise-700 hover:text-turquoise-800 hover:underline">
                    {{ __('Tüm rapor ve analizler') }} →
                </a>
            </div>

            <div class="mt-8 grid grid-cols-1 gap-6 lg:grid-cols-3">
                @php
                    $reportStrips = ['#072e4f', '#0c9299', '#9f1e3b'];
                @endphp

                @forelse ($featuredReports as $report)
                    <a href="{{ lroute('reports.show', $report) }}" class="group flex overflow-hidden rounded-xl bg-white shadow-sm hover:shadow-md">
                        <div style="background-color: {{ $reportStrips[$loop->index % count($reportStrips)] }};" class="flex w-16 shrink-0 items-start justify-center pt-5 sm:w-20">
                            <span class="text-3xl font-extrabold text-white">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                        </div>
                        <div class="min-w-0 flex-1">
                            @if ($report->featured_image)
                                <img src="{{ asset('storage/'.$report->featured_image) }}" alt="" loading="lazy" class="h-40 w-full object-cover" />
                            @endif
                            <div class="p-5">
                            <span class="block text-[11px] font-semibold tracking-wide text-turquoise-700">
                                {{ $report->type_label }}
                                @if ($report->category?->name ?? $report->category_label)
                                    <span class="font-medium text-navy-400"> · {{ $report->category?->name ?? $report->category_label }}</span>
                                @endif
                            </span>
                            <h3 class="mt-2 text-base font-semibold text-navy-900 group-hover:text-turquoise-700">{{ $report->title }}</h3>
                            <p class="mt-2 text-sm leading-relaxed text-navy-600">{{ \Illuminate\Support\Str::limit(strip_tags((string) $report->lead), 160) }}</p>
                            </div>
                        </div>
                    </a>
                @empty
                    <p class="col-span-full text-sm text-navy-500">{{ __('Henüz rapor eklenmedi.') }}</p>
                @endforelse
            </div>
        </x-container>
    </section>

    {{-- Politika ve Mevzuat --}}
    <section style="background-color: #f5f7f6;" class="w-full py-14 sm:py-16">
        <x-container>
            <div style="background-color: #f6f1eb;" class="rounded-2xl p-8 lg:p-12">
                <div class="grid grid-cols-1 items-center gap-8 lg:grid-cols-12">

                    {{-- Sol sütun: metin alanı --}}
                    <div class="lg:col-span-5">
                        <div class="flex items-center gap-2">
                            <span class="h-px w-6 shrink-0 bg-bordo-500"></span>
                            <span class="text-xs font-semibold uppercase tracking-[0.2em] text-bordo-700">
                                {{ __('Politika ve Mevzuat') }}
                            </span>
                        </div>
                        <h2 class="mt-5 max-w-md font-serif text-2xl font-bold leading-snug text-navy-900 sm:text-3xl">
                            {{ __('Düzenleme yapılmadan önce etkisini görünür kılmak') }}
                        </h2>
                        <p class="mt-4 max-w-md text-sm leading-relaxed text-navy-600">
                            {{ __('Belediyeleri etkileyen düzenlemeleri görev, maliyet, personel ve uygulama sonuçları bakımından değerlendiriyoruz.') }}
                        </p>
                    </div>

                    {{-- Sağ sütun: bağlantı satırları --}}
                    <div class="lg:col-span-7">
                        @php
                            $policyLinks = [
                                ['label' => 'Mevzuat Etki Notları', 'type' => 'mevzuat_etki_notu'],
                                ['label' => 'Düzenleme Önerileri', 'type' => 'duzenleme_onerisi'],
                                ['label' => 'Politika Gündemi', 'type' => 'politika_gundemi'],
                            ];
                        @endphp

                        <div class="divide-y divide-navy-900/10">
                            @foreach ($policyLinks as $link)
                                <a href="{{ lroute('policy.index', ['type' => $link['type']]) }}" class="group flex items-center justify-between py-5 first:pt-0 last:pb-0">
                                    <span class="text-lg font-semibold text-navy-900 group-hover:text-bordo-700">{{ __($link['label']) }}</span>
                                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-white text-navy-900 group-hover:bg-bordo-600 group-hover:text-white">
                                        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M7.5 4.5l6 5.5-6 5.5"/></svg>
                                    </span>
                                </a>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </x-container>
    </section>

    {{-- Yazılar --}}
    <section style="background-color: #f5f7f6;" class="w-full py-14 sm:py-16">
        <x-container>

            <div class="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <div class="flex items-center gap-2">
                        <span class="h-px w-6 shrink-0 bg-turquoise-500"></span>
                        <span class="text-xs font-semibold uppercase tracking-[0.2em] text-turquoise-700">{{ __('MİARGEM Perspektif') }}</span>
                    </div>
                    <h2 class="mt-3 font-serif text-2xl font-bold text-navy-900 sm:text-3xl">{{ __('Yazılar') }}</h2>
                </div>
                <a href="{{ lroute('articles.index') }}" class="text-sm font-semibold text-turquoise-700 hover:text-turquoise-800 hover:underline">
                    {{ __('Tüm yazılar') }} →
                </a>
            </div>

            <div class="mt-8 grid grid-cols-1 gap-6 lg:grid-cols-3">
                @forelse ($featuredArticles as $article)
                    @php
                        $authorName = $article->author?->name ?? __('MİARGEM');
                    @endphp
                    <a href="{{ lroute('articles.show', $article) }}" class="group flex h-full flex-col gap-5 overflow-hidden rounded-xl bg-white p-6 shadow-sm hover:shadow-md">
                        @if ($article->featured_image)
                            <img src="{{ asset('storage/'.$article->featured_image) }}" alt="" loading="lazy" class="-mx-6 -mt-6 h-40 w-[calc(100%+3rem)] max-w-none object-cover" />
                        @endif
                        <div class="flex items-center gap-4">
                            <x-author-avatar :author="$article->author" :name="$authorName" size="2xl" />
                            <span class="min-w-0 text-sm font-semibold leading-snug text-navy-800">{{ $authorName }}</span>
                        </div>

                        <h3 class="text-lg font-bold leading-snug text-navy-900 group-hover:text-turquoise-700">
                            {{ $article->title }}
                        </h3>

                        <span class="mt-auto text-xs font-medium text-navy-500">
                            {{ $article->reading_time }}
                        </span>
                    </a>
                @empty
                    <p class="col-span-full text-sm text-navy-500">{{ __('Henüz yazı eklenmedi.') }}</p>
                @endforelse
            </div>
        </x-container>
    </section>

    {{-- MİARGEM TV: YouTube kanalındaki son 4 video (Yazılar bölümünün altında) --}}
    @if (! empty($youtubeVideos))
        <section style="background-color: #f5f7f6;" class="w-full py-14 sm:py-16" aria-labelledby="miargem-tv-heading">
            <x-container>
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="h-px w-6 shrink-0 bg-turquoise-500"></span>
                            <span class="text-xs font-semibold uppercase tracking-[0.2em] text-turquoise-700">{{ __('MİARGEM TV') }}</span>
                        </div>
                        <h2 id="miargem-tv-heading" class="mt-3 font-serif text-2xl font-bold text-navy-900 sm:text-3xl">{{ __('YouTube Yayınları') }}</h2>
                    </div>
                    <a href="{{ $youtubeChannelUrl }}" target="_blank" rel="noopener noreferrer" class="text-sm font-semibold text-turquoise-700 hover:text-turquoise-800 hover:underline">
                        {{ __('Kanalı Gör') }} →<span class="sr-only"> ({{ __('yeni sekmede açılır') }})</span>
                    </a>
                </div>

                <div class="mt-8 grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ($youtubeVideos as $video)
                        <a href="{{ $video['url'] }}" target="_blank" rel="noopener noreferrer" class="group flex h-full flex-col overflow-hidden rounded-xl bg-white shadow-sm hover:shadow-md">
                            <span class="relative block aspect-video overflow-hidden bg-navy-900">
                                <img src="{{ $video['thumbnail'] }}" alt="" loading="lazy" class="h-full w-full object-cover transition duration-300 group-hover:scale-105" />
                                <span class="absolute inset-0 bg-[#0f172a]/10 transition group-hover:bg-[#0f172a]/30" aria-hidden="true"></span>
                                {{-- Oynat ikonu --}}
                                <span class="absolute inset-0 flex items-center justify-center" aria-hidden="true">
                                    <span class="flex h-12 w-16 items-center justify-center rounded-2xl bg-[#0f172a]/70 shadow-lg ring-1 ring-white/20 transition duration-300 group-hover:scale-110 group-hover:bg-red-600">
                                        <svg class="ml-0.5 h-6 w-6 text-white" viewBox="0 0 24 24" fill="currentColor"><path d="M8 5.14v13.72a1 1 0 001.5.86l11-6.86a1 1 0 000-1.72l-11-6.86A1 1 0 008 5.14z"/></svg>
                                    </span>
                                </span>
                            </span>
                            <span class="flex flex-1 flex-col p-5">
                                <span class="line-clamp-2 text-base font-semibold leading-snug text-navy-900 group-hover:text-turquoise-700">{{ $video['title'] }}</span>
                                @if ($video['published_at'])
                                    <time datetime="{{ $video['published_iso'] }}" class="mt-auto pt-3 text-xs font-medium text-navy-500">{{ $video['published_at'] }}</time>
                                @endif
                                <span class="sr-only">({{ __('YouTube’da yeni sekmede açılır') }})</span>
                            </span>
                        </a>
                    @endforeach
                </div>
            </x-container>
        </section>
    @endif

    {{-- Proje/Sistem Kartları + Bülten --}}
    <section style="background-color: #f5f7f6;" class="w-full py-14 sm:py-16">
        <x-container>

            {{-- Yan yana 2 büyük kart --}}
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">

                {{-- Sol kart: Etkin Belediye Proje Yarışması --}}
                <a href="https://etkinbelediye.com.tr" target="_blank" rel="noopener noreferrer" style="background-color: #b72a4c;" class="group flex flex-col justify-between rounded-2xl p-8 text-white hover:brightness-110 lg:p-10">
                    <div>
                        <div class="flex items-center gap-3">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-white/15 text-lg font-bold">E</span>
                            <span class="text-xs font-semibold uppercase tracking-[0.2em] text-white/70">{{ __('BELEDİYE PROJE GÜNLERİ') }}</span>
                        </div>
                        <h3 class="mt-5 text-2xl font-bold leading-snug sm:text-3xl">{{ __('Etkin Belediye Proje Yarışması') }}<span class="sr-only"> ({{ __('yeni sekmede açılır') }})</span></h3>
                        <p class="mt-3 max-w-md text-sm leading-relaxed text-white/75">
                            {{ __('Yerel yönetimlerin yenilikçi, sürdürülebilir ve katılımcı projelerini ödüllendiren yıllık yarışma programına katılın.') }}
                        </p>
                    </div>
                    <span class="mt-8 inline-flex items-center gap-2 text-sm font-semibold">
                        {{ __('İncele') }}
                        <span class="flex h-8 w-8 items-center justify-center rounded-full bg-white/15 group-hover:bg-white/25">
                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M7.5 4.5l6 5.5-6 5.5"/></svg>
                        </span>
                    </span>
                </a>

                {{-- Sağ kart: Mevzuat Takip Sistemi --}}
                <a href="https://mevzuattakip.com.tr" target="_blank" rel="noopener noreferrer" style="background-color: #0f9da1;" class="group flex flex-col justify-between rounded-2xl p-8 text-white hover:brightness-110 lg:p-10">
                    <div>
                        <div class="flex items-center gap-3">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-white/15 text-lg font-bold">M</span>
                            <span class="text-xs font-semibold uppercase tracking-[0.2em] text-white/70">{{ __('MEVZUAT DESTEĞİ') }}</span>
                        </div>
                        <h3 class="mt-5 text-2xl font-bold leading-snug sm:text-3xl">{{ __('Mevzuat Takip Sistemi') }}<span class="sr-only"> ({{ __('yeni sekmede açılır') }})</span></h3>
                        <p class="mt-3 max-w-md text-sm leading-relaxed text-white/75">
                            {{ __('Belediyeleri ilgilendiren mevzuat değişikliklerini erken uyarı ile takip eden sisteme erişin.') }}
                        </p>
                    </div>
                    <span class="mt-8 inline-flex items-center gap-2 text-sm font-semibold">
                        {{ __('İncele') }}
                        <span class="flex h-8 w-8 items-center justify-center rounded-full bg-white/15 group-hover:bg-white/25">
                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M7.5 4.5l6 5.5-6 5.5"/></svg>
                        </span>
                    </span>
                </a>
            </div>

            {{-- Bülten / e-posta kayıt bandı --}}
            <div id="newsletter-signup" style="background-color: #0f9da1;" class="mt-6 scroll-mt-24 rounded-2xl p-8 text-white lg:p-10">
                <div class="grid grid-cols-1 items-center gap-6 lg:grid-cols-2">
                    <div>
                        <span class="text-xs font-semibold uppercase tracking-[0.2em] text-white/70">{{ __('MİARGEM Bülteni') }}</span>
                        <h3 class="mt-2 text-2xl font-bold leading-snug sm:text-3xl">{{ __('Çalışmalarımızdan haberdar olun') }}</h3>
                    </div>

                    <div>
                        {{-- Bildirimler: başarı (yeşil) / hata (kırmızı) --}}
                        @if (session('success'))
                            <div role="status" class="mb-3 flex items-start gap-2.5 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800 shadow-sm">
                                <svg class="mt-0.5 h-4 w-4 shrink-0 text-emerald-600" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.7-9.3a1 1 0 00-1.4-1.4L9 10.6 7.7 9.3a1 1 0 00-1.4 1.4l2 2a1 1 0 001.4 0l4-4z" clip-rule="evenodd"/></svg>
                                <span>{{ session('success') }}</span>
                            </div>
                        @endif
                        @if ($errors->newsletter->any())
                            <div role="alert" class="mb-3 flex items-start gap-2.5 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-800 shadow-sm">
                                <svg class="mt-0.5 h-4 w-4 shrink-0 text-red-600" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM9 6a1 1 0 112 0v4a1 1 0 11-2 0V6zm1 8.25a1.25 1.25 0 100-2.5 1.25 1.25 0 000 2.5z" clip-rule="evenodd"/></svg>
                                <span>{{ $errors->newsletter->first('email') }}</span>
                            </div>
                        @endif

                        <form action="{{ lroute('newsletter.store') }}" method="POST" class="flex flex-col gap-3 sm:flex-row">
                            @csrf
                            <label for="home-newsletter-email" class="sr-only">{{ __('E-posta adresiniz') }}</label>
                            <input
                                id="home-newsletter-email"
                                type="email"
                                name="email"
                                value="{{ $errors->newsletter->any() ? old('email') : '' }}"
                                required
                                placeholder="{{ __('E-posta adresiniz...') }}"
                                @if ($errors->newsletter->any()) aria-invalid="true" @endif
                                class="w-full rounded-lg border-0 bg-white px-4 py-3 text-sm text-navy-900 placeholder:text-navy-400 focus-visible:outline focus-visible:outline-2 focus-visible:outline-navy-900"
                            />
                            <button type="submit" class="inline-flex shrink-0 items-center justify-center gap-2 rounded-lg bg-turquoise-900 px-5 py-3 text-sm font-semibold text-white hover:bg-turquoise-700">
                                {{ __('Abone ol') }} →
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </x-container>
    </section>
</x-layout>
