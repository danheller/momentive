<?php
/**
 * Title: Webinar Series Content
 * Slug: momentive/webinar-series-content
 * Description: Full-page layout for a multi-session webinar series. Includes
 *              hero with registration form, about section, series schedule with
 *              collapsible session cards, speaker profiles, bottom registration
 *              form, social share, and prefooter CTA.
 * Post Types: webinar
 * Inserter: true
 */
?>

<!-- Hero: breadcrumb + status badge + title + date range + bullets + form -->
<!-- wp:group {"className":"series-hero alignfull hero-background is-style-bg-ellipse","style":{"spacing":{"padding":{"top":"var:preset|spacing|large","bottom":"var:preset|spacing|large"}}}} -->
<div class="wp-block-group series-hero alignfull hero-background is-style-bg-ellipse" style="padding-top:var(--wp--preset--spacing--large);padding-bottom:var(--wp--preset--spacing--large)">

<!-- wp:acf/back-link {"name":"acf/back-link","data":{"url":"/webinars/","label":"All Posts"},"mode":"preview"} /-->

<!-- wp:columns {"className":"post-layout"} -->
<div class="wp-block-columns post-layout">

<!-- wp:column {"className":"post-content no-padding"} -->
<div class="wp-block-column post-content no-padding">

<!-- wp:acf/webinar-status {"name":"acf/webinar-status","mode":"preview"} /-->

<!-- wp:post-title {"level":1} /-->

<!-- wp:acf/webinar-schedule {"name":"acf/webinar-schedule","mode":"preview"} /-->

<!-- wp:paragraph -->
<p>Add a brief description of this series — what it covers, who it's for, and why it matters.</p>
<!-- /wp:paragraph -->

<!-- wp:group {"className":"series-highlights-wrap","style":{"spacing":{"margin":{"top":"var:preset|spacing|small"}}}} -->
<div class="wp-block-group series-highlights-wrap" style="margin-top:var(--wp--preset--spacing--small)">
<!-- wp:list {"className":"series-highlights"} -->
<ul class="wp-block-list series-highlights">
<li>Highlight one — key takeaway or topic</li>
<li>Highlight two — key takeaway or topic</li>
<li>Highlight three — key takeaway or topic</li>
</ul>
<!-- /wp:list -->
</div>
<!-- /wp:group -->

<!-- wp:buttons {"style":{"spacing":{"margin":{"top":"var:preset|spacing|medium"}}}} -->
<div class="wp-block-buttons" style="margin-top:var(--wp--preset--spacing--medium)">
<!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="#register-now">Register now</a></div>
<!-- /wp:button -->
<!-- wp:button {"className":"is-style-superlight"} -->
<div class="wp-block-button is-style-superlight"><a class="wp-block-button__link wp-element-button" href="#series-schedule">Jump to the schedule</a></div>
<!-- /wp:button -->
</div>
<!-- /wp:buttons -->

</div>
<!-- /wp:column -->

<!-- wp:column {"className":"post-sidebar"} -->
<div class="wp-block-column post-sidebar">

<!-- wp:acf/webinar-form-heading {"name":"acf/webinar-form-heading","mode":"preview"} /-->

<!-- wp:acf/hubspot-form {"name":"acf/hubspot-form","data":{"hubspot_embed_code":"","_hubspot_embed_code":"field_6a2873ba3bf87","two_step":"0","_two_step":"field_6a35626f3a11b"},"mode":"preview"} /-->

<!-- Scribble annotation — Reenie Beanie font, arrow via CSS ::before, hidden on mobile -->
<!-- wp:paragraph {"className":"scribble-note"} -->
<p class="scribble-note">new sessions monthly</p>
<!-- /wp:paragraph -->

</div>
<!-- /wp:column -->

</div>
<!-- /wp:columns -->

</div>
<!-- /wp:group -->


<!-- About the Series -->
<!-- wp:group {"className":"alignfull","style":{"spacing":{"padding":{"top":"var:preset|spacing|large","bottom":"var:preset|spacing|large"}}}} -->
<div class="wp-block-group alignfull" style="padding-top:var(--wp--preset--spacing--large);padding-bottom:var(--wp--preset--spacing--large)">

<!-- wp:group {"layout":{"type":"constrained"}} -->
<div class="wp-block-group">

