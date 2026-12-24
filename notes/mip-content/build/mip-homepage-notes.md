# MIP homepage: draft and proposals

Source: `mip-homepage-ai-package.docx` plus the blocks already built in the editor (logo strip, three values, "Meet MIP Accounting" band with stats). Output: `mip-homepage.html` (copy/paste block HTML, 211 blocks, balanced, icons checked). Not verified in a running WordPress. This is a design proposal, not a straight transfer of the docx: every change is listed below so you can revert any of it.

## What the page does now (top to bottom)
1. **Hero (new concept).** H1 eyebrow "MIP Fund Accounting Software", headline "Follow every dollar of your mission." (the docx's own suggested header), your subhead and both buttons. The visual is your existing `mip-custom-reporting-dashboard` image (already in the media library) with a layered "Every dollar, by fund" donut card and three fund pills (Restricted grants, Capital campaign, General operating). It carries the docx's design concept: one total broken into restricted and unrestricted funds. The donut and pills are illustrative and marked decorative; no dollar figures.
2. **Logo strip**, as built.
3. **Three values**, as built, with Get Started.
4. **Meet MIP Accounting band** with stats, as built, minus the integrations paragraph (moved to 5).
5. **Revenue Shouldn't Have to Be Typed in Twice (new section).** The integrations paragraph, split into two cards (GiveSmart; AMS products) that both land on "your MIP general ledger". Docx facts only.
6. **How MIP Accounting Helps.** The nine icon items regrouped into four sticky-scroll panels (the `problem-scroll` tabs style used on the demo page): Track every fund; See where you stand; Run purchasing and payroll; Stay audit-ready. Each panel has a screenshot, three checks and an Explore link. The nine items are all present. Panels add one connective sentence each, written from facts on the other MIP pages; the budget bullet ("unlimited budgets, forecasts, and what-if scenarios") and "audit trails" bullet come from the Explore and Cloud pages.
7. **Explore MIP Accounting (`#explore`).** The four /product/ groups as one compact horizontal tab strip (Products, Modules, Who we serve, Integrations) on a gradient band, instead of four stacked lists.
8. **Fund Accounting Designed Around Your Organization.** The three sub-blocks as three boxed cards, plus Get Started.
9. **What Finance Teams Say** slider (first 3 testimonials) and the TrustRadius badge.
10. **Closing demo band (not in the docx).** "See Where Every Dollar Goes".

## Copy I changed from the docx (revert freely)
- Headline: the docx H1 is "MIP Accounting: Accounting for your Future". I moved the keyword phrase to the H1 eyebrow ("MIP Fund Accounting Software") and used "Follow every dollar of your mission" as the headline. The docx's own header suggestion is the source. If SEO wants the full H1 line, the eyebrow can carry "MIP Accounting".
- Section H2s are title case; "Typed in Twice" and "How MIP Accounting Helps" are new or reworded.
- Who we serve card one-liners (Schools, Government) and the Millennium, Fundraising 50 and Marketplace one-liners are mine; the docx gives only names. Confirm or cut. Healthcare is left out of Who we serve per the docx flag.
- Integrations Marketplace links to `/integrations/` (a guess); AMS has no link.
- Add-on and module links use the `/solutions/...` paths from the other pages.
- The closing band and its copy are new.

## Open questions from the docx (unchanged)
Stats values (the 4,600 / 20K+ / 540 you built), healthcare in the audience list, DrillPoint in the module list, Millennium and Fundraising 50 still sold, quotes current, logo-strip link targets, the /product/ 301.

## Ideas not built (and why)
- **Product strip hero (the GiveSmart approach).** A tilted, drifting row of product screens that opens a lightbox. It would work, but the only screens we have are wide windows; framed in the laptop or navy overlay they could fill the strip. Worth trying once there are a few more screens.
- **Pair claims with quotes.** Put the Karen K. quote under "Stay steady as funding gets more complex", the Humberto D. quote under "Replace workarounds", and the CAPCIL quote under the cloud point, instead of a separate slider. More persuasive; costs the Testimonials CPT query, so it would need static quote blocks.
- **A real fund drill-down hero.** One total that splits into funds on scroll (count-up plus the donut animating). The pieces exist in `graphic-meter` and `layered-graphic`; it would need a small scroll hook.
- **A "workarounds vs MIP" comparison** for sub-block 2 using the existing `comparison-table` block.

## Image needs
- Hero: the docx concept is a finance lead reviewing a fund-by-fund report (one total split into restricted and unrestricted). A real MIP screen showing that split is what's missing; the page uses the existing custom reporting dashboard.
- How MIP helps: `pending-invoices-and-credits`, `custom-dashboard`, `payroll-worksheet` and `audit-trails` are reused; the first and third are stand-ins.
- Everything in Explore is text and icons; if the docx's /product/ card images are wanted, they weren't provided.
