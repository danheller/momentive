# MIP Core Modules: build notes

Source: `mip-core-modules-ai-package.docx`. Output: `mip-core-modules.html` (copy/paste block HTML, 225 blocks, balanced). Same conventions as the MIP Cloud page. Not verified in a running WordPress.

## Structure
Breadcrumb, hero (H1 eyebrow "Fund Accounting Modules", swoop headline, 3 outcomes, intro, demo button, `custom-dashboard` laptop with a pill), four benefits beside a photo, "Meet MIP Core" intro with five anchor pills, **11-module map** (native: ledger banner plus boxed columns), five capability blocks with three bullets each and graphics, section CTA, four add-on cards, testimonial slider (3 quotes), "Run MIP Your Way" (MIP Cloud, MIP On-Premise), Buyer's Guide card, six-question FAQ accordion with FAQ schema, demo prefooter.

## Before publishing
- **Testimonials:** run `migrations/create-mip-core-modules-testimonials.php` (dry run first, then `live --user=<admin>`). It tags the three quotes `mip-core-modules`. Humberto D. and Alison R. match the Cloud script, Karen K. matches the Budget script, so it mostly tags existing posts. The slider currently queries all testimonials; restrict it to the tag in the Query Loop if you want only these three.
- **Image files:** upload the `.webp` files from `notes/mip-uploads/` to the media library. Image URLs in the HTML use `/wp-content/uploads/2026/12/{name}.webp`; change them to the real URLs.
- **Links:** add-on and Explore links use the `/solutions/...` paths from the Cloud page (the docx lists `/product/...`). MIP Cloud and On-Premise use `/products/mip-cloud/` and `/products/on-premise/`. Confirm all slugs.

## Copy I changed
- Intro paragraph: "We're accounting for you future" became "We're accounting for your future".
- FAQ 6: "run in both MIP Cloud" became "both MIP Cloud and MIP On-Premise". Confirm.
- H2s are title case. The five capability titles (H3) keep the module names from the docx and are long; the docx says Content may shorten them.
- "MIP On-Premise" card copy is mine (the docx gives only the link and anchor text). Confirm.
- FAQ 4 links to the bank reconciliation blog post (link 11 in the docx).
- Buyer's Guide card: the docx gives one sentence and a button; I added "GUIDE" and "Comparing systems?" to match the other pages. The card photo's alt text is generic.
- The optional Wistia video slot ("Meet MIP Accounting") was not built; the docx says to keep the live video. Add it to the hero or below the intro if wanted.

## Open items from the docx editor list
- Report-template count: no number used. Confirm one figure across MIP pages (135, 150+, 340+ are all in circulation), then add the optional FAQ.
- Confirm the 11-module list, that Budget Management and Grants Administration are core, and the name "Accounts Receivable Reporting" (vs "with Billing").
- Forms Designer signature rule, and the "cloud-only" claims for Bank Feed and the dashboard (PMK).
- Footer link /product/modules/ and the /product/add-on-modules/ card: check they don't 404.
- Three quotes repeat on other MIP pages.

## Image gaps
See the "Core Modules" section of `mip-image-needs.md`: no screens exist for Grants Administration, Forms Designer, Data Import/Export, EFT or the A/R aging report, and the module-icon hero collage is not designed.