<!-- wp:paragraph {"className":"is-style-eyebrow"} -->
<p class="is-style-eyebrow">About the Series</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":2} -->
<h2 class="wp-block-heading">Add the series headline here</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Add the first paragraph of context about the series — what research, data, or trends is driving it. This section should give visitors enough background to understand why the series exists and why it matters to them.</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p>Add a second paragraph if needed — describe the kind of content they can expect, the depth of conversation, or the community they're joining.</p>
<!-- /wp:paragraph -->

<!-- wp:group {"className":"is-style-bg-light","style":{"spacing":{"padding":{"top":"var:preset|spacing|medium","bottom":"var:preset|spacing|medium","left":"var:preset|spacing|medium","right":"var:preset|spacing|medium"},"margin":{"top":"var:preset|spacing|medium"}},"border":{"radius":"1rem"}}} -->
<div class="wp-block-group is-style-bg-light" style="padding:var(--wp--preset--spacing--medium);margin-top:var(--wp--preset--spacing--medium);border-radius:1rem">
<!-- wp:columns {"verticalAlignment":"center"} -->
<div class="wp-block-columns are-vertically-aligned-center">
<!-- wp:column -->
<div class="wp-block-column">
<!-- wp:heading {"level":4,"style":{"spacing":{"margin":{"bottom":"var:preset|spacing|x-small"}}}} -->
<h4 class="wp-block-heading" style="margin-bottom:var(--wp--preset--spacing--x-small)">Get a Preview of the Upcoming Research Report</h4>
<!-- /wp:heading -->
<!-- wp:paragraph {"style":{"spacing":{"margin":{"top":"0"}}}} -->
<p style="margin-top:0">Brief description of the report or resource on offer — one or two sentences.</p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:column -->
<!-- wp:column {"width":"200px"} -->
<div class="wp-block-column" style="flex-basis:200px">
<!-- wp:buttons {"layout":{"type":"flex","justifyContent":"right"}} -->
<div class="wp-block-buttons">
<!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="#">Download Now</a></div>
<!-- /wp:button -->
</div>
<!-- /wp:buttons -->
</div>
<!-- /wp:column -->
</div>
<!-- /wp:columns -->
</div>
<!-- /wp:group -->

</div>
<!-- /wp:group -->

</div>
<!-- /wp:group -->


<!-- Series Schedule -->
<!-- wp:group {"id":"series-schedule","className":"series-schedule alignfull is-style-bg-light","style":{"spacing":{"padding":{"top":"var:preset|spacing|large","bottom":"var:preset|spacing|large"}}}} -->
<div class="wp-block-group series-schedule alignfull is-style-bg-light" id="series-schedule" style="padding-top:var(--wp--preset--spacing--large);padding-bottom:var(--wp--preset--spacing--large)">

<!-- wp:group {"layout":{"type":"constrained"}} -->
<div class="wp-block-group">

<!-- wp:paragraph {"className":"is-style-eyebrow","style":{"text":{"textAlign":"center"}}} -->
<p class="is-style-eyebrow" style="text-align:center">Series Schedule</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":2,"textAlign":"center"} -->
<h2 class="wp-block-heading has-text-align-center">What Members Expect Now. How Leading Associations Are Responding.</h2>
<!-- /wp:heading -->

<!-- ═══ SESSION 1 ═══ -->
<!-- wp:group {"className":"session-card"} -->
<div class="wp-block-group session-card">

<!-- wp:group {"className":"session-layout"} -->
<div class="wp-block-group session-layout">

<!-- wp:group {"className":"session-date-col"} -->
<div class="wp-block-group session-date-col">
<!-- wp:paragraph {"className":"session-day-name"} -->
<p class="session-day-name">Wednesday</p>
<!-- /wp:paragraph -->
<!-- wp:paragraph {"className":"session-date-num"} -->
<p class="session-date-num">30</p>
<!-- /wp:paragraph -->
<!-- wp:paragraph {"className":"session-month"} -->
<p class="session-month">September</p>
<!-- /wp:paragraph -->
<!-- wp:paragraph {"className":"session-time"} -->
<p class="session-time">12:30 PM ET</p>
<!-- /wp:paragraph -->

