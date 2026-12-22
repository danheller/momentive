# MIP Payroll & HR — build notes

Source: `mip-content/mip-payroll-hr-ai-package.docx`. Output: `notes/mip-content/build/mip-payroll-hr.html` (paste into the code editor of a new **Solutions** post).

## Setup
- **Post type:** Solutions (MIP profile has solutions on, products off). Slug `nonprofit-payroll-human-resource-management`.
- **Redirect:** 301 `/product/nonprofit-payroll-human-resource-management/` → `/solutions/nonprofit-payroll-human-resource-management/`.
- **Yoast title:** Nonprofit Payroll & HR Software Built for Fund Accounting
- **Yoast description:** Run nonprofit payroll & HR software inside MIP Accounting. Allocate wages to grants, offer staff self-service & stay report-ready. Request a demo.
- **Images:** upload the files in `notes/mip-uploads/` to the media library. The HTML points at `/wp-content/uploads/2026/12/{name}.webp`; if WordPress files them elsewhere, find/replace that prefix. The layered graphics fall back to that URL (no attachment ID), and the side photo/guide image have no IDs, so re-pick them in the editor if you want them tracked in the media library.
- **Testimonials:** `wp eval-file migrations/create-mip-payroll-testimonials.php live --user=<admin>` creates 3 posts tagged `mip-payroll-hr`. The Query Loop has no tag filter, so pick that tag in its Filters.

## Section map / images
Hero `allocation-management-report` (donut overlay, no invented figures) · Benefits side photo `colleagues-with-laptop` · Payroll `report-favorites` · HR `hr-form` · Direct deposit `payroll-report` · Self-service `employee-record` · Benefits `payroll-worksheet` · Guide card `paper-and-laptop` (reuse of the Budget upload).
Added beyond the docx text: a 4-step "timesheet to general ledger" row (from the docx design suggestions). Alt text ends with ", powered by Momentive Software".

## Copy issues kept verbatim (docx) — please check
- Hero intro says "MIP People" (editor note says copy never uses it) and "stay are all in one place" is a typo.
- Direct deposit body ends with no period ("…from built-in software"), reads as a fragment; block has 2 bullets, not 3.
- "Leave rates calculated from FTE" likely means "Leave accrual rates".
- Cloud and On-Premise links left at /product/ (as in the Budget post); the purchasing link `/solutions/purchasing-and-accounting/` is planned, not live.

## For the editor to confirm
Product name (MIP People vs Payroll & HR); client quotes and org names cleared; "Also included" may be add-on modules; compliance claims; allocation by grant happens in the pay run (PMK); pre-noting definition; On-Premise blurb comes from a 10/2024 page; keyword unvalidated. No EWS or benefits-enrollment screenshots exist, so those rows use stand-in images (the worksheet image is also used on Budget).

Not verified in a running WordPress (no PHP runtime locally): editor block validation, overlay positions, the testimonial slider.
