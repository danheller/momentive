# Frames captured from the MIP overview recordings

Captured 2026-12-23 from the Wistia players on momentivesoftware.com by seeking to a timestamp and taking a browser screenshot, then cropping to the app area (webcam overlay, Zoom bar and Windows taskbar removed). Crops are 1150px wide, saved as `.webp` in `notes/mip-uploads/`. Add the standard alt-text suffix ", powered by Momentive Software".

| File | Recording | Time | Shows | Suggested use |
|---|---|---|---|---|
| `benefit-codes` | 2026-03 overview | 25:46 | Payroll > Payroll Codes > Benefit Codes (401K, Blue Shield PPO, Dental, Health, Life) with expense and liability accounts | Payroll, benefits row |
| `budget-worksheet-months` | MIP Accounting in Action | 34:35 | Budget worksheet spreadsheet with Fund, GL and monthly budget columns | Schools block 2, Budget |
| `statement-revenues-expenses` | 2026-06 overview | 38:20 | DrillPoint Statement of Revenues and Expenses design: month to date, year to date and total year budget, actual, variance, remaining budget | Government hero, Schools reports |
| `administration-menu` | 2026-03 overview | 33:20 | Dashboard with the Administration menu open (Audit Trails, System Activity, Manage User Groups, Manage Users) | Cloud and Government security rows |
| `dashboard-actual-vs-budget` | 2026-06 overview | 28:20 | Dashboard with report favorites, Actual vs Budget Expense chart and a tooltip | Cloud hero, Budget hero |

## Caveats
- **Video quality:** frames come from a compressed screen share, so text is softer than your native screenshots. Re-export from MIP if any go above half page width.
- **Mouse cursor** is visible in `benefit-codes` (over the table), `administration-menu` and `statement-revenues-expenses`. Retouch or re-record if wanted.
- **`statement-revenues-expenses` is a report template.** The numbers are placeholders (99,999.99) and the column headers show `<ENDDATE>`. Don't present as real data; a populated version would be better.
- **Demo account:** screens show the demo user `csmith.demo` and the demo organization `SENG_888_DEMO1`. No client data was visible. `administration-menu` and `dashboard-actual-vs-budget` show demo figures. Check with the product team that the demo data is fine to publish.
- **Window chrome:** the Windows taskbar and browser tab bar were cropped out. `budget-worksheet-months` has its top breadcrumb cropped off.
- **Not found in any of the four recordings:** EWS timesheets, direct deposit setup, a pay-run checklist, fund/grant setup, a binding-budget view, forecast scenarios. Timesheet and reimbursement screens appear only in the Microix workflow modules (2026-03 overview, about 23:00 to 25:00), which use different branding.
- **Not used:** the October overview (year-end close) shows Organization Settings, Close Fiscal Year and Report Builder screens. They didn't match anything on the needs list, but they are useful for a year-end page (about 20:00 to 40:00).
- Recordings may have rights or consent issues for the presenters' webcam; none is included in the crops.

## Framed versions (added 2026-12-23)
Each frame was re-captured at higher resolution where possible, retouched, and composited into the design assets. Originals above are kept for reference. All are `.webp`, 1200px wide.

| File | Frame | Notes |
|---|---|---|
| `dashboard-actual-vs-budget-laptop.webp` | MacBook Air | Cropped to the left 72% (sidebar, report favorites, Actual vs Budget chart); presenter webcam cropped out, cursor removed |
| `statement-revenues-expenses-laptop.webp` | MacBook Air | Cursor removed; still a placeholder-number template |
| `budget-worksheet-months-laptop.webp` | MacBook Air | Shows January to August only; bottom fades into the page background; two faint cursor traces remain |
| `benefit-codes-overlay.webp` | Navy rounded rectangle | Bleeds off the right edge, cut at the Status column; both cursors removed |
| `administration-menu-overlay.webp` | Navy rounded rectangle | Made from the lower-resolution first capture, so it is the softest of the five; the Administration menu would be worth re-exporting natively |

Frame notes: laptop notch drawn to match `laptop-image.png`; no drop shadow added; recropped to the laptop's aspect ratio, so right-hand columns are lost.