<!-- CE badge — visible in both open and closed states -->
<!-- wp:group {"className":"session-ce-badge"} -->
<div class="wp-block-group session-ce-badge">
<!-- wp:image {"className":"ce-logo","style":{"layout":{"selfStretch":"fixed","flexSize":"1.5rem"}}} -->
<figure class="wp-block-image ce-logo"><img src="" alt="CAE continuing education logo"/></figure>
<!-- /wp:image -->
<!-- wp:paragraph -->
<p>1.0 CE</p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->
</div>
<!-- /wp:group -->

<!-- wp:group {"className":"session-content-col"} -->
<div class="wp-block-group session-content-col">

<!-- wp:paragraph {"className":"session-number"} -->
<p class="session-number">Session 1</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":3,"className":"session-title"} -->
<h3 class="wp-block-heading session-title"><a href="#">The Member Advantage: What Members Prove, What's Slipping, and Where AI Changes Everything</a></h3>
<!-- /wp:heading -->

<!-- Collapsible: description + presenters. Closed by default. JS adds .is-open to .session-card -->
<!-- wp:group {"className":"session-detail"} -->
<div class="wp-block-group session-detail">
<!-- wp:group {"className":"session-detail-inner"} -->
<div class="wp-block-group session-detail-inner">

<!-- wp:paragraph -->
<p>Add the full session description here. This can include multiple paragraphs, bullet points, embedded video previews, or any other block content editors want to include.</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p>Does your association truly understand what members expect today? This session explores new data on what members value, where satisfaction is slipping, and how AI is reshaping the game.</p>
<!-- /wp:paragraph -->

<!-- wp:list -->
<ul class="wp-block-list">
<li>Does membership actually advance career success?</li>
<li>Why are associations not meeting member expectations, and what can they do?</li>
<li>How to retain members whose employers decide on membership</li>
<li>Which learning platforms do Gen Z members actively choose?</li>
</ul>
<!-- /wp:list -->

<!-- Presenter mini-profiles inside the session -->
<!-- wp:acf/webinar-presenters {"name":"acf/webinar-presenters","data":{"layout":"list","_layout":"field_6a448a69ebb4b","show_headshots":"1","_show_headshots":"field_6a4542d50b10a"},"mode":"preview"} /-->

</div>
<!-- /wp:group -->
</div>
<!-- /wp:group -->

<!-- Tags -->
<!-- wp:group {"className":"session-tags"} -->
<div class="wp-block-group session-tags">
<!-- wp:paragraph {"className":"session-tag"} -->
<p class="session-tag">Association Management</p>
<!-- /wp:paragraph -->
<!-- wp:paragraph {"className":"session-tag"} -->
<p class="session-tag">Member Experience</p>
<!-- /wp:paragraph -->
<!-- wp:paragraph {"className":"session-tag"} -->
<p class="session-tag">AI &amp; Technology</p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->

<!-- Toggle button — JS replaces text content on open/close -->
<!-- wp:buttons -->
<div class="wp-block-buttons">
<!-- wp:button {"className":"is-style-superlight session-toggle","style":{"spacing":{"margin":{"top":"var:preset|spacing|x-small"}}}} -->
<div class="wp-block-button is-style-superlight session-toggle"><button class="wp-block-button__link wp-element-button" aria-expanded="false">Read more</button></div>
<!-- /wp:button -->
</div>
<!-- /wp:buttons -->

</div>
<!-- /wp:group -->

</div>
<!-- /wp:group -->

</div>
<!-- /wp:group -->
<!-- ═══ / SESSION 1 ═══ -->


<!-- More sessions added monthly note -->
<!-- wp:paragraph {"className":"series-note","textAlign":"center","style":{"spacing":{"margin":{"top":"var:preset|spacing|medium","bottom":"var:preset|spacing|medium"}}}} -->
<p class="series-note has-text-align-center" style="margin-top:var(--wp--preset--spacing--medium);margin-bottom:var(--wp--preset--spacing--medium)">New sessions added monthly! Check back soon for the next session in this series.</p>
<!-- /wp:paragraph -->

<!-- wp:buttons {"layout":{"type":"flex","justifyContent":"center"}} -->
<div class="wp-block-buttons">
<!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="#register-now">Register for Your Session(s) Now</a></div>
<!-- /wp:button -->
</div>
<!-- /wp:buttons -->

