# MIP Budget Management: build notes

Pattern: `patterns/mip-budget-management.php` (slug `momentive/mip-budget-management`, Post Types: page, category "momentive-page").
Images: `assets/images/mip/*.webp` (converted from `notes/mip-images`).
Source copy: `notes/mip-content/mip-budget-ai-package.docx`, section 2.

## To publish
1. New Page titled "Budget Management", slug `budget-management`, parent set so the URL is `/product/budget-management/` (or a redirect/permalink rule, depending on how MIP's product URLs are modeled in the rebuild).
2. Insert the "MIP Budget Management" pattern.
3. Yoast title: `Nonprofit Budget Management Software for Grants & Funds`
4. Yoast description: `Plan every fund & grant with nonprofit budget management software. Unlimited budgets, what-if forecasts & overspending alerts. Request a demo.`
5. Redirect `/product/budget-planning-software/` here if it isn't already (per the brief).

## Section map (docx -> blocks)
| Docx slot | Built as |
|---|---|
| Breadcrumb | `momentive/breadcrumbs` |
| H1 / headliner / 3 outcomes / intro / CTA | Hero: eyebrow-style H1, swoop H2, circle-check list, paragraph, button |
| 4 benefits | `is-style-boxed` columns with `icon-block` |
| Capabilities intro + pills | Centered intro + outline buttons that anchor to the blocks |
| 4 capability blocks | Alternating `to-edge` rows, `layered-graphic` + overlays |
| Section CTA | Centered button, /demo/ |
| Also included (4) | 2x2 boxed columns, links per the internal-links table |
| 3 quotes + CTA | Three `core/quote` (shadow-light) cards + button |
| Products | Two boxed cards (Cloud, On-Premise) |
| Resource card | Rounded featured-item group with `paper-and-laptop` image |
| Demo section | `prefooter is-style-bg-rings` |
| 5 FAQs | `momentive/accordion` with `faqSchema` |

## Image use
| Section | Image |
|---|---|
| Hero | `custom-dashboard` (actual vs. budget chart) + `expense-chart` donut overlay |
| Versions | `budget-worksheet` + card listing the six budget types (real text, not aria-hidden) |
| Controls | `pending-invoices` + illustrative "remaining budget" card and warning pill |
| Funds and grants | `financial-statement` (budget statement report builder) |
| Forecasting | `accounting-dashboard` + illustrative what-if bar card |
| Resource card | `paper-and-laptop` |

## Needs a decision / differs from the docx
- **Excel Import pill has no block.** The pills list five items; there are four blocks. I left the Excel Import pill out. The brief also lists an "Can I move budgets between MIP and Excel?" FAQ, but the final draft has only five FAQs (and the "FAQ 5" label appears twice), and the Phase 2 spec says 6 FAQs and 5 blocks. Likely a dropped block + FAQ.
- **On-Premise product card.** The docx gives copy only for MIP Cloud. The On-Premise card uses "Run MIP in your own environment." (borrowed from the MIP demo page FAQ) so it isn't empty. Needs real copy.
- **DrillDown vs. DrillPoint.** Also-included item 3 says "DrillDown capabilities", but the link table anchor is "DrillPoint reports for MIP" and the target is /product/drillpoint/. Built as written with the link on "DrillDown capabilities".
- **Possible typo in copy:** "as your actuals making budget checks" probably wants a comma after "actuals". Left verbatim.
- **Quotes** are static cards, not the Testimonials CPT. The quotes aren't in the testimonials CSV. If they should live in the CPT (to be reused on other MIP pages), create the posts and swap in the slider used on `mip-demo`.
- **Controls and forecasting graphics use sample numbers** ($1,240 remaining, bar values). They are decorative overlays, same convention as the GiveSmart pages. The design direction asked for a real transaction-entry screenshot with the remaining-budget panel; none in `mip-images` shows it, so `pending-invoices` stands in.
- Hero background gradient copied from `mip-demo` (lavender). The MIP palette is teal; swap if the product pages should be teal-tinted.
- Not built (not in the spec): client logo strip, TrustRadius badges (the docx moves them to the global footer), Explore slots (no child pages), optional callout/video slots.
- The editor items in section 7 of the docx still apply (unnamed fiscal director quote, Cloud vs. On-Premise for the budget view, definition in FAQ 5, quote reuse).

## Verification status
Written without WordPress available. Checked: PHP lint, balanced block comments, every block's JSON attributes parse, copy compared against the docx. Not checked: editor validation (no "Attempt Block Recovery" prompts), overlay positions on the real screenshots, mobile layout, anchor links. Open the page in the editor and on the front end first.


## Revision 2 (2026-12-21): Momentive solution-page style

Rebuilt to follow the structure of the Momentive Accounting solution page, keeping the edits made in the Site Editor
(accounting-dashboard hero image, expense-chart photo overlay, swoop on "every transaction", `no-shadow` graphics,
boxed-column gap, `large` benefit headings, prefooter after the FAQ, FAQ JSON copied verbatim).

- **Hero gradient:** `linear-gradient(oklch(0.926858 0.0222414 230.675), rgb(255,255,255))` (the computed value of the
  Accounting hero). Hard-coded because a Page has no `--page-accent-color`. Other tints now use the theme presets
  `white-to-superlight` and `dark-navy`; the lavender gradients and neutral row tints are gone.
- **Structure added:** sticky "Budgeting features in [MIP logo] / Get a Demo" bar (links to `#demo`, the prefooter), circle
  icon-blocks (`shape: circle`, `extralight`, `accent`), `icon-link` pill row, icon + H3 headings (`heading-block`) in each
  capability row, plain bullet lists in rows (circle checks only in the hero), dark `featured-item` guide card, FAQ eyebrow.
- **Not carried over:** client-logo strip and the 5K+ / 40% impact stats (no MIP source for those numbers), the HubSpot
  demo form section (MIP form embed unknown; CTAs go to /demo/), per-row "Explore" links (no MIP sub-pages).
- **Quotes now query the Testimonials CPT** (`core/query` + `momentive/testimonial`, 3-column grid, latest 3). Create the
  posts with `migrations/create-mip-budget-testimonials.php` (dry run by default, `live` to write; tags them
  `mip-budget-management`). A pattern cannot hardcode a term ID, so after inserting the page select that tag in the Query
  Loop's Tags filter, or the grid shows the 3 newest testimonials of any kind.
- **Alt text:** `config/profiles/mip.php` gets `brand.alt_rewrite` (`MIP Accounting` -> `MIP Accounting, Powered by Momentive
  Software`), applied at render time like GiveSmart. It only rewrites alts that already contain "MIP Accounting", so image alts
  in the pattern end with the product name ("... in MIP Accounting") to read naturally after the rewrite.
- **Unverified (no WordPress here):** custom-gradient group validation, gradient vs. `is-style-bg-dots`, sticky bar reveal,
  testimonial cards in a grid, render-time alt rewrite.
