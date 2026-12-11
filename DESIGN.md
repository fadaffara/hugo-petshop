# Design system

The source of truth for theme tokens is [`resources/css/app.css`](resources/css/app.css). Prefer semantic tokens (such as `bg-bg-page` and `text-text-primary`) in application UI.

## Colors

Tailwind color utilities use the token suffix after `--color-`. Use `bg-*`, `text-*`, or `border-*` as appropriate.

| Token | Utility example | Hex |
|---|---|---|
| `--color-brand-yellow-50` | `bg-brand-yellow-50` | `#fef6e7` |
| `--color-brand-yellow-100` | `bg-brand-yellow-100` | `#fdebc6` |
| `--color-brand-yellow-200` | `bg-brand-yellow-200` | `#fbdb98` |
| `--color-brand-yellow-300` | `bg-brand-yellow-300` | `#faca6a` |
| `--color-brand-yellow-400` | `bg-brand-yellow-400` | `#f8bf54` |
| `--color-brand-yellow-500` | `bg-brand-yellow-500` | `#f7b642` |
| `--color-brand-yellow-600` | `bg-brand-yellow-600` | `#e9a22a` |
| `--color-brand-yellow-700` | `bg-brand-yellow-700` | `#b87a12` |
| `--color-brand-yellow-800` | `bg-brand-yellow-800` | `#8a5b0d` |
| `--color-brand-yellow-900` | `bg-brand-yellow-900` | `#5c3d09` |
| `--color-neutral-0` | `bg-neutral-0` | `#ffffff` |
| `--color-neutral-50` | `bg-neutral-50` | `#faf8f4` |
| `--color-neutral-100` | `bg-neutral-100` | `#f2efe9` |
| `--color-neutral-200` | `bg-neutral-200` | `#e4e0d8` |
| `--color-neutral-300` | `bg-neutral-300` | `#cfcac0` |
| `--color-neutral-400` | `bg-neutral-400` | `#a8a298` |
| `--color-neutral-500` | `bg-neutral-500` | `#7d776e` |
| `--color-neutral-600` | `bg-neutral-600` | `#5e5850` |
| `--color-neutral-700` | `bg-neutral-700` | `#403b35` |
| `--color-neutral-800` | `bg-neutral-800` | `#2b2824` |
| `--color-neutral-900` | `bg-neutral-900` | `#1c1a17` |
| `--color-accent-orange-500` | `bg-accent-orange-500` | `#f0913a` |
| `--color-marketplace-shopee` | `bg-marketplace-shopee` | `#ee4d2d` |
| `--color-marketplace-whatsapp` | `bg-marketplace-whatsapp` | `#25d366` |
| `--color-cream-50` | `bg-cream-50` | `#fffbf3` |
| `--color-bg-page` | `bg-bg-page` | `#fffbf3` |
| `--color-bg-cta` | `bg-bg-cta` | `#fdf3dc` |
| `--color-bg-map` | `bg-bg-map` | `#f7f1e3` |
| `--color-bg-surface` | `bg-bg-surface` | `#ffffff` |
| `--color-bg-subtle` | `bg-bg-subtle` | `#f2efe9` |
| `--color-bg-muted` | `bg-bg-muted` | `#fef6e7` |
| `--color-bg-inverse` | `bg-bg-inverse` | `#1c1a17` |
| `--color-bg-inverse-raised` | `bg-bg-inverse-raised` | `#2b2824` |
| `--color-text-primary` | `text-text-primary` | `#1c1a17` |
| `--color-text-secondary` | `text-text-secondary` | `#5e5850` |
| `--color-text-tertiary` | `text-text-tertiary` | `#a8a298` |
| `--color-text-inverse` | `text-text-inverse` | `#ffffff` |
| `--color-text-inverse-secondary` | `text-text-inverse-secondary` | `#cfcac0` |
| `--color-text-accent` | `text-text-accent` | `#b87a12` |
| `--color-action-primary` | `bg-action-primary` | `#f7b642` |
| `--color-action-primary-hover` | `bg-action-primary-hover` | `#e9a22a` |
| `--color-action-on-primary` | `text-action-on-primary` | `#1c1a17` |
| `--color-action-secondary` | `bg-action-secondary` | `#1c1a17` |
| `--color-action-secondary-hover` | `bg-action-secondary-hover` | `#2b2824` |
| `--color-action-on-secondary` | `text-action-on-secondary` | `#ffffff` |
| `--color-border-default` | `border-border-default` | `#e4e0d8` |
| `--color-border-strong` | `border-border-strong` | `#1c1a17` |
| `--color-border-inverse` | `border-border-inverse` | `#403b35` |
| `--color-status-waiting-bg` | `bg-status-waiting-bg` | `#fef3c7` |
| `--color-status-waiting-fg` | `text-status-waiting-fg` | `#92400e` |
| `--color-status-verifying-bg` | `bg-status-verifying-bg` | `#dbeafe` |
| `--color-status-verifying-fg` | `text-status-verifying-fg` | `#1e40af` |
| `--color-status-approved-bg` | `bg-status-approved-bg` | `#dcfce7` |
| `--color-status-approved-fg` | `text-status-approved-fg` | `#166534` |
| `--color-status-done-bg` | `bg-status-done-bg` | `#2b2824` |
| `--color-status-done-fg` | `text-status-done-fg` | `#ffffff` |
| `--color-status-cancelled-bg` | `bg-status-cancelled-bg` | `#fee2e2` |
| `--color-status-cancelled-fg` | `text-status-cancelled-fg` | `#991b1b` |

