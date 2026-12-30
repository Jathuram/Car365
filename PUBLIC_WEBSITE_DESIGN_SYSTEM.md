# Car365 — Public Website Design System

## 1. Preserved Brand Identity & Colour Palette
All redesigned public pages strictly preserve the existing **Car365** enterprise charcoal palette, logo (`public/images/car365-logo.png`), and vector favicon (`public/favicon.svg`) from `resources/css/app.css`:

| Token | Hex Value | Usage |
|---|---|---|
| Primary Charcoal | `#181D23` | Primary buttons, active navigation states, booking search section, process band, footer |
| Secondary Charcoal | `#343D48` | Button hover states, secondary headings, form labels |
| Application Background | `#F4F5F7` | Page canvas, muted studio image backgrounds |
| Surface / Cards / Header | `#FFFFFF` | Sticky header, split hero backdrop, vehicle & service cards, forms |
| Subtle Border | `#E5E7EB` | Hairline card borders, dividers, form input borders |
| Hover Surface | `#F1F3F5` | Subtle hover backgrounds on links and secondary controls |
| Primary / Secondary / Muted Text | `#181D23` / `#475467` / `#667085` | High-contrast editorial hierarchy |
| Semantic Accents | `#059669` (Success), `#2563EB` (Info), `#DC2626` (Danger) | Availability pills, promo confirmation, validation & destructive states only |

Zero yellow, gold, amber, or orange theme colours are used anywhere in the UI.

## 2. Typography & Spacing
- **Font Family**: `Inter` with system sans-serif fallback (`font-variant-numeric: tabular-nums` on all prices, rates, mileage, and statistics).
- **Scale**: Hero `36px–52px` ExtraBold (`leading-[1.08]`), Section H2 `26px–32px` Bold, Card H3 `16px–18px` Bold, Body `13.5px–15px`, Meta/Labels `11px–12.5px`.
- **Container Rhythm**: Full-width responsive shell (`w-full px-4 sm:px-6 lg:px-10`), `12px–14px` card radius, hairline `1px solid #E5E7EB` borders, minimal shadows.

## 3. Photography Standards
- **100% Genuine Real-World Photography**: All 24 storefront photographs (hero, about, services, contact, 6 Sri Lankan destinations, and all 12 database vehicle models) are verified Wikimedia Commons photographs under commercial-friendly licences (`CC0`, `Public Domain`, `CC BY`, `CC BY-SA`), downloaded locally and converted to WebP inside `public/images/site/`.
- **Performance**: `fetchpriority="high"` on above-the-fold hero imagery; `loading="lazy"` on below-the-fold cards; zero external hotlinking.
- **Admin Replacement**: Managed via `site_media()` helper + **Admin → System Settings → Public Website Media & Section Visibility**.
