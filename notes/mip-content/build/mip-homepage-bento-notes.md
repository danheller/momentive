# Homepage with pill-tab Explore + bento "Designed Around Your Organization"

File: `mip-homepage-bento.html` (builds on `mip-homepage-explore-pills.html`).

## Bento section
- Wide group `.bento` (12-col CSS grid) with four native-group tiles:
  - `bento__tile--lead` (7 cols, spans two rows): "Stay steady as funding gets more complex" + `colleagues-with-laptop.webp`, bleeding to the tile edges.
  - `--tint` (5 cols): "Replace workarounds with one system".
  - `--plain` (5 cols): "Support that stays until it's solved" (MIP support link kept).
  - `--dark` (full width): "Recognized by the finance teams who use it", short line, **Request a Demo → /demo/**, TrustRadius badges image on the right.
- Phones: tiles stack; the dark tile stacks copy over badges.
- Copy of the three original cards is unchanged. The dark tile copy is new: please check the claim "earned TrustRadius awards from verified user reviews" against the badges.
- The old "Get Started" button under the cards is gone (the dark tile is the CTA). The final "See Where Every Dollar Goes" band is unchanged.
- The TrustRadius badges image moved out of the testimonials band into the dark tile. It still points at the mip.com URL; upload it to the media library and swap the URL.

## Styles
`assets/sass/momentive.scss` (new "Bento grid" block at the end) → recompiled `assets/css/momentive.css`. Only that file was compiled; if you run the directory-wide sass build, results are the same. If bento gets reused on more than one page, it could move to its own stylesheet.

## Verify in WordPress
Class names on groups (Advanced → CSS class), the lead tile's photo bleed at several widths, no invalid-content prompts, and the dark tile contrast. Not run in WordPress.