## Typography

Font utilities: `font-sans` and `font-body` use Outfit; `font-display` uses Cabinet Grotesk with Outfit fallback. Outfit is loaded from Google Fonts; Cabinet Grotesk is loaded from Fontshare.

| Theme token | Utility | Size / line height | Tracking |
|---|---|---|---|
| `--text-display` | `text-display` | 80px / 1.02 | -3.5px |
| `--text-desktop-h1` | `text-desktop-h1` | 56px / 1.05 | -3px |
| `--text-desktop-h2` | `text-desktop-h2` | 44px / 1.1 | -2.5px |
| `--text-desktop-h3` | `text-desktop-h3` | 24px / 1.2 | -1px |
| `--text-desktop-body-l` | `text-desktop-body-l` | 18px / 1.6 | — |
| `--text-desktop-body-m` | `text-desktop-body-m` | 16px / 1.6 | — |
| `--text-mobile-display` | `text-mobile-display` | 44px / 1.05 | -3px |
| `--text-mobile-h1` | `text-mobile-h1` | 36px / 1.08 | -2.5px |
| `--text-mobile-h2` | `text-mobile-h2` | 30px / 1.12 | -2px |
| `--text-mobile-h3` | `text-mobile-h3` | 20px / 1.2 | -0.5px |
| `--text-mobile-body-l` | `text-mobile-body-l` | 16px / 1.6 | — |
| `--text-mobile-body-m` | `text-mobile-body-m` | 14px / 1.55 | — |
| `--text-ui-eyebrow` | `text-ui-eyebrow` | 11px / 1 | 1.54px |
| `--text-ui-label` | `text-ui-label` | 13px / 1.3 | — |
| `--text-ui-caption` | `text-ui-caption` | 12px / 1.4 | — |
| `--text-ui-button` | `text-ui-button` | 16px / 1 | — |
| `--text-ui-button-sm` | `text-ui-button-sm` | 14px / 1 | — |
| `--text-dashboard-page-title` | `text-dashboard-page-title` | 24px / 1.3 | — |
| `--text-dashboard-section-title` | `text-dashboard-section-title` | 18px / 1.35 | — |
| `--text-dashboard-body` | `text-dashboard-body` | 14px / 1.5 | — |
| `--text-dashboard-body-strong` | `text-dashboard-body-strong` | 14px / 1.5 | — |
| `--text-dashboard-label` | `text-dashboard-label` | 12px / 1.4 | — |

Font weights: `font-regular` (400), `font-medium` (500), `font-semibold` (600), `font-bold` (700), `font-extrabold` (800). The additional `tracking-stat-value` utility is -0.12px.

## Blade components

Components live in [`resources/views/components/`](resources/views/components/). Props accept Blade's kebab-case form, e.g. `active-item` for `activeItem`.

