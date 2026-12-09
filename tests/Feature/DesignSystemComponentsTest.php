<?php

test('button components render their selected variants', function () {
    $this->blade(
        '<x-button variant="ghost" size="sm" state="hover">Batal</x-button>'
        .'<x-button-tab tab="bottom" state="hover">Reservasi</x-button-tab>'
    )
        ->assertSee('Batal')
        ->assertSee('text-ui-button-sm', false)
        ->assertSee('data-tab="bottom"', false)
        ->assertSee('pb-[30px]', false)
        ->assertSee('button-tab-calendar.svg');
});

test('input renders its error state, icon, and helper message', function () {
    $this->blade(
        '<x-input name="email" state="error" :show-helper="true" helper="Email tidak valid" />'
        .'<x-input name="search" :show-trailing="true" />'
    )
        ->assertSee('aria-invalid="true"', false)
        ->assertSee('envelope-error.svg')
        ->assertSee('input-trailing.svg')
        ->assertSee('Email tidak valid');
});

test('reservation status badge renders its semantic state', function () {
    $this->blade('<x-badge-status status="Menunggu Verifikasi" />')
        ->assertSee('bg-status-verifying-bg', false)
        ->assertSee('text-status-verifying-fg', false)
        ->assertSee('Menunggu Verifikasi');
});

test('stat card renders its highlighted appearance', function () {
    $this->blade('<x-stat-card label="Reservasi" value="12" :highlighted="true" />')
        ->assertSee('Reservasi')
        ->assertSee('12')
        ->assertSee('border-border-strong', false);
});

test('sidebar variants render selected items and profile details', function () {
    $this->blade(
        '<x-sidebar-admin active-item="Reservasi" name="Admin Test" />'
        .'<x-sidebar-user active-item="Riwayat" name="Rina Test" />'
    )
        ->assertSee('aria-current="page"', false)
        ->assertSee('Admin Test')
        ->assertSee('Rina Test')
        ->assertSee('calendar.svg')
        ->assertSee('clock.svg');
});

test('admin topbar renders its date and notification count', function () {
    $this->blade('<x-admin-topbar date="Selasa, 17 November 2026" count="5" />')
        ->assertSee('Selasa, 17 November 2026')
        ->assertSee('aria-label="Notifikasi"', false)
        ->assertSee('5');
});
