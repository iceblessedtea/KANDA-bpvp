# DESIGN.md: KANDA (BPVP Kendari)

## Design Read
Reading this as: Internal mobile-first daily agenda and field documentation web app for BPVP Kendari staff and administrators, in a calm, resolute Indonesian public-institution visual language, dial **ENERGY 1 / RHYTHM 2 / MOTION 1**.

## Product Identity
- **Name:** KANDA (Sistem Pencatatan Agenda & Dokumentasi Kegiatan Harian)
- **Institution:** BPVP Kendari (Balai Pelatihan Vokasi dan Produktivitas Kendari)
- **Logo (R-23):** Official KANDA logo from `img/logo-kanda-1024.png` served via `public/images/logo-kanda.png` alongside wordmark text "KANDA" and sublabel "BPVP Kendari".
- **Voice & Copy:** Direct, clear Bahasa Indonesia suitable for daily government office operations. No marketing buzzwords, no decorative emojis (R-04 confirmed by owner), no em dashes (R-02).

## Visual Dials
- `Dial: ENERGY 1 / RHYTHM 2 / MOTION 1`
- **ENERGY 1 (Calm):** Staff record agendas during meetings or right after guest visits on phones. High clarity and low visual noise beat decorative flair.
- **RHYTHM 2 (Consistent with deliberate breaks):** Structured daily logbook lists and crisp single-column mobile forms, contrasted by an anchored date/summary header and full-bleed photo lightbox.
- **MOTION 1 (Hover and focus states, plus subtle state transitions):** Fast, purposeful feedback on buttons, category switching, and modal open/close; zero looping animations or decorative scroll reveals. Respects `prefers-reduced-motion: reduce`.

## Palette (R-29: 2 core colors + 1 accent + neutrals)
### Light Mode (Default, optimized for outdoor/daylight mobile use)
- **Canvas Ground:** `#F7F6F2` (warm alabaster paper; reduces outdoor screen glare compared to pure `#FFFFFF`)
- **Surface Card:** `#FFFFFF` with `1px solid #E2DFD7` border
- **Subtle Surface Tint:** `#EFECE4` (date bar, muted table headers, inactive pills)
- **Core 1 (Institutional Navy):** `#12314C` (primary actions, active navigation, top accent rule), hover `#0D2438`
- **Core 2 (Slate Ink):** `#182230` (primary text, contrast > 14:1 on white), `#475569` (secondary text, contrast > 7:1), `#5C697A` (muted metadata, contrast > 5.1:1)
- **Deliberate Accent (Terracotta Amber):** `#B85D19` (primary "Tambah Agenda" CTA, active route indicator bar, job vacancy callout marker), dark text-safe variant `#944810` (contrast > 5.8:1 on white)

### Dark Mode (Supported via working toggle, persisted in `localStorage`)
- **Canvas Ground:** `#0F1720` (deep maritime slate)
- **Surface Card:** `#16212E` with `1px solid #273647` border
- **Subtle Surface Tint:** `#1E2C3C`
- **Core 1 (Light Institutional Blue):** `#5B9BD5` (links/highlights on dark, contrast > 6.3:1), primary button `#1E4D76` with `#FFFFFF` text
- **Core 2 (Ink):** `#F1F5F9` (primary text), `#CBD5E1` (secondary text), `#94A3B8` (muted metadata, contrast > 5.7:1)
- **Deliberate Accent (Warm Amber):** `#E0863B` (active indicator, job vacancy highlight, contrast > 6.5:1 on `#16212E`), CTA button `#B85D19` with `#FFFFFF` text

### Functional Category Colors (`categories.color`)
Used strictly for functional category pills and summary chips, rendered as high-contrast tinted pills (never glowing or neon):
- `blue` (Rapat): Light `#E6EFF7` bg / `#12314C` text; Dark `#1B344D` bg / `#B9D8F5` text
- `amber` (Tamu Perusahaan): Light `#FBF0E4` bg / `#8A430D` text; Dark `#3F2914` bg / `#F6C89F` text
- `emerald` (Kegiatan Lainnya): Light `#E6F4EE` bg / `#145339` text; Dark `#143629` bg / `#9FE0C2` text
- `slate`, `rose`, `violet`: matching muted institutional tints with >= 4.5:1 text contrast in both modes.

## Typography (R-06)
- **Primary Sans:** `Plus Jakarta Sans` (Indonesian-designed geometric humanist sans-serif; crisp legibility on 360px smartphone viewports and authentic to Indonesian institutional software).
- **Tabular / Timestamp Mono:** `IBM Plex Mono` (used exclusively for WITA timestamps like `08:30 WITA`, NIP identifiers, and numeric counters so time columns align cleanly).
- **Watermark Font:** Bundled TrueType font in `resources/fonts/` for server-side Intervention Image GD watermarking.

## Identity Motif & Component Rules
- **Institutional Logbook Motif:** A `2px` institutional navy top hairline on primary cards and a dedicated left monospace WITA time column on daily agenda rows, evoking an official "Buku Agenda Harian".
- **Border Radius (R-11):** `6px` for inputs and buttons, `10px` for cards and modals, `9999px` only for functional category pills and the mobile floating action button.
- **Elevation (R-12):** Flat bordered cards by default; shadows strictly reserved for the mobile FAB, sticky header, dropdown menus, and modal/lightbox overlays.
- **Icons (R-04):** Custom consistent `1.75px` geometric inline SVG icons (`<x-icon />`), strictly functional (briefcase for job vacancies, camera for capture, photo for gallery, calendar, clock, map pin, search, user, tag). Zero emojis and zero decorative AI icons.
- **Touch Targets & Keyboard Accessibility (R-03, R-32, R-39):** Minimum `44px` tap targets on mobile controls, visible `2px` focus rings on keyboard navigation, `cursor: pointer` on all enabled controls, semantic `<button>` vs `<a href>`, Escape closes modals/drawers and restores focus.
