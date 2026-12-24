# DrillPoint: build notes

Source: `mip-drillpoint-ai-package.docx`. Output: `mip-drillpoint.html` (copy/paste block HTML, 202 blocks, balanced). Same conventions as the Cloud and Core Modules pages. Not verified in a running WordPress.

## Structure
Breadcrumb, hero (H1 eyebrow "DrillDown and DrillPoint Reports for MIP", swoop headline, 3 outcomes, intro, demo button, DrillPoint statement laptop), four benefits beside a photo, "What MIP Gives You for Reporting" intro with five anchor pills, **drill path** (native three boxed columns: report value, document, transaction), five capability blocks (DrillDown, built-in reports, dashboards, compliance, DrillPoint for Excel), section CTA, four add-on cards, testimonial slider (3 quotes), "Run MIP Your Way", accounting guide card, six-question FAQ accordion with FAQ schema, demo prefooter.

## Before publishing
- **Testimonials:** run `migrations/create-mip-drillpoint-testimonials.php` (dry run first, then `live --user=<admin>`). It creates three posts tagged `mip-drillpoint`. The Karen K. quote is the longer version from this docx, so it won't match the shorter one from the Budget script and creates a separate post. The slider queries all testimonials; restrict it to the tag if you want only these three.
- **Image files:** upload the `.webp` files from `notes/mip-uploads/`. URLs in the HTML use `/wp-content/uploads/2026/12/{name}.webp`; replace them with the real URLs.
- **Links:** `/solutions/...` paths match the Cloud and Core Modules pages (the docx lists `/product/...`); MIP Cloud and On-Premise use `/products/...`. Confirm slugs.

## Copy I changed
- The docx labels the first FAQ "Drilldown"; I used "DrillDown" throughout to match the headline.
- Drill path order is report value, document, transaction (from FAQ 6 and the docx's "three levels"). The design direction lists "Board report line, MIP transactions, source document", which reverses documents and transactions. Confirm which is right.
- Several docx FAQ questions and the "Do I need Microsoft Excel?" question had no `[FAQ n]` label in the file; I kept the docx order (the brief's order differs).
- H2s are title case.
- The Guide card text is the docx's one-sentence resource card plus the "GUIDE" label I use on the other pages.
- The brief lists a HopeWorks client-story section; the final draft folds it into a quote. I followed the final draft and left out the HopeWorks context sentence.

## Open items from the docx editor list
- **Partner sign-off:** every DrillPoint claim is from the live page (updated 10/2024). Confirm with Capital Business Solutions or PMK, and whether DrillPoint works with both MIP Cloud and On-Premise.
- How clients buy DrillPoint (Momentive or Capital Business Solutions); no pricing line was added.
- HopeWorks approval for the quote; whether the Christina P. and Karen K. quotes (general MIP reporting) are acceptable here.
- Strategy call: should DrillPoint keep its own page long-term?
- The 150-plus report count: Core Modules left the number out because other pages disagree (135, 150+, 340+); this page uses 150-plus as the docx does. Align the pages.

## Image gaps
See the "DrillPoint" section of `mip-image-needs.md`. The page has no real DrillPoint-in-Excel chart report or drill-down screen; two rows use stand-ins.
