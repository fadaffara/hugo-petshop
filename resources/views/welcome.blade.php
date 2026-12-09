@php
    $colorGroups = [
        'Brand palette' => [
            ['name' => 'Yellow 50', 'token' => '--color-brand-yellow-50', 'hex' => '#fef6e7'],
            ['name' => 'Yellow 100', 'token' => '--color-brand-yellow-100', 'hex' => '#fdebc6'],
            ['name' => 'Yellow 200', 'token' => '--color-brand-yellow-200', 'hex' => '#fbdb98'],
            ['name' => 'Yellow 300', 'token' => '--color-brand-yellow-300', 'hex' => '#faca6a'],
            ['name' => 'Yellow 400', 'token' => '--color-brand-yellow-400', 'hex' => '#f8bf54'],
            ['name' => 'Yellow 500', 'token' => '--color-brand-yellow-500', 'hex' => '#f7b642'],
            ['name' => 'Yellow 600', 'token' => '--color-brand-yellow-600', 'hex' => '#e9a22a'],
            ['name' => 'Yellow 700', 'token' => '--color-brand-yellow-700', 'hex' => '#b87a12'],
            ['name' => 'Yellow 800', 'token' => '--color-brand-yellow-800', 'hex' => '#8a5b0d'],
            ['name' => 'Yellow 900', 'token' => '--color-brand-yellow-900', 'hex' => '#5c3d09'],
            ['name' => 'Neutral 0', 'token' => '--color-neutral-0', 'hex' => '#ffffff'],
            ['name' => 'Neutral 50', 'token' => '--color-neutral-50', 'hex' => '#faf8f4'],
            ['name' => 'Neutral 100', 'token' => '--color-neutral-100', 'hex' => '#f2efe9'],
            ['name' => 'Neutral 200', 'token' => '--color-neutral-200', 'hex' => '#e4e0d8'],
            ['name' => 'Neutral 300', 'token' => '--color-neutral-300', 'hex' => '#cfcac0'],
            ['name' => 'Neutral 400', 'token' => '--color-neutral-400', 'hex' => '#a8a298'],
            ['name' => 'Neutral 500', 'token' => '--color-neutral-500', 'hex' => '#7d776e'],
            ['name' => 'Neutral 600', 'token' => '--color-neutral-600', 'hex' => '#5e5850'],
            ['name' => 'Neutral 700', 'token' => '--color-neutral-700', 'hex' => '#403b35'],
            ['name' => 'Neutral 800', 'token' => '--color-neutral-800', 'hex' => '#2b2824'],
            ['name' => 'Neutral 900', 'token' => '--color-neutral-900', 'hex' => '#1c1a17'],
            ['name' => 'Orange 500', 'token' => '--color-accent-orange-500', 'hex' => '#f0913a'],
            ['name' => 'Cream 50', 'token' => '--color-cream-50', 'hex' => '#fffbf3'],
        ],
        'Backgrounds' => [
            ['name' => 'Page', 'token' => '--color-bg-page', 'hex' => '#fffbf3'],
            ['name' => 'Surface', 'token' => '--color-bg-surface', 'hex' => '#ffffff'],
            ['name' => 'Subtle', 'token' => '--color-bg-subtle', 'hex' => '#f2efe9'],
            ['name' => 'Muted', 'token' => '--color-bg-muted', 'hex' => '#fef6e7'],
            ['name' => 'Inverse', 'token' => '--color-bg-inverse', 'hex' => '#1c1a17'],
            ['name' => 'Inverse raised', 'token' => '--color-bg-inverse-raised', 'hex' => '#2b2824'],
        ],
        'Text' => [
            ['name' => 'Primary', 'token' => '--color-text-primary', 'hex' => '#1c1a17'],
            ['name' => 'Secondary', 'token' => '--color-text-secondary', 'hex' => '#5e5850'],
            ['name' => 'Tertiary', 'token' => '--color-text-tertiary', 'hex' => '#a8a298'],
            ['name' => 'Inverse', 'token' => '--color-text-inverse', 'hex' => '#ffffff'],
            ['name' => 'Inverse secondary', 'token' => '--color-text-inverse-secondary', 'hex' => '#cfcac0'],
            ['name' => 'Accent', 'token' => '--color-text-accent', 'hex' => '#b87a12'],
        ],
        'Actions' => [
            ['name' => 'Primary', 'token' => '--color-action-primary', 'hex' => '#f7b642'],
            ['name' => 'Primary hover', 'token' => '--color-action-primary-hover', 'hex' => '#e9a22a'],
            ['name' => 'On primary', 'token' => '--color-action-on-primary', 'hex' => '#1c1a17'],
            ['name' => 'Secondary', 'token' => '--color-action-secondary', 'hex' => '#1c1a17'],
            ['name' => 'Secondary hover', 'token' => '--color-action-secondary-hover', 'hex' => '#2b2824'],
            ['name' => 'On secondary', 'token' => '--color-action-on-secondary', 'hex' => '#ffffff'],
        ],
        'Borders' => [
            ['name' => 'Default', 'token' => '--color-border-default', 'hex' => '#e4e0d8'],
            ['name' => 'Strong', 'token' => '--color-border-strong', 'hex' => '#1c1a17'],
            ['name' => 'Inverse', 'token' => '--color-border-inverse', 'hex' => '#403b35'],
        ],
        'Reservation statuses' => [
            ['name' => 'Waiting background', 'token' => '--color-status-waiting-bg', 'hex' => '#fef3c7'],
            ['name' => 'Waiting foreground', 'token' => '--color-status-waiting-fg', 'hex' => '#92400e'],
            ['name' => 'Verifying background', 'token' => '--color-status-verifying-bg', 'hex' => '#dbeafe'],
            ['name' => 'Verifying foreground', 'token' => '--color-status-verifying-fg', 'hex' => '#1e40af'],
            ['name' => 'Approved background', 'token' => '--color-status-approved-bg', 'hex' => '#dcfce7'],
            ['name' => 'Approved foreground', 'token' => '--color-status-approved-fg', 'hex' => '#166534'],
            ['name' => 'Done background', 'token' => '--color-status-done-bg', 'hex' => '#2b2824'],
            ['name' => 'Done foreground', 'token' => '--color-status-done-fg', 'hex' => '#ffffff'],
            ['name' => 'Cancelled background', 'token' => '--color-status-cancelled-bg', 'hex' => '#fee2e2'],
            ['name' => 'Cancelled foreground', 'token' => '--color-status-cancelled-fg', 'hex' => '#991b1b'],
        ],
    ];

    $typographyStyles = [
        ['group' => 'Desktop', 'name' => 'Display', 'class' => 'font-display text-mobile-display md:text-display font-extrabold tracking-mobile-display md:tracking-display', 'meta' => 'Cabinet Grotesk · 80 / 44px · 800 · 1.02 / 1.05'],
        ['group' => 'Desktop', 'name' => 'H1', 'class' => 'font-display text-mobile-h1 md:text-desktop-h1 font-extrabold tracking-mobile-h1 md:tracking-desktop-h1', 'meta' => 'Cabinet Grotesk · 56 / 36px · 800 · 1.05 / 1.08'],
        ['group' => 'Desktop', 'name' => 'H2', 'class' => 'font-display text-mobile-h2 md:text-desktop-h2 font-bold tracking-mobile-h2 md:tracking-desktop-h2', 'meta' => 'Cabinet Grotesk · 44 / 30px · 700 · 1.1 / 1.12'],
        ['group' => 'Desktop', 'name' => 'H3', 'class' => 'font-display text-mobile-h3 md:text-desktop-h3 font-bold tracking-mobile-h3 md:tracking-desktop-h3', 'meta' => 'Cabinet Grotesk · 24 / 20px · 700 · 1.2'],
        ['group' => 'Desktop', 'name' => 'Body L', 'class' => 'text-mobile-body-l md:text-desktop-body-l font-normal', 'meta' => 'Outfit · 18 / 16px · 400 · 1.6'],
        ['group' => 'Desktop', 'name' => 'Body M', 'class' => 'text-mobile-body-m md:text-desktop-body-m font-normal', 'meta' => 'Outfit · 16 / 14px · 400 · 1.6 / 1.55'],
        ['group' => 'Mobile', 'name' => 'Display', 'class' => 'font-display text-mobile-display font-extrabold tracking-mobile-display', 'meta' => 'Cabinet Grotesk · 44px · 800 · 1.05'],
        ['group' => 'Mobile', 'name' => 'H1', 'class' => 'font-display text-mobile-h1 font-extrabold tracking-mobile-h1', 'meta' => 'Cabinet Grotesk · 36px · 800 · 1.08'],
        ['group' => 'Mobile', 'name' => 'H2', 'class' => 'font-display text-mobile-h2 font-bold tracking-mobile-h2', 'meta' => 'Cabinet Grotesk · 30px · 700 · 1.12'],
        ['group' => 'Mobile', 'name' => 'H3', 'class' => 'font-display text-mobile-h3 font-bold tracking-mobile-h3', 'meta' => 'Cabinet Grotesk · 20px · 700 · 1.2'],
        ['group' => 'Mobile', 'name' => 'Body L', 'class' => 'text-mobile-body-l font-normal', 'meta' => 'Outfit · 16px · 400 · 1.6'],
        ['group' => 'Mobile', 'name' => 'Body M', 'class' => 'text-mobile-body-m font-normal', 'meta' => 'Outfit · 14px · 400 · 1.55'],
        ['group' => 'UI', 'name' => 'Eyebrow', 'class' => 'text-ui-eyebrow font-bold uppercase tracking-ui-eyebrow', 'meta' => 'Outfit · 11px · 700 · 1.0 · 1.54px'],
        ['group' => 'UI', 'name' => 'Label', 'class' => 'text-ui-label font-semibold', 'meta' => 'Outfit · 13px · 600 · 1.3'],
        ['group' => 'UI', 'name' => 'Caption', 'class' => 'text-ui-caption font-medium', 'meta' => 'Outfit · 12px · 500 · 1.4'],
        ['group' => 'UI', 'name' => 'Button', 'class' => 'text-ui-button font-semibold', 'meta' => 'Outfit · 16px · 600 · 1.0'],
        ['group' => 'UI', 'name' => 'Button S', 'class' => 'text-ui-button-sm font-semibold', 'meta' => 'Outfit · 14px · 600 · 1.0'],
        ['group' => 'Dashboard', 'name' => 'Page title', 'class' => 'text-dashboard-page-title font-semibold tracking-dashboard-page-title', 'meta' => 'Outfit · 24px · 600 · 1.3 · -0.5px'],
        ['group' => 'Dashboard', 'name' => 'Section title', 'class' => 'text-dashboard-section-title font-semibold', 'meta' => 'Outfit · 18px · 600 · 1.35'],
        ['group' => 'Dashboard', 'name' => 'Body', 'class' => 'text-dashboard-body font-normal', 'meta' => 'Outfit · 14px · 400 · 1.5'],
        ['group' => 'Dashboard', 'name' => 'Body strong', 'class' => 'text-dashboard-body-strong font-semibold', 'meta' => 'Outfit · 14px · 600 · 1.5'],
        ['group' => 'Dashboard', 'name' => 'Label', 'class' => 'text-dashboard-label font-medium', 'meta' => 'Outfit · 12px · 500 · 1.4'],
    ];

    $buttonVariants = ['primary', 'secondary', 'ghost'];
    $buttonSizes = ['md' => 'M', 'sm' => 'S'];
    $buttonStates = ['default' => 'Default', 'hover' => 'Hover'];
    $buttonTabs = ['right' => 'Right', 'bottom' => 'Bottom'];
    $inputStates = ['default' => 'Default', 'focus' => 'Focus', 'error' => 'Error'];
    $reservationStatuses = ['Menunggu Pembayaran', 'Menunggu Verifikasi', 'Disetujui', 'Selesai', 'Dibatalkan'];
    $sidebarStates = ['default' => 'Default', 'hover' => 'Hover', 'active' => 'Active'];
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="color-scheme" content="light">
        <title>Hugo Petshop · Design System Preview</title>

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">
        <link href="https://api.fontshare.com/v2/css?f[]=cabinet-grotesk@700,800&display=swap" rel="stylesheet">

        @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
            @vite(['resources/css/app.css', 'resources/js/app.js'])
        @else
            <style>
                body { margin: 0; background: #fffbf3; color: #1c1a17; font-family: Outfit, sans-serif; }
                .build-notice { margin: 1rem; padding: 1rem; border: 1px solid #e4e0d8; background: white; }
            </style>
        @endif
    </head>
    <body class="min-h-screen bg-bg-page font-sans text-text-primary antialiased">
        @if (! file_exists(public_path('build/manifest.json')) && ! file_exists(public_path('hot')))
            <p class="build-notice">Run <code>npm run dev</code> or <code>npm run build</code> to load the full Tailwind preview.</p>
        @endif

        <main class="mx-auto flex max-w-[1440px] flex-col gap-16 px-4 py-10 sm:px-6 lg:px-10">
            <header class="flex flex-col gap-4 border-b border-border-default pb-8">
                <p class="text-ui-eyebrow font-bold uppercase tracking-ui-eyebrow text-text-accent">Temporary styleguide preview</p>
                <div class="flex flex-wrap items-end justify-between gap-6">
                    <div class="flex max-w-3xl flex-col gap-3">
                        <h1 class="font-display text-mobile-display font-extrabold leading-[1.05] tracking-mobile-display sm:text-display sm:leading-[1.02] sm:tracking-display">
                            Hugo Petshop
                        </h1>
                        <p class="max-w-2xl text-mobile-body-m leading-[1.55] text-text-secondary md:text-desktop-body-m md:leading-[1.6]">
                            Design system preview for checking the foundations and reusable Blade components before building the landing page.
                        </p>
                    </div>
                    <span class="rounded-pill bg-bg-muted px-4 py-2 text-ui-caption font-medium text-text-secondary">Foundations · Components</span>
                </div>
            </header>

            <section id="colors" class="flex flex-col gap-8">
                <div class="flex flex-col gap-2">
                    <p class="text-ui-eyebrow font-bold uppercase tracking-ui-eyebrow text-text-accent">01 · Foundations</p>
                    <h2 class="font-display text-mobile-h2 font-bold tracking-mobile-h2 md:text-desktop-h2 md:tracking-desktop-h2">Color palette</h2>
                    <p class="text-dashboard-body text-text-secondary">All custom color tokens registered in the Tailwind theme.</p>
                </div>

                @foreach ($colorGroups as $groupName => $swatches)
                    <div class="flex flex-col gap-4">
                        <h3 class="text-dashboard-section-title font-semibold">{{ $groupName }}</h3>
                        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 xl:grid-cols-8">
                            @foreach ($swatches as $swatch)
                                <article
                                    title="{{ $swatch['token'] }} · {{ $swatch['hex'] }}"
                                    class="min-w-0 overflow-hidden rounded-lg border border-border-default bg-bg-surface"
                                >
                                    <div class="h-14 border-b border-border-default" style="background-color: var({{ $swatch['token'] }});"></div>
                                    <div class="flex min-h-20 flex-col gap-1 p-3">
                                        <p class="truncate text-dashboard-body-strong font-semibold">{{ $swatch['name'] }}</p>
                                        <p class="text-ui-caption text-text-secondary">{{ $swatch['hex'] }}</p>
                                        <p class="truncate font-mono text-[10px] text-text-tertiary">{{ $swatch['token'] }}</p>
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    </div>
                @endforeach

                <div class="flex flex-col gap-4">
                    <h3 class="text-dashboard-section-title font-semibold">Radius tokens</h3>
                    <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 md:grid-cols-6">
                        @foreach (['sm' => '8px', 'md' => '12px', 'lg' => '16px', 'xl' => '20px', '2xl' => '24px', 'pill' => '999px'] as $name => $value)
                            <div class="flex flex-col gap-2 rounded-lg border border-border-default bg-bg-surface p-3">
                                <div class="h-14 border border-border-strong bg-bg-muted" style="border-radius: var(--radius-{{ $name }});"></div>
                                <p class="text-dashboard-body-strong font-semibold">{{ $name }}</p>
                                <p class="text-ui-caption text-text-secondary">{{ $value }}</p>
                            </div>
                        @endforeach
                    </div>
                    <p class="text-ui-caption text-text-tertiary">No shadow tokens are defined in the selected Figma foundations or components.</p>
                </div>
            </section>

            <section id="typography" class="flex flex-col gap-8">
                <div class="flex flex-col gap-2">
                    <p class="text-ui-eyebrow font-bold uppercase tracking-ui-eyebrow text-text-accent">02 · Foundations</p>
                    <h2 class="font-display text-mobile-h2 font-bold tracking-mobile-h2 md:text-desktop-h2 md:tracking-desktop-h2">Typography hierarchy</h2>
                    <p class="text-dashboard-body text-text-secondary">Responsive examples use Cabinet Grotesk for display headings and Outfit for UI and body text.</p>
                </div>

                @foreach (['Desktop', 'Mobile', 'UI', 'Dashboard'] as $typeGroup)
                    <div class="flex flex-col gap-4">
                        <h3 class="text-dashboard-section-title font-semibold">{{ $typeGroup }}</h3>
                        <div class="divide-y divide-border-default overflow-hidden rounded-xl border border-border-default bg-bg-surface">
                            @foreach ($typographyStyles as $style)
                                @if ($style['group'] === $typeGroup)
                                    <div class="grid gap-3 p-4 md:grid-cols-[180px_minmax(0,1fr)_300px] md:items-center md:gap-6">
                                        <p class="text-ui-caption font-medium text-text-secondary">{{ $style['name'] }}</p>
                                        <p class="{{ $style['class'] }} min-w-0 truncate">Rawat dengan sayang</p>
                                        <p class="text-ui-caption text-text-tertiary">{{ $style['meta'] }}</p>
                                    </div>
                                @endif
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </section>

            <section id="components" class="flex flex-col gap-12">
                <div class="flex flex-col gap-2">
                    <p class="text-ui-eyebrow font-bold uppercase tracking-ui-eyebrow text-text-accent">03 · Reusable Blade</p>
                    <h2 class="font-display text-mobile-h2 font-bold tracking-mobile-h2 md:text-desktop-h2 md:tracking-desktop-h2">Component variants</h2>
                    <p class="text-dashboard-body text-text-secondary">Every component created for the selected Figma nodes, shown with its available variants.</p>
                </div>

                <section class="flex flex-col gap-5">
                    <div>
                        <h3 class="text-dashboard-section-title font-semibold">Button · variant × size × state</h3>
                        <p class="text-ui-caption text-text-tertiary">Primary, Secondary, Ghost · M/S · Default/Hover</p>
                    </div>
                    <div class="grid gap-4 lg:grid-cols-3">
                        @foreach ($buttonVariants as $variant)
                            <article class="flex flex-col gap-5 rounded-xl border border-border-default bg-bg-surface p-5">
                                <h4 class="text-dashboard-body-strong font-semibold capitalize">{{ $variant }}</h4>
                                @foreach ($buttonSizes as $size => $sizeName)
                                    <div class="flex flex-wrap items-center gap-3">
                                        <span class="w-5 text-ui-caption text-text-tertiary">{{ $sizeName }}</span>
                                        @foreach ($buttonStates as $state => $stateName)
                                            <div class="flex flex-col items-center gap-2">
                                                <x-button :variant="$variant" :size="$size" :state="$state">Reservasi</x-button>
                                                <span class="text-ui-caption text-text-tertiary">{{ $stateName }}</span>
                                            </div>
                                        @endforeach
                                    </div>
                                @endforeach
                            </article>
                        @endforeach
                    </div>
                </section>

                <section class="flex flex-col gap-5">
                    <div>
                        <h3 class="text-dashboard-section-title font-semibold">Button Tab · placement × state</h3>
                        <p class="text-ui-caption text-text-tertiary">Right/Bottom · Default/Hover</p>
                    </div>
                    <div class="grid gap-4 md:grid-cols-2">
                        @foreach ($buttonTabs as $tab => $tabName)
                            <article class="flex min-h-40 flex-col gap-6 rounded-xl border border-border-default bg-bg-surface p-6">
                                <h4 class="text-dashboard-body-strong font-semibold">{{ $tabName }}</h4>
                                <div class="flex flex-wrap items-start gap-8">
                                    @foreach ($buttonStates as $state => $stateName)
                                        <div class="flex flex-col items-center gap-3">
                                            <x-button-tab :tab="$tab" :state="$state">Reservasi</x-button-tab>
                                            <span class="text-ui-caption text-text-tertiary">{{ $stateName }}</span>
                                        </div>
                                    @endforeach
                                </div>
                            </article>
                        @endforeach
                    </div>
                </section>

                <section class="flex flex-col gap-5">
                    <div>
                        <h3 class="text-dashboard-section-title font-semibold">Input · state</h3>
                        <p class="text-ui-caption text-text-tertiary">Default, Focus, Error · helper and trailing icon options</p>
                    </div>
                    <div class="grid gap-5 lg:grid-cols-3">
                        @foreach ($inputStates as $state => $stateName)
                            <article class="flex flex-col gap-4 rounded-xl border border-border-default bg-bg-surface p-5">
                                <h4 class="text-dashboard-body-strong font-semibold">{{ $stateName }}</h4>
                                <x-input
                                    name="preview-{{ $state }}"
                                    label="Email"
                                    :state="$state"
                                    value="nama@email.com"
                                    helper="{{ $state === 'error' ? 'Format email belum valid' : 'Kami tidak akan membagikan email Anda.' }}"
                                    :show-helper="true"
                                />
                            </article>
                        @endforeach
                    </div>
                    <div class="flex max-w-xl flex-col gap-4 rounded-xl border border-border-default bg-bg-surface p-5">
                        <p class="text-dashboard-body-strong font-semibold">Optional trailing icon</p>
                        <x-input name="preview-trailing" label="Email" value="nama@email.com" :show-trailing="true" />
                    </div>
                </section>

                <section class="flex flex-col gap-5">
                    <div>
                        <h3 class="text-dashboard-section-title font-semibold">Stat Card · emphasis</h3>
                        <p class="text-ui-caption text-text-tertiary">Default and highlighted</p>
                    </div>
                    <div class="flex flex-wrap gap-4">
                        <x-stat-card label="Reservasi hari ini" value="12" />
                        <x-stat-card label="Menunggu konfirmasi" value="4" :highlighted="true" />
                    </div>
                </section>

                <section class="flex flex-col gap-5">
                    <div>
                        <h3 class="text-dashboard-section-title font-semibold">Badge Status · reservation lifecycle</h3>
                        <p class="text-ui-caption text-text-tertiary">Waiting → Verifying → Approved → Done, or Cancelled</p>
                    </div>
                    <div class="flex flex-wrap gap-3 rounded-xl border border-border-default bg-bg-surface p-5">
                        @foreach ($reservationStatuses as $status)
                            <x-badge-status :status="$status" />
                        @endforeach
                    </div>
                </section>

                <section class="flex flex-col gap-5">
                    <div>
                        <h3 class="text-dashboard-section-title font-semibold">Sidebar Item · state</h3>
                        <p class="text-ui-caption text-text-tertiary">Default, Hover, Active · with count</p>
                    </div>
                    <div class="grid max-w-3xl gap-3 rounded-xl border border-border-default bg-bg-surface p-5 md:grid-cols-3">
                        @foreach ($sidebarStates as $state => $stateName)
                            <div class="flex flex-col gap-3">
                                <span class="text-ui-caption text-text-tertiary">{{ $stateName }}</span>
                                <x-sidebar-item label="Reservasi" :state="$state" :show-count="true" count="4" />
                            </div>
                        @endforeach
                    </div>
                </section>

                <section class="flex flex-col gap-5">
                    <div>
                        <h3 class="text-dashboard-section-title font-semibold">Admin Topbar · notification count</h3>
                        <p class="text-ui-caption text-text-tertiary">Count shown/hidden</p>
                    </div>
                    <div class="flex flex-col gap-5 rounded-xl border border-border-default bg-bg-surface p-5">
                        <x-admin-topbar date="Senin, 16 November 2026" count="3" />
                        <x-admin-topbar date="Selasa, 17 November 2026" :show-count="false" />
                    </div>
                </section>

                <section class="flex flex-col gap-5">
                    <div>
                        <h3 class="text-dashboard-section-title font-semibold">Sidebar Admin & Sidebar User</h3>
                        <p class="text-ui-caption text-text-tertiary">Complete layouts with active navigation items</p>
                    </div>
                    <div class="flex flex-wrap items-start gap-6">
                        <div class="overflow-hidden rounded-xl border border-border-default bg-bg-surface">
                            <x-sidebar-admin active-item="Reservasi" />
                        </div>
                        <div class="overflow-hidden rounded-xl border border-border-default bg-bg-surface">
                            <x-sidebar-user active-item="Buat Reservasi" />
                        </div>
                    </div>
                </section>
            </section>

            <footer class="border-t border-border-default py-6 text-ui-caption text-text-tertiary">
                Temporary preview only · Welcome view will be replaced when landing page implementation begins.
            </footer>
        </main>
    </body>
</html>
