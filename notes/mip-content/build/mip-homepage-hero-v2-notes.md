# Homepage hero v2 (from your tweaked hero)

File: `mip-homepage-hero-v2.html`. Starts from the hero you pasted (kept: "MIP Accounting Software" eyebrow, `display-large` headline, two-step HubSpot form + outline button in `.calls-to-action`) and changes only:

- **Screenshot:** plain `core/image` (`hero__shot`), no layered graphic, no donut or chips. Glass frame comes from CSS (`.hero--glow .hero__screen .hero__shot`).
- **Crop:** the image sits flush on the bottom edge of the dark section (frame has no bottom border/radius); no fade or mask.
- **Size:** `.hero__screen` content width 44rem (was 62rem).
- **Color:** yellow glow removed. Base is the same teal/blue gradient with soft cyan blooms (bottom center behind the screen, top-left). Grain opacity raised to .30 so it is easier to judge; lower it in `.hero--glow::before` if too strong.
- **Logo strip:** moved out of the hero into its own group under it, no longer inverted (`filter: invert(1)` removed), label kept.

CSS: `.hero--glow` block at the end of `assets/sass/momentive.scss`, compiled into `assets/css/momentive.css` (only that file). The unused `.hero__pill`, `.hero__screen` mask/max-height and screen glow rules were removed.

Check: non-inverted marquee logo color on white, and the image needs to exist at `/wp-content/uploads/2026/12/dashboard-actual-vs-budget.webp`.

## Update: bottom accent on the screenshot
`.hero__shot::after` (in `.hero--glow` in `momentive.scss`) tints the bottom 42% of the screenshot from clear to teal (mix of the `brand` preset and #00606c), so the screen's lower edge isn't white against the next section. Tune `height` (42%) and the mix percentage (62/38) to taste; no markup change.
