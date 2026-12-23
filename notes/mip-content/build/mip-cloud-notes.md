# MIP Cloud build notes

Source: `notes/mip-content/mip-cloud-ai-package.docx`. Files: `mip-cloud.html` (main page), `mip-cloud-baa.html` (gated legal callout). Not verified in a running WordPress.

## Setup
- URL stays `https://www.mip.com/product/mip-cloud/` (docx: no redirect). Your Schools edit used `/products/mip-cloud/`, so I used that for in-page links; confirm which is canonical.
- Meta title: Cloud Fund Accounting Software for Nonprofits | MIP Cloud (57). Meta description: Run cloud fund accounting software with MIP Cloud. Reach your books 24/7, skip server upkeep & keep audit-ready security. Request a demo. (137)
- Primary keyword: cloud fund accounting software (unvalidated).
- Upload from `notes/mip-uploads/`: accounting-dashboard, bank-reconciliation, audit-trails, report-favorites, sarahs-dashboard, woman-working-on-laptop, paper-and-laptop.
- Testimonials: `migrations/create-mip-cloud-testimonials.php` (dry run first; `live`, `--user=<admin>`), tag `mip-cloud`. Then set the Query Loop's tag filter in the editor. Dedupes by quote text.
- This is a **product** page, not a Solutions or Who We Serve post. Paste into the product's content.

## Gated BAA content (held back)
The docx says publish the legal block and FAQ 6 only on BAA go-live.
- `mip-cloud-baa.html`: the legal callout, paste directly after the Security row (anchor `#baa`). Text is verbatim from the docx. The docx's editor notes mention a missing verb in the legal text, but the two paragraphs in the draft don't contain the sentence they quote, so recheck against the Asana task. The heading is new copy and needs legal review.
- FAQ 6, add as a sixth accordion item: Q "Does MIP Accounting support healthcare organizations that handle PHI?" A: first legal paragraph, "Healthcare organizations that handle protected health information (PHI) can now sign a Business Associate Agreement (BAA) with Momentive Software for MIP Accounting. The BAA spells out how we receive, use, disclose, and safeguard PHI while providing our services."
- Link to the HIPAA page (`momentivesoftware.com/products/mip-accounting/hipaa-compliance/`) once live. No HIPAA badge.
- Confirm BAA eligibility (Cloud-Modern only vs. all of MIP Accounting) first.

## Gaps in the docx, filled by me
- **Block 5 (Migration) copy is missing.** The pills list Migration and the docx labels five blocks, but only four are written. I wrote the heading "Move from on-premise in three steps", the intro line, and three bullets from the design note and the live page: the 3-step process and the just-under-four-hours restore, plus the system-requirements link. The graphic is a native text card using the design note's three step lines.
- **FAQ 3 (migration time) has no answer** (the docx numbering skips from 2 to 4). I drafted it from the 3-step process.
- **MIP On-Premise product column:** no copy in the docx, only the link. Copy is mine. Link is `/products/on-premise/` (docx says `/product/on-premise/`); same product-URL question as above.
- Explore slots are empty (no child pages), per the spec.

## Flags for the editor
- Verify: "more than 20,000 users" (the docx's own text says 20,000, while its notes say 25,000 from an undated blog); the just-under-four-hours restore; Azure; MFA; Bank Feed for Modern.
- Advanced Security may be an add-on, not included with MIP Cloud. Block 2 is verbatim; soften if it is.
- "Executive View license" name and view-only access.
- Report count: copy says "hundreds"; live pages disagree (340+ vs 135).
- Quotes need current-client confirmation. Judy M. appears on Government with a different quote; her title here is "Clerk" (docx) and "Town Clerk" there.
- "Momentive handle backups" (benefit 2) has a missing "s", verbatim from the docx. Fix?
- GiveSmart blurb: keep or drop at Phase 2.
- Docx formatting quirk: block 3 body and its first bullet ("Statements of functional expenses") were run together; I split them.
