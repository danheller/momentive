# MIP Government (who-we-serve) build notes

Source: `notes/mip-content/mip-government-ai-package.docx`. Paste `mip-government.html` into a new **Who We Serve** post (`/who-we-serve/government/`). Not verified in a running WordPress.

## Setup
- Meta title: Government Fund Accounting Software for Local Governments (57 chars)
- Meta description: Manage GASB reporting, multi-year budgets & interfund activity with government fund accounting software built for local government. Get a demo. (143)
- Primary keyword: government fund accounting software (not validated).
- **Redirect:** the docx says the URL stays `/solutions/government/`. Because the page is now a who-we-serve post, add a 301 `/solutions/government/` to `/who-we-serve/government/`.
- Upload `notes/mip-uploads/` images to the media library (page expects `/wp-content/uploads/2026/12/{name}.webp`): financial-statement, pending-invoices-and-credits, gasb-reporting, budgets, allocation-management-report, audit-trails, office-team-meeting, large-meeting-talk.
- Testimonials: run `migrations/create-mip-government-testimonials.php` (dry run first; `live`, `--user=<admin>`). Jacob O. already exists from Budget, so he is only tagged. Then set the Query Loop's tag filter to `mip-government` in the editor.

## Links
- Explore links go to `/solutions/core-modules/` and `/solutions/budget-management/`. Confirm both exist (Budget may now be elsewhere).
- Also Included links: payroll-hr, purchasing-and-accounting, nonprofit-reporting-software, drillpoint (all `/solutions/…`).
- MIP Cloud links to `/products/mip-cloud/`, as in your Schools edit.

## My additions (not in the docx)
- Fourth Also Included item (DrillPoint). The docx bullet was blank; wording is mine.
- FAQ 6 "Can MIP work with utility billing software?" The brief lists six FAQs but gives five answers; I drafted this one from the intro and links table.
- CUSI Utility Billing column copy, derived from the intro sentence. The docx gives only a link. The section is headed "Pair MIP with Utility Billing" (the docx suggestion was loose).
- Binding-budget overlay (Approved / Committed / Spent bars): illustrative proportions only.
- The webinar card eyebrow says WEBINAR, not GUIDE.

## Flags for the editor
- Hero intro says "in line with those rules" but no rules are named. Dangling reference; left verbatim.
- "Annual Comprehensive Financial Report" (ACFR): confirm naming is current (GASB 98).
- "Net position" here vs "net assets" on the live page.
- "More than 40 years" vs 30+ on other MIP pages.
- Confirm the CUSI partnership is current and the link works.
- "Fraud protection built into workflows": confirm or soften.
- FAQ 4's definition of a binding budget is general guidance, not an MIP claim.
- Quotes need current-client confirmation.
- The Government Accounting Buyer's Guide had no momentivesoftware.com match and was dropped.
- Docx quirks: the Block 2 body paragraph was formatted as a bullet.