| Component | Props and variants |
|---|---|
| `<x-button>` | `variant`: `primary` (default), `secondary`, `ghost`, `step`, `step-active`, `marketplace-shopee`, `marketplace-tiktok`, `marketplace-whatsapp`, `footer-outline-primary`, `footer-outline-whatsapp`, `footer-primary`, `footer-icon`; `step` variants use the 12px rounded-rectangle shape. `size`: `md` (default), `sm`, `footer`, `footer-lg`, `icon`; `state`: `default` (default), `hover`; `type` defaults to `button`. Optional `contentClass` and `icon` slot. |
| `<x-button-tab>` | `tab`: `right` (default), `bottom`; `state`: `default` (default), `hover`; optional `href` renders a link, otherwise `type` defaults to `button`. Its 52px pill overlaps the 44px icon tab; `bottom` adds 30px spacing. Optional `icon` slot; defaults to the calendar icon. |
| `<x-input>` | `name`, `label`, `state` (`default`, `focus`, `error`), `helper`, `showHelper`, `showTrailing`, `type`, `value`, `placeholder`, `wrapperClass`. Optional `leadingIcon` and `trailingIcon` slots. |
| `<x-stat-card>` | `label`, `value`, `highlighted` (default `false`). Optional `icon` slot. |
| `<x-badge-status>` | `status`: `Menunggu Pembayaran` (default), `Menunggu Verifikasi`, `Disetujui`, `Selesai`, `Dibatalkan`. |
| `<x-sidebar-item>` | `label`, `href`, `state` (`default`, `hover`, `active`), `showCount`, `count`. Optional `icon` slot. |
| `<x-sidebar-admin>` | `activeItem`, `name`, `subtitle`, `avatar`. Active item defaults to `Beranda`. |
| `<x-sidebar-user>` | `activeItem`, `name`, `subtitle`, `avatar`. Active item defaults to `Beranda`. |
| `<x-admin-topbar>` | `date`, `count`, `showCount` (default `true`). |
| `<x-favicon />` | No props. Place inside every page `<head>` after `<title>`; links the circular Hugo Petshop logo (`images/design-system/favicon.png`, `apple-touch-icon.png`). |
| `<x-landing.services>` | Landing-page service list. Grooming and Pet Hotel detail panels toggle with accessible `+` / `−` controls. |
| `<x-landing.gallery>` | Optional `galleries` array or collection of photo records with a `category` slug (`grooming`, `pet-hotel`, `toko`), an `image` path, and optional `thumbnail` / `alt`. Defaults to the local Figma sample photos. |
| `<x-healthy-report-card>` | `petName`, `breed`, `age`, `weight`, `date`, `gender`, `reportId`, `photo`, `checklistItems` (array of `label` / `status` rows, status `check` or `warning`), and `notes` (array of strings). Missing local photos fall back to the pet initial. |
| `<x-landing.why-choose-us>` | Dark full-bleed “KENAPA PILIH HUGO?” section with five static service steps and a three-image Healthy Report Card deck. |
| `<x-landing.reviews>` | Static WhatsApp testimonial cards with a WhatsApp CTA link. |
| `<x-landing.faq>` | Four category tabs with accessible Indonesian Q&A accordions and a WhatsApp help CTA. No props. |
| `<x-landing.footer>` | Full-bleed final reservation CTA, business information, opening hours, map link, social links, and legal bar. No props. |

```blade
<x-button variant="primary">Buat reservasi</x-button>
<x-button variant="ghost" size="sm" type="submit">Simpan</x-button>

<x-input name="email" label="Email" placeholder="nama@email.com"
    :show-helper="true" helper="Kami tidak akan membagikan email Anda." />

<x-stat-card label="Reservasi aktif" value="12" :highlighted="true" />
<x-badge-status status="Menunggu Verifikasi" />
<x-sidebar-item label="Reservasi" href="/reservasi" state="active" :show-count="true" count="4" />

<x-sidebar-admin active-item="Reservasi" name="Julio Adinugroho" />
<x-sidebar-user active-item="Buat Reservasi" name="Rina Ipsum" />
<x-admin-topbar date="Senin, 16 November 2026" count="3" />
<x-landing.services />
<x-landing.gallery />
<x-landing.why-choose-us />
<x-landing.reviews />
<x-landing.faq />
<x-landing.footer />
```

```blade
<x-landing.gallery :galleries="$galleryRecords" />
```

```blade
<x-healthy-report-card
    pet-name="Luna"
    breed="Domestic Shorthair"
    age="3 Year"
    weight="2.8 kg"
    date="02 • 03 • 2026"
    gender="Male"
    report-id="982 • 124 • 908"
    photo="images/landing/report-card-garry.png"
    :checklist-items="[['label' => 'Cek telinga & kuku', 'status' => 'check']]"
    :notes="['Lanjutkan perawatan rutin di rumah.']"
/>
```

```blade
<x-button-tab tab="right">Buat Reservasi</x-button-tab>

<x-input name="password" label="Kata sandi" state="error"
    :show-helper="true" helper="Periksa kembali kata sandi Anda.">
    <x-slot:leadingIcon><span aria-hidden="true">!</span></x-slot:leadingIcon>
</x-input>
```

## Shadows

- `drop-shadow-cta`: 2px 2px 2px action-primary at 40% opacity.
- `shadow-hero`: 2px 2px 4px action-primary at 40% opacity.

## UI rules

- Use semantic theme utilities for colors and typography; do not hardcode hex values in views.
- Reuse these Blade components for buttons, fields, status badges, stats, navigation, and the admin top bar instead of creating one-off styles.
- Service rows use accessible disclosure buttons and tokenized detail panels; keep the closed state flat on the page background.
- Gallery photos are supplied as public image paths and grouped by the supported category slugs; keep color and typography styles on the theme tokens.
- Healthy report cards accept local `public/` image paths and checklist statuses `check` or `warning`; use `<x-landing.why-choose-us />` for the five-step experience and its three-card deck.
- FAQ categories use keyboard-accessible tabs and accordion buttons; keep question copy and interaction states in `<x-landing.faq />`.
- The final CTA and footer use `<x-landing.footer />`; use the `bg-bg-cta` and `bg-bg-map` theme tokens for its warm CTA and map surfaces.
- Keep variants within the supported props above. If a reusable design variant is missing, update the component and theme rather than duplicating its styling at call sites.
