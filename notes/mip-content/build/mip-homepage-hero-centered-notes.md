# Homepage with centered glow hero

File: `mip-homepage-hero-centered.html` (the bento homepage with only the hero replaced).

## Hero structure
`core/group` `.hero.hero--glow` (full width), all centered:
1. H1 pill: "MIP Fund Accounting Software" (`is-style-eyebrow hero__pill`; still the page's H1).
2. H2 "Follow **every dollar** of your mission." (swoop kept, `xxx-large`, capped at 20ch).
3. Lede paragraph (same text as before), buttons: Request a Demo (amber) + outline "Explore MIP Accounting" (`#explore`).
4. `.hero__screen` group (62rem wide): `layered-graphic` with the unframed `dashboard-actual-vs-budget.webp` in a translucent glass frame (native border/padding/background on the graphic), the "Every dollar, by fund" donut on the left and three chips on the right (same blocks as the old hero). The wrapper caps the height and fades the bottom with a mask so the screen dissolves into the logo strip.
5. "Trusted by finance teams at" + client marquee (unchanged, still inverted).

## Look
Deep teal base (#16282c → #00606c), warm glow from the `secondary` (amber) preset behind the screen, faint `brand` cyan bloom top-left, light SVG grain. All in `.hero--glow` in `assets/sass/momentive.scss` (end of file), compiled to `assets/css/momentive.css` (only that file recompiled).

## Image
`/wp-content/uploads/2026/12/dashboard-actual-vs-budget.webp` (1150x496, from `notes/mip-uploads/`). Upload it. The `*-laptop.webp` version is cropped on the right, so I used the unframed screenshot and the CSS frame instead.

## Tweak points
- Screen height / fade: `.hero__screen` `max-height` and the mask stop (62%).
- Glow strength: the two `color-mix` percentages (42%, 38%); grain: `opacity: .22` on `::before`.
- TrustRadius pill: not added (I can't confirm the badge wording). If wanted, swap the H1 pill text or add a link pill above it.

## Not verified in WordPress
Frame border/background attributes on `layered-graphic` (the attr JSON uses #RRGGBBAA hex), overlay positions at the new width, and the mask in Safari (prefixed rule included).
