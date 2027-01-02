# Homepage with case-study accordion

File: `mip-homepage-case-accordion.html` (builds on `mip-homepage-hero-v2.html`).

## Changes to the page
- The testimonials slider ("What Finance Teams Say About MIP Accounting") is removed.
- New section "Organizations Like Yours Are Getting Results" sits after Explore and before "Fund Accounting Designed Around Your Organization": a wide group containing one `momentive/case-accordion` block with five panels.

## The block (`blocks/case-accordion/`)
ACF block, registered in `momentive_module_registry()` (after `modal-card`), field group `acf-json/group_6b5a0c3e0001.json` (ACF loads it from local JSON; sync it in the ACF UI if it shows as "sync available").
Per panel: organization, color (teal/navy/amber/purple/sky), logo (upload) or logo URL fallback, two stats (value + label), testimonial (post object -> `testimonials`), optional quote/attribution overrides, link + label.
- Quote source: override text if filled, else the testimonial's `testimonial_content`, author name and description. Unpublished testimonials are ignored on the front end.
- Desktop: one panel open, the rest collapse to pale tinted strips with the logo; bright color only on the open panel. Click, keyboard, or hover (short delay). Phones: vertical accordion, tap the open row to close it.
- No JS / editor preview: all panels stacked and open.

## The five panels (as seeded in the HTML)
Lowcountry CAA (teal), Ponca Tribe (amber), Ela Area Public Library (purple), Carolina Family Health Center (navy), USG Foundation (sky). Stats come from each case study. Links go to the case studies on momentivesoftware.com.
- **Quotes are typed into the override fields** (the MIP testimonial posts don't exist yet). After importing the quotes into MIP's `testimonials` CPT, pick each testimonial in the panel and clear the override to keep the quote in sync with the CPT.
- **Logos use `logo_url`** pointing at momentivesoftware.com uploads. Upload the SVGs to MIP's media library, set each panel's Logo, and clear the URL.
- Ela quote is shortened to the first two sentences (the original continues about QuickBooks). Ponca's source testimonial (ID 13125 on Momentive) is a draft; publish it when importing.
- Lowcountry and Ponca attributions in the source data are incomplete ("Fiscal Officer" with no organization; stray spaces in Ponca's title). The Ponca one was tidied here; Lowcountry is shown as-is and the logo supplies the organization.

## Verified / not verified
Rendered the block's PHP with stubbed WordPress functions and checked the layout in headless Chrome (desktop open/hover states, phone). Logos could not load in that sandbox, so check them on the real page. Not run in WordPress: ACF field-group import, the block in the inserter/editor, the block markup in the page (ACF data keys are written by hand).
