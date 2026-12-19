# AMS Fit Explorer: prototype spec (draft v0.1)

Status: first-pass prototype (`prototype.html`) built from existing information. Fit data is a draft and needs product marketing review. Free-text reading is simulated.

## Concept

A visitor sees all eight AMS products immediately. They tell us their problem (chips plus free text), and the board responds: strong fits rise and are highlighted, weak fits are grayed out with a reason, and everything else stays in play. Nothing is gated. A shortlist and optional form come at the end.

It is an evolution of the Get Started AMS Setup Builder, not a rival. Same destination (`/get-started/associations/`), same config-file principle, same HubSpot/GA4 plumbing. The difference is the interaction model: problem-first, all options always visible, and an adaptive question order.

## Principles

1. Problem first. The opening question is "What problem are you trying to solve?", not org size.
2. All options visible from the start. Nothing hidden behind answers.
3. Every gray-out and highlight is explainable in one human-approved sentence. The AI never invents claims.
4. The AI interprets, it doesn't decide. Free text becomes structured signals; scoring is deterministic and auditable.
5. Gray out only on hard constraints or on multiple signals. One vague answer lowers confidence; it doesn't eliminate.
6. Ask only what changes the board. The next question is chosen by how many options its answer would move.
7. Never gate before value. The form appears after the shortlist.

## Screens and interactions

**Board (always visible).** Eight cards. Each shows monogram (placeholder for logo), name, one-liner, a five-pip fit meter, a state badge (In play / Strong fit / Possible / Probably not), and up to two reasons. "Why this?" or "Why not?" expands all reasons. The top strong card gets a "Best match so far" ribbon. Cards reorder with a short animation (respects reduced motion). A live summary line announces counts to screen readers. An add-on row appears when the visitor says what else they run.

**Conversation panel.**
- Step 1: six problem chips (multi-select) and a free-text box with "Try an example" shortcuts. Free text shows what was picked up as removable chips.
- Adaptive questions: org type, revenue, staff (small only), CRM platform (larger only), what else they run. Each shows "Why this question: your answer changes N of 8 options." Every question has Not sure, skip and See my shortlist.
- Answer chips at the top are editable (x to remove).
- Shortlist: top strong picks with one reason each, "Send me my shortlist", "Talk to an expert", "Copy link", "Keep refining". The form (name, email, organization, title, optional phone) comes after.

## Scoring (deterministic)

Base 50 per product, then adjustments:
- Problems: average of the product's 0 to 3 fit per selected problem, centered at 0.45, times 50.
- Revenue band: +20 sweet spot, +6 acceptable, hard out otherwise (reason shown).
- Staff (small products only): small signed bonus or penalty.
- Platform: +25 on match; hard out when the other platform is named (Nimble = Salesforce, Cobalt = Dynamics).
- Org type: +12 strong, -10 weak.
- Extras: +5 per match, capped at +10.

States: Unlikely when hard out, or when score is below 35 with two or more answered dimensions. Strong when within 7 points of the top non-excluded score and at least 62. Everything else is Possible. With no answers, all are In play.

Next question: for each unanswered, relevant question, simulate every option and count how many products change state; ask the one that changes the most. Stop when none would change anything.

## Data

`fit-matrix.json` holds everything the board reads: per product the size bands, org fit, problem fit (0 to 3), reason strings, staff and extras effects. In production this becomes the single config file per segment from the Setup Builder ticket, editable by product marketing without code changes. The same data should also render static "best for / not ideal for" content on product pages (the AEO point from Adam).

## Handoff to HubSpot (on form submit)

Contact fields plus: problems selected, free-text (consider consent and PII handling), org type, revenue band, staff band, platform, extras, ranked products with state, top pick, whether the CTA was "send shortlist" or "talk to an expert". Flag as MQL per the ticket.

## Tracking (GA4 / dataLayer events, prefix `ams_finder_`)

`start`, `problem_toggle`, `free_text`, `problems_done`, `answer`, `skip`, `why_toggle`, `product_click`, `finish_early`, `cta`, `form_submit`. Prototype pushes these to `dataLayer`.

## Regression runs (from the Setup Builder ticket)

| Run | Inputs | Expected top |
|---|---|---|
| Small professional | professional, $500K to $3M, 3 to 10 staff, events + learning | YourMembership (MemberClicks and ThreeSixty also strong) |
| Trade association | trade, $500K to $3M, 3 to 10 staff, careers | ThreeSixty (YourMembership also strong) |
| Larger on Salesforce | professional, $10M to $20M, Salesforce, learning + cert | Nimble; Cobalt grayed out |

## Known gaps and assumptions (to fill later)

- All product fit data is placeholder. Needs a sweet spot per product for staff, members and price; "not for" cases; org types served.
- ThreeSixty vs MemberClicks for trade and chambers is unresolved (also an open dependency in the ticket).
- Free text is a keyword simulation. Production: call the existing Anthropic integration server-side, return structured signals only, validate against the known vocabulary (same hallucination-guard pattern as `resource-relevance.php`), rate-limit, disclose AI use.
- No signal yet for: global or multi-entity, current system or migration source, budget, timeline, certification depth.
- Pricing: only WildApricot's "free to start" is shown. Add "starting at" only where public.
- Product logos are placeholders (monograms). Use real logos from the product posts.
- Not built: `?setup=` link restore, entry-module handoff (pre-answered org type), mobile sticky summary, real HubSpot submit.
- No tests with real visitors yet. Rich's booth phrases would make a good test set for the free-text reader.

## WordPress build notes

Fits the theme conventions: a no-build JS block (`momentive/ams-fit-explorer`) with the matrix as a JSON file in the theme, scoring in plain JS, styles in SCSS using theme.json tokens, assets enqueued conditionally via `momentive_content_has_block()`. Free-text endpoint as a REST route beside `inc/resources.php`, key from a `wp-config.php` constant.
