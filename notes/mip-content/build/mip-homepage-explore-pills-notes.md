# Homepage with pill-tab Explore (ClickUp-style)

File: `mip-homepage-explore-pills.html` — same as `mip-homepage-modal-cards.html` except the Explore section (`#explore`).

## What changed
- `momentive/tabs` now uses `is-style-pills content-width` (new style, `assets/sass/tabs.scss` → `assets/css/tabs.css`, recompiled; old rules untouched).
- Each panel is a two-column `core/columns` (36/64): left = H3 headline + one-line blurb; right = a `link-rows` group of `link-row` cards (icon-block + title link + short line). Whole card is clickable (title link stretched with `::before`), arrow on the right.
- Modules uses `link-rows link-rows--two` (two columns, one column on phones).
- Heading, anchor `explore`, and hero button link are unchanged.

## Copy
| Tab | Headline | Blurb |
|---|---|---|
| Products | Run MIP the way your IT team prefers (new, approved) | Cloud is hosted and maintained for you… |
| Modules | Start with the core, add what you need | Begin with the core modules and add more when you need them. |
| Who we serve | Built for how you're funded | Purpose-built for nonprofits and government entities. |
| Integrations | Revenue shouldn't be typed in twice | MIP integrates with the systems you already have. |

Row descriptions were shortened to one line (Core modules, Payroll and HR, Also included). Who we serve keeps your current three rows (no Healthcare row, as in your version). Millennium and Fundraising 50 stay in Integrations.

## Things to know
- Pill color uses `--wp--preset--color--primary`; set `--pill-accent` on the tabs block if you want something else.
- On phones the pills simply wrap (no dropdown, unlike `minimal`). If four pills feel crowded, we can add the select.
- Inactive pills are dashed, active is solid with a light tint; hover goes solid.
- `.link-row` styles are scoped to `.is-style-pills` for now.
- Not verified in WordPress: check the style appears (it's applied via className, so type `is-style-pills` in Advanced), no "invalid content" prompts on the new groups, and panel heights when switching tabs.
