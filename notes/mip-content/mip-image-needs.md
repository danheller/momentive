# MIP rebuild: images missing or needing improvement

Running list, one section per page. "Stand-in" means the page uses an existing image that doesn't show the thing the copy describes. Sizes are source pixel widths in `notes/mip-images/`; the layered graphics are shown at roughly half the page width, so ~1200px wide is plenty.

## Budget Management (`mip-budget-management`)
Image choices are from my build notes, so check them against the live post.
- **Transaction entry with budget view / over-budget warning:** stand-in (a generic transaction screen). Needs a screenshot of entry with the remaining-budget view and the validation warning.
- **What-if / forecast scenarios:** stand-in (a dashboard). Needs a forecast or scenario-comparison screen.
- **Hero:** dashboard is generic. A budget-versus-actual view would match the headline better.

## Payroll & HR (`mip-payroll-hr`)
- **Employee Web Services portal (self-service row):** missing. Uses `enployee-record` (an HR record). Needs a timesheet entry or approval screen from EWS. (File name is also misspelled: `enployee-record.png`.)
- **Benefits enrollment (benefits row):** missing. Uses `payroll-worksheet`, which is also used on Budget. Needs an employee benefits election screen.
- **Direct deposit:** stand-in (`payroll-report`). Needs a direct deposit setup or NACHA file screen.
- **Process checklist (payroll row):** stand-in (`report-favorites`). Needs a pay-run process checklist screen.
- **Hero:** `allocation-management-report` works, but the docx concept is a finance lead at a laptop with a pay run summary split across three fund lines. A designed or composited graphic would be stronger.
- **"Timesheet to general ledger" flow:** built with native blocks and icons. A designer-made version could replace it.
- **Side photo (benefits):** `colleagues-with-laptop`, generic. Docx says to avoid handshake or generic HR stock.

## Schools (`mip-schools`)
- **Fund / grant setup (block 1):** stand-in (`encumbrances`, a report list). Needs the chart of accounts with segments, or a fund-by-fund balance screen showing Title I, IDEA, food service.
- **Grant budget across periods (block 2):** weak. `budgets` is a small crop of calculation options. Needs a multi-period grant budget view.
- **Reports (block 3):** `revenues-and-expenditures` is acceptable. A GASB or federal expenditure report screen would match the copy better (`gasb-reporting.png` is a diagram, not a screen).
- **Payroll (block 4):** reuses `allocation-management-report` from the Payroll page.
- **Hero:** `custom-dashboard` is generic. The design direction asks for a business manager at a desk with a fund-by-fund view (Title I, general fund, food service); no school photo exists. The labeled fund lanes are a native overlay, so a designed "one budget split into fund lanes with balances" graphic would be a good upgrade.
- **Side photo (benefits) and guide card:** `accounting-coworkers` and `woman-thinking-at-laptop` are generic office photos. Design note says no classroom, apple, or chalkboard stock.
- **Video:** the docx says keep the live Wistia video. It is not on the page yet (no embed code in the inputs).

## Government (`mip-government`)
- **Hero:** `financial-statement` is a generic report builder. The docx wants a fund statement with a binding-budget column; no such screen exists.
- **Binding budget (budgets row):** reuses `budgets` (a small crop of calculation options). The approved / committed / spent bars are a native overlay with illustrative proportions, no dollar figures. Needs a screen showing a binding budget or encumbrance-aware budget by department.
- **Security and fraud (security row):** stand-in (`audit-trails`). Needs a role/permission setup screen or a fraud-control view.
- **Cost allocation row:** reuses `allocation-management-report` (also on Payroll and Schools).
- **Utility billing:** the docx suggests a two-box diagram (CUSI Utility Billing to MIP Accounting). Not built; the CUSI column is text only. Needs a designed diagram, plus approval to show the CUSI logo.
- **Webinar card image:** `large-meeting-talk` is only 440px wide and soft at card size. Needs a larger photo or the webinar's own thumbnail.
- **Side photo (benefits):** `office-team-meeting` is generic. No government photography exists (docx says avoid capitol, flag and gavel stock).

## MIP Cloud (`mip-cloud`)
- **Hero:** `accounting-dashboard` (laptop with the dashboard) is close to the docx concept. The concept is a finance lead working remotely with the Cloud Dashboard open; the people photos in `mip-images` don't show a dashboard. A composited photo plus dashboard would be stronger.
- **Security row:** stand-in (`audit-trails`, also on Government). The docx suggests a layered graphic (access and permissions, encryption, MFA, audit trail, SOC) or the live "MIP-cloud-everywhere-2" image; neither is in the inputs.
- **Migration row:** no image; the docx wants a 3-step timeline graphic. The page uses a native text card. A designed timeline would replace it.
- **Classic vs Modern:** the optional comparison table was not built (rows need PMK confirmation).
- **Reports row:** `report-favorites` (also on Payroll). Shows favorites, not the report templates themselves.
- **Side photo (benefits):** `woman-working-on-laptop`, generic.
- **Guide card:** `paper-and-laptop`, reused.
- **HIPAA:** `hipaa-compliant.png` exists but is deliberately NOT used. The docx bans a HIPAA badge.

