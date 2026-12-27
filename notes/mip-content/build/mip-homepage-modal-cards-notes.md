# MIP homepage: modal-card version

File: `mip-homepage-modal-cards.html`. Your current homepage blocks (the 2026-12-24 paste), with **How MIP Accounting Helps** swapped from the problem-scroll tabs to a 2x2 grid of `momentive/modal-card` blocks. Everything else is untouched, including Explore (still the four tabs; to be rethought).

## The block: `blocks/modal-card/` (new, no build step)
- **Card face** (attributes, edited in the sidebar): eyebrow, light first line + bold second line of the headline, screenshot, accent colour. The whole card is the click target (a real `<button>` inside the `<h3>`, stretched over the card), with the expand icon as the affordance.
- **Modal body** is ordinary inner blocks (paragraph, list, buttons), edited in place under a dashed "Popup content" area in the editor. The modal title is the card headline.
- **Desktop:** centred modal, copy on the left, image on an accent-tinted panel on the right, close button top right. Esc, backdrop click and the close button all close it, with a short exit animation.
- **Phones (<= 781px):** the same dialog becomes a bottom sheet with a drag handle. Swipe down to dismiss: from the handle at any time, or from anywhere once the sheet is scrolled to the top. Past ~110px or a fast flick it closes; otherwise it springs back.
- One shared `<dialog>` per page, built on first open; inner blocks are cloned in. Body scroll is locked while open. Focus returns to the card on close.
- **Deep link:** give a card an HTML anchor (Advanced panel) and `/#anchor` opens it on load. None are set on the homepage.
- **No JS / scripting off:** the modal content is shown inline in the card.
- **Layout is native:** a Group with a grid layout (2 columns) and the class `mc-grid`; one column below 782px.
- Registered in `momentive_module_registry()` after `infographic-preview`.

## Copy on the four cards
Eyebrow / headline / accent (placeholders, change in the sidebar):
1. Fund accounting / One system for **every fund** / teal #00606c
2. Reporting and budgeting / Dashboards and reports **inside the system** / blue #1d63d6
3. Purchasing and payroll / Purchasing and payroll **that connect to the books** / purple #7a4fbf
4. Audit and controls / Controls that keep finances **audit-ready** / orange #c2410c

Modal text, bullets and links are the same as the four problem-scroll panels they replace (docx wording). The images are the same four screenshots. Each modal has Request a Demo plus an outline link to the feature page.

## Notes and open items
- **Not verified in a running WordPress** (no PHP runtime; PHP and JS were syntax-checked only). Check: the block in the inserter, the editor canvas (card face + popup area), the dialog on a real page, swipe on a real phone (iOS Safari especially: `touchmove` is non-passive and `touch-action: none` is on the handle), and that the saved block markup doesn't trigger "invalid content".
- Images are set by URL (`mediaUrl`) because the media IDs aren't known; pick them in the media library to switch to attachment IDs (gives srcset and the library alt text).
- Dense screenshots still look small in the card crop. The modal shows them large, which is the point, but a tighter crop or a framed laptop image would help. The framed `*-laptop.webp` and `*-overlay.webp` images in `notes/mip-uploads/` are drop-in alternatives.
- Colours: accent is used for the eyebrow, expand icon, card hover and the modal image panel (via `color-mix`).
