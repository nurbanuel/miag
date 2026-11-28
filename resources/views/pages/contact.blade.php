@php
$address = $siteSettings?->contact_address;
$email = $siteSettings?->contact_email;
$phone = $siteSettings?->contact_phone;
$phoneHref = $siteSettings?->contact_phone_href;
$socials = $siteSettings?->socialLinks() ?? [];
$mapQuery = $address ? 'https://www.google.com/maps/search/?api=1&query='.urlencode($address) : null;
$card = 'flex h-full flex-col rounded-2xl border border-navy-100 bg-white p-6 shadow-sm transition hover:border-turquoise-200 hover:shadow-md';
$iconWrap = 'flex h-12 w-12 shrink-0 items-center justify-center rounded-xl';
@endphp

<x-layout :title="__('İletişim')">
    <div class="border-b border-navy-100 bg-navy-50/60">
        <x-container class="py-10 sm:py-12">
            <nav class="mb-4 text-sm text-navy-500" aria-label="{{ __('Sayfa konumu') }}">
                <a href="{{ lroute('home') }}" class="hover:text-turquoise-700">{{ __('Ana Sayfa') }}</a>
                <span class="mx-1.5">/</span>
                <span class="text-navy-800">{{ __('İletişim') }}</span>
            </nav>
            <p class="text-xs font-semibold uppercase tracking-[0.2em] text-turquoise-700">{{ __('MİARGEM') }}</p>
            <h1 class="mt-2 text-3xl font-bold text-navy-900 sm:text-4xl">{{ __('İletişim') }}</h1>
            <p class="mt-3 max-w-2xl text-navy-600">{{ __('Sorularınız, görüşleriniz ve iş birliği talepleriniz için bize aşağıdaki kanallardan ulaşabilirsiniz.') }}</p>
            <div class="mt-4 h-1 w-16 rounded-full bg-[#8b1e3f]"></div>
        </x-container>
    </div>

    <x-container class="py-10 sm:py-14">
        <div class="grid gap-6 md:grid-cols-3">
            {{-- Adres --}}
            @if (filled($address))
                <div class="{{ $card }}">
                    <span class="{{ $iconWrap }} bg-[#8b1e3f]/10 text-[#8b1e3f]">
                        <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z"/></svg>
                    </span>
                    <h2 class="mt-4 text-sm font-semibold uppercase tracking-wide text-navy-500">{{ __('Adres') }}</h2>
                    <address class="mt-2 flex-1 whitespace-pre-line text-lg font-medium not-italic leading-relaxed text-navy-900">{{ $address }}</address>
                    <a href="{{ $mapQuery }}" target="_blank" rel="noopener noreferrer" class="mt-4 inline-flex items-center gap-1 text-sm font-semibold text-turquoise-700 hover:text-turquoise-800 hover:underline">
                        {{ __('Haritada göster') }} <span aria-hidden="true">↗</span><span class="sr-only"> ({{ __('yeni sekmede açılır') }})</span>
                    </a>
                </div>
            @endif

            {{-- E-posta --}}
            @if (filled($email))
                <div class="{{ $card }}">
                    <span class="{{ $iconWrap }} bg-turquoise-50 text-turquoise-700">
                        <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 01-2.25 2.25h-15a2.25 2.25 0 01-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25m19.5 0v.243a2.25 2.25 0 01-1.07 1.916l-7.5 4.615a2.25 2.25 0 01-2.36 0L3.32 8.91a2.25 2.25 0 01-1.07-1.916V6.75"/></svg>
                    </span>
                    <h2 class="mt-4 text-sm font-semibold uppercase tracking-wide text-navy-500">{{ __('E-posta') }}</h2>
                    <a href="mailto:{{ $email }}" class="mt-2 flex-1 break-all text-lg font-medium text-navy-900 hover:text-turquoise-700">{{ $email }}</a>
                    <a href="mailto:{{ $email }}" class="mt-4 inline-flex items-center gap-1 text-sm font-semibold text-turquoise-700 hover:text-turquoise-800 hover:underline">{{ __('E-posta gönder') }} <span aria-hidden="true">→</span></a>
                </div>
            @endif

            {{-- Telefon --}}
            @if (filled($phone))
                <div class="{{ $card }}">
                    <span class="{{ $iconWrap }} bg-navy-100 text-navy-700">
                        <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 6.75c0 8.284 6.716 15 15 15h2.25a2.25 2.25 0 002.25-2.25v-1.372c0-.516-.351-.966-.852-1.091l-4.423-1.106c-.44-.11-.902.055-1.173.417l-.97 1.293c-.282.376-.769.542-1.21.38a12.035 12.035 0 01-7.143-7.143c-.162-.441.004-.928.38-1.21l1.293-.97c.363-.271.527-.734.417-1.173L6.963 3.102a1.125 1.125 0 00-1.091-.852H4.5A2.25 2.25 0 002.25 4.5v2.25z"/></svg>
                    </span>
                    <h2 class="mt-4 text-sm font-semibold uppercase tracking-wide text-navy-500">{{ __('Telefon') }}</h2>
                    <a href="tel:{{ $phoneHref }}" class="mt-2 flex-1 text-lg font-medium text-navy-900 hover:text-turquoise-700">{{ $phone }}</a>
                    <a href="tel:{{ $phoneHref }}" class="mt-4 inline-flex items-center gap-1 text-sm font-semibold text-turquoise-700 hover:text-turquoise-800 hover:underline">{{ __('Hemen ara') }} <span aria-hidden="true">→</span></a>
                </div>
            @endif
        </div>

        {{-- Sosyal medya --}}
        @if (count($socials))
            <section class="mt-10 rounded-2xl bg-[#0a1120] p-6 text-white sm:p-8" aria-labelledby="social-heading">
                <div class="flex items-center gap-3">
                    <span class="h-px w-8 shrink-0 bg-turquoise-400" aria-hidden="true"></span>
                    <h2 id="social-heading" class="text-xs font-semibold uppercase tracking-[0.2em] text-turquoise-300">{{ __('Sosyal Medya Hesapları') }}</h2>
                </div>
                <ul class="mt-6 grid gap-4 sm:grid-cols-3">
                    @foreach ($socials as $social)
                        <li>
                            <a href="{{ $social['url'] }}" target="_blank" rel="noopener noreferrer" class="group flex items-center gap-4 rounded-xl border border-white/10 bg-white/5 p-4 transition hover:border-turquoise-400/50 hover:bg-white/10">
                                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-white/10 text-white group-hover:bg-turquoise-500">
                                    @include('partials.social-icon', ['network' => $social['key'], 'class' => 'h-5 w-5'])
                                </span>
                                <span class="min-w-0">
                                    <span class="block text-sm font-semibold text-white">{{ $social['label'] }}</span>
                                    <span class="block truncate text-sm text-slate-300">{{ $social['label'] }}: {{ $social['handle'] }}</span>
                                </span>
                                <span class="sr-only">({{ __('yeni sekmede açılır') }})</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif
    </x-container>
</x-layout>