</div>
<!-- /wp:group -->

</div>
<!-- /wp:group -->


<!-- Our Speakers -->
<!-- wp:group {"className":"alignfull","style":{"spacing":{"padding":{"top":"var:preset|spacing|large","bottom":"var:preset|spacing|large"}}}} -->
<div class="wp-block-group alignfull" style="padding-top:var(--wp--preset--spacing--large);padding-bottom:var(--wp--preset--spacing--large)">

<!-- wp:group {"layout":{"type":"constrained"}} -->
<div class="wp-block-group">

<!-- wp:paragraph {"className":"is-style-eyebrow"} -->
<p class="is-style-eyebrow">Our Speakers</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":2} -->
<h2 class="wp-block-heading">Meet the Experts</h2>
<!-- /wp:heading -->

<!-- wp:acf/webinar-presenters {"name":"acf/webinar-presenters","data":{"layout":"two-columns","_layout":"field_6a448a69ebb4b","show_headshots":"1","_show_headshots":"field_6a4542d50b10a"},"mode":"preview"} /-->

</div>
<!-- /wp:group -->

</div>
<!-- /wp:group -->


<!-- Register Now (bottom form) -->
<!-- wp:group {"id":"register-now","className":"alignfull is-style-bg-light","style":{"spacing":{"padding":{"top":"var:preset|spacing|large","bottom":"var:preset|spacing|large"}}}} -->
<div class="wp-block-group alignfull is-style-bg-light" id="register-now" style="padding-top:var(--wp--preset--spacing--large);padding-bottom:var(--wp--preset--spacing--large)">

<!-- wp:group {"layout":{"type":"constrained"}} -->
<div class="wp-block-group">

<!-- wp:paragraph {"className":"is-style-eyebrow"} -->
<p class="is-style-eyebrow">Register Now</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":2} -->
<h2 class="wp-block-heading">Reserve your spot today</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Select the sessions you want to attend. Registrants will receive access to the live session and the recording.</p>
<!-- /wp:paragraph -->

<!-- wp:columns -->
<div class="wp-block-columns">

<!-- wp:column -->
<div class="wp-block-column">
<!-- wp:post-featured-image /-->
</div>
<!-- /wp:column -->

<!-- wp:column {"className":"post-sidebar"} -->
<div class="wp-block-column post-sidebar">

<!-- wp:acf/webinar-form-heading {"name":"acf/webinar-form-heading","mode":"preview"} /-->

<!-- wp:acf/hubspot-form {"name":"acf/hubspot-form","data":{"hubspot_embed_code":"","_hubspot_embed_code":"field_6a2873ba3bf87","two_step":"0","_two_step":"field_6a35626f3a11b"},"mode":"preview"} /-->

</div>
<!-- /wp:column -->

</div>
<!-- /wp:columns -->

</div>
<!-- /wp:group -->

</div>
<!-- /wp:group -->


<!-- Social Share -->
<!-- wp:momentive/social-share /-->


<!-- Prefooter CTA (dark) -->
<!-- wp:group {"className":"alignfull is-style-bg-dark prefooter","style":{"spacing":{"padding":{"top":"var:preset|spacing|large","bottom":"var:preset|spacing|large"}}}} -->
<div class="wp-block-group alignfull is-style-bg-dark prefooter" style="padding-top:var(--wp--preset--spacing--large);padding-bottom:var(--wp--preset--spacing--large)">

<!-- wp:group {"layout":{"type":"constrained"},"style":{"text":{"textAlign":"center"}}} -->
<div class="wp-block-group" style="text-align:center">

<!-- wp:heading {"level":2,"textAlign":"center","fontSize":"xl"} -->
<h2 class="wp-block-heading has-text-align-center has-xl-font-size">Add the prefooter CTA headline here</h2>
<!-- /wp:heading -->

<!-- wp:buttons {"layout":{"type":"flex","justifyContent":"center"},"style":{"spacing":{"margin":{"top":"var:preset|spacing|medium"}}}} -->
<div class="wp-block-buttons" style="margin-top:var(--wp--preset--spacing--medium)">
<!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="#">Download Now</a></div>
<!-- /wp:button -->
</div>
<!-- /wp:buttons -->

</div>
<!-- /wp:group -->

</div>
<!-- /wp:group -->
