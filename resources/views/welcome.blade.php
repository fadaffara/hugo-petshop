@php
    $resolvedSetting = $setting ?? (\Illuminate\Support\Facades\Schema::hasTable('settings')
        ? \App\Models\Setting::current()
        : null);
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="color-scheme" content="light">
        <title>{{ $resolvedSetting->shop_name ?? 'Hugo Petshop' }}</title>
        <x-favicon />

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">
        <link href="https://api.fontshare.com/v2/css?f[]=cabinet-grotesk@700,800&display=swap" rel="stylesheet">

        @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
            @vite(['resources/css/app.css', 'resources/js/app.js'])
        @endif
    </head>
    <body id="top" class="min-h-screen overflow-x-hidden bg-bg-page font-sans text-text-primary antialiased">
        @if (! file_exists(public_path('build/manifest.json')) && ! file_exists(public_path('hot')))
            <p class="border-b border-border-default bg-bg-surface px-4 py-3 text-ui-caption text-text-secondary">
                Run <code>npm run dev</code> or <code>npm run build</code> to load the full landing page styles.
            </p>
        @endif

        <x-landing.navbar />

        <main class="mx-auto min-h-screen max-w-[1440px] px-4 pt-2 sm:px-6 lg:px-10">
            <x-landing.hero />
            <x-landing.about />
            <x-landing.services :setting="$resolvedSetting" />
            <x-landing.gallery :galleries="$galleries ?? null" />
            <x-landing.why-choose-us />
            <x-landing.reviews />
            <x-landing.faq :setting="$resolvedSetting" />
        </main>
        <x-landing.footer :setting="$resolvedSetting" />
    </body>
</html>