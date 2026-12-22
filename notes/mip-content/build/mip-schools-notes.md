# MIP Schools — build notes

Source: `mip-content/mip-schools-ai-package.docx`. Output: `notes/mip-content/build/mip-schools.html` (paste into the code editor of a new **Solutions** post).

## Setup
- **Post type / URL:** Solutions, slug `accounting-for-schools` → `/solutions/accounting-for-schools/`. The docx says the URL stays `/accounting-for-schools/`; that only holds if you want this page outside the Solutions structure. Otherwise 301 `/accounting-for-schools/` (and `/solutions/schools/`) to the new URL.
- **Blocker from the docx:** the live page is `noindex, follow` with no canonical. Make sure the new post is indexable.
- **Yoast title:** School Accounting Software for K-12 & Independent Schools
- **Yoast description:** Track every fund, grant & program with school accounting software built for K-12 & independent schools. Budget, report & audit. Request a demo.
- **Images:** upload the six new files in `notes/mip-uploads/` (`custom-dashboard`, `encumbrances`, `budgets`, `revenues-and-expenditures`, `accounting-coworkers`, `woman-thinking-at-laptop`; `allocation-management-report` is already there from Payroll). The HTML points at `/wp-content/uploads/2026/12/{name}.webp`.
- **Testimonials:** `wp eval-file migrations/create-mip-schools-testimonials.php live --user=<admin>` creates 3 posts tagged `mip-schools`. Pick that tag in the Query Loop filters.

## Differences from the docx
- Four capability blocks, not five (the docx has four), so the "Support" pill is dropped (no block to link to).
- "Also included" has a blank fourth bullet in the docx. I used the DrillPoint link from the internal-links table and wrote the sentence ("Drill from any total to its transactions with DrillPoint reports for MIP"). Replace the wording if you prefer.
- Links use `/solutions/…` for Budget, Payroll & HR, core modules, reporting, purchasing and DrillPoint; MIP Cloud stays `/product/`.
- Hero overlay lists the five fund lanes from the design note (Title I, IDEA, food service, capital, general fund) with no balances.

## Copy issues kept verbatim — please check
- Benefit 1 reads "Title I, Funds each stay on their own segment" (broken sentence).
- Docx quote 2 has an ellipsis and a bracketed "[It's]", kept as written (ellipsis shown as …).

## For the editor to confirm
Audience (independent schools and higher ed vs public districts); federal specifics (Title I, IDEA, GASB, federal expenditure reports) apply to MIP as sold on mip.com; TADS integration omitted; report template count omitted; "unlimited live phone support" omitted; both named clients current; third quote runs as "Administrator" (unnamed) or is swapped; overlap with the momentivesoftware.com school page; keyword unvalidated.

Not verified in a running WordPress (no PHP runtime locally).
