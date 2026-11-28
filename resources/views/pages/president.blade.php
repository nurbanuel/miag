@php
// Kurumsal sayfasıyla aynı tipografi ve kolon yapısı.
$h2 = 'text-2xl font-bold text-teal-700';
$prose = 'prose max-w-none leading-relaxed text-gray-700 prose-p:my-4 prose-p:leading-relaxed prose-headings:text-gray-900 prose-a:text-teal-700 prose-strong:text-gray-900 prose-li:my-1';
$sections = collect([
    ['id' => 'baskanin-ozgecmisi', 'title' => __('Başkanın Özgeçmişi'), 'body' => $resume?->content],
    ['id' => 'baskanin-mesaji', 'title' => __('Başkanın Mesajı'), 'body' => $resume?->message],
]);
$hasBody = fn ($body) => filled(trim(strip_tags((string) $body)));
@endphp

<x-layout title="{{ __('Başkan') }}">
    <div class="mx-auto max-w-7xl px-4 py-12 lg:px-8">
        <nav class="mb-6 text-sm text-gray-500" aria-label="{{ __('Sayfa konumu') }}">
            <a href="{{ lroute('home') }}" class="hover:text-teal-700">{{ __('Ana Sayfa') }}</a>
            <span class="mx-1.5">/</span>
            <span class="text-gray-800">{{ __('Başkan') }}</span>
        </nav>

        <header class="mb-12 border-b border-gray-200 pb-8">
            <h1 class="text-3xl font-bold text-gray-900 sm:text-4xl">{{ __('Başkan') }}</h1>
            @if ($resume)
                <p class="mt-2 text-lg text-teal-700">{{ $resume->full_name }}@if ($resume->title) · {{ $resume->title }}@endif</p>
            @endif
        </header>

        @if ($resume)
            <div
                class="flex flex-col gap-12 lg:flex-row"
                x-data="{
                    active: '{{ $sections->first()['id'] }}',
                    ids: @js($sections->pluck('id')),
                    lockedUntil: 0,
                    init() {
                        // Aktif bölüm: üst kenarı ekranın üst %35'ine ulaşmış son bölüm; sayfa sonunda son bölüm.
                        let ticking = false;
                        const update = () => {
                            ticking = false;
                            if (Date.now() < this.lockedUntil) return;
                            const line = window.innerHeight * 0.35;
                            let current = this.ids[0];
                            this.ids.forEach((id) => {
                                const el = document.getElementById(id);
                                if (el && el.getBoundingClientRect().top <= line) current = id;
                            });
                            if (window.innerHeight + window.scrollY >= document.documentElement.scrollHeight - 4) {
                                current = this.ids[this.ids.length - 1];
                            }
                            this.active = current;
                        };
                        window.addEventListener('scroll', () => { if (! ticking) { ticking = true; requestAnimationFrame(update); } }, { passive: true });

                        if (location.hash && this.ids.includes(location.hash.slice(1))) {
                            this.active = location.hash.slice(1);
                        } else {
                            update();
                        }
                    },
                    go(id) {
                        this.active = id;
                        this.lockedUntil = Date.now() + 1200; // yumuşak kaydırma sürerken tıklanan başlık aktif kalır
                        document.getElementById(id)?.scrollIntoView({ behavior: 'smooth', block: 'start' });
                        history.replaceState(null, '', '#' + id);
                    },
                }"
            >
                {{-- Sol kolon: sabit menü (Kurumsal sayfasındaki İçindekiler ile aynı stil) --}}
                <aside class="lg:sticky lg:top-24 lg:h-max lg:w-1/4">
                    <nav aria-label="{{ __('İçindekiler') }}" class="rounded-lg border border-gray-200 bg-gray-50 p-5">
                        <p class="mb-3 text-xs font-semibold uppercase tracking-wider text-gray-500">{{ __('İçindekiler') }}</p>
                        <ol class="space-y-1 text-sm">
                            @foreach ($sections as $section)
                                <li>
                                    <a
                                        href="#{{ $section['id'] }}"
                                        x-on:click.prevent="go('{{ $section['id'] }}')"
                                        class="flex gap-2 rounded-md px-2 py-1.5 text-gray-700 hover:bg-white hover:text-teal-700 {{ $loop->first ? 'bg-white font-semibold text-teal-700 shadow-sm' : '' }}"
                                        x-bind:class="{ 'bg-white font-semibold text-teal-700 shadow-sm': active === '{{ $section['id'] }}', 'font-normal shadow-none': active !== '{{ $section['id'] }}' }"
                                        x-bind:aria-current="active === '{{ $section['id'] }}' ? 'true' : null"
                                    >
                                        <span class="w-5 shrink-0 text-right font-semibold text-teal-700">{{ $loop->iteration }}.</span>
                                        <span>{{ $section['title'] }}</span>
                                    </a>
                                </li>
                            @endforeach
                        </ol>
                    </nav>
                </aside>

                {{-- Sağ kolon: içerik --}}
                <div class="space-y-16 lg:w-3/4">
                    @foreach ($sections as $section)
                        <section id="{{ $section['id'] }}" class="scroll-mt-28">
                            <h2 class="{{ $h2 }}">{{ $section['title'] }}</h2>

                            @if ($section['id'] === 'baskanin-ozgecmisi')
                                {{-- Başkan fotoğrafı ve unvan kartı --}}
                                <div class="mt-6 flex flex-col gap-5 rounded-lg border border-gray-200 bg-white p-5 shadow-sm sm:flex-row sm:items-center">
                                    @if ($resume->image)
                                        <img src="{{ asset('storage/'.$resume->image) }}" alt="{{ $resume->full_name }}" class="h-56 w-44 shrink-0 rounded-lg object-cover shadow-sm ring-1 ring-gray-200" />
                                    @else
                                        <div class="flex h-56 w-44 shrink-0 items-center justify-center rounded-lg bg-gray-50 text-gray-400 ring-1 ring-gray-200" aria-hidden="true">
                                            <svg class="h-16 w-16" fill="currentColor" viewBox="0 0 24 24"><path d="M12 12a5 5 0 1 0 0-10 5 5 0 0 0 0 10Zm0 2c-4.42 0-8 2.24-8 5v1h16v-1c0-2.76-3.58-5-8-5Z" /></svg>
                                        </div>
                                    @endif
                                    <div class="border-l-4 border-teal-600 pl-4">
                                        <p class="text-xl font-bold text-gray-900">{{ $resume->full_name }}</p>
                                        @if ($resume->title)
                                            <p class="mt-1 text-sm text-gray-600">{{ $resume->title }}</p>
                                        @endif
                                    </div>
                                </div>
                            @endif

                            @if ($hasBody($section['body']))
                                <div class="{{ $prose }} mt-6">{!! $section['body'] !!}</div>
                            @else
                                <p class="mt-6 rounded-lg border border-dashed border-gray-300 bg-gray-50 p-5 text-sm text-gray-500">{{ __('Bu bölümün içeriği yakında yayımlanacaktır.') }}</p>
                            @endif
                        </section>
                    @endforeach
                </div>
            </div>
        @else
            <p class="text-gray-500">{{ __('Başkan bilgileri henüz yayımlanmamıştır.') }}</p>
        @endif
    </div>
</x-layout>