## Core Modules (`mip-core-modules`)
- **Hero:** the docx asks for a refreshed collage of module icons in the five groups. The page uses `custom-dashboard` (laptop with four KPIs and three chart types, matching the dashboard module) plus a "11 core modules" pill. A designed module-icon collage would be stronger.
- **Module map:** the docx's 11-module map (five groups around one ledger and chart of accounts) is built natively on the page as a ledger banner plus boxed columns, no image. A designed diagram could replace it.
- **No product screen exists for these modules:** Grants Administration, Forms Designer (check, statement and purchase order layouts), Data Import/Export, Electronic Funds Transfer and the Accounts Receivable aging report. The recordings don't show them.
- **General Ledger row:** stand-in (`revenues-and-expenditures`, a Report Builder screen). A journal voucher or chart of accounts screen would show the ledger itself.
- **Payables row:** `pending-invoices-and-credits`, reused from Government.
- **Receivables and cash row:** `bank-reconciliation`, reused from Cloud.
- **Budgets and grants row:** `budgets` (Add Budget Worksheet dialog). Nothing shows a grant.
- **Reporting and data row:** `report-favorites`, reused from Cloud and Payroll.
- **Side photo (benefits):** `accounting-coworkers`, generic.
- **Guide card:** `paper-and-laptop`, reused; the alt text is generic ("software comparison").

## DrillPoint (`mip-drillpoint`)
- **Hero:** the docx wants an Excel window with a DrillPoint board report (chart plus statement) beside an MIP transaction detail panel, showing the drill-down link, using partner-approved screenshots. The page uses `statement-revenues-expenses-laptop` (the DrillPoint statement template, placeholder numbers). A chart-bearing report and a drill-down detail panel don't exist in the recordings and would need Capital Business Solutions or the product team.
- **No drill-down screen exists anywhere in the inputs or recordings:** report value to document to transaction. The DrillDown row uses `revenues-and-expenditures` (Report Builder setup) as a stand-in. The 3-step drill path from the docx is built natively as three boxed columns, no image.
- **Built-in reports row:** `financial-statement` (Report Builder column setup). It shows the editor, not the 150-plus report list.
- **Dashboards row:** `dashboard-actual-vs-budget-laptop` (framed recording frame).
- **Compliance row:** `gasb-reporting`, reused from Government. Nothing shows a GAAP or FASB statement.
- **DrillPoint in Excel row:** stand-in `budget-worksheet-months-laptop`, which is MIP's in-browser worksheet, not Excel. Needs a real DrillPoint-in-Excel screenshot, ideally with a chart.
- **Side photo (benefits):** `woman-thinking-at-laptop`, generic.
- **Guide card:** `paper-and-laptop`, reused; alt text says "board report".

## Captured from the MIP overview recordings (2026-12-23)
Five frames are in `notes/mip-uploads/`. Details, timestamps and alt text are in `notes/mip-content/mip-recording-captures.md`.
- **Payroll, benefits row:** `benefit-codes` (Payroll Codes > Benefit Codes) is a better fit than `payroll-worksheet`.
- **Schools block 2 (grant budget across periods) and Budget:** `budget-worksheet-months` (monthly budget worksheet with fund and GL segments).
- **Government hero (statement with a budget column), Schools reports:** `statement-revenues-expenses`. It is a report template with placeholder numbers.
- **Cloud and Government security rows:** `administration-menu` (Audit Trails, Manage User Groups). Shows where security lives, not the permission setup itself.
- **Cloud hero, Budget hero:** `dashboard-actual-vs-budget`.
- **Still not found:** Employee Web Services timesheets, direct deposit setup, pay-run checklist, fund/grant setup screens, a binding budget or encumbrance-aware budget view, forecast scenarios. The recordings only show timesheets and reimbursements in the Microix workflow product.

## Framed recording images (2026-12-23)
`*-laptop.webp` and `*-overlay.webp` versions of the five captures are also in `notes/mip-uploads/`; see `mip-recording-captures.md`.

## Across pages
- **Reuse:** `paper-and-laptop` (Budget and Payroll guide cards), `allocation-management-report` (Payroll, Schools and Government), `payroll-worksheet` (Budget and Payroll).
- **Client logos:** none. Quote cards are text-only. If logos are wanted, they need to come from the clients.
- **Screenshots at ~1060px:** fine at current sizes; for a retina look on the large graphics, ask for 2x exports.
