<?php
/**
 * Title: MIP Budget Management
 * Slug: momentive/mip-budget-management
 * Description: Budget Management leaf page for MIP Accounting (replaces mip.com/product/budget-management/). Draft built from mip-budget-ai-package.docx, using the Phase 2 Feature/Child structure and the MIP screenshot set in assets/images/mip/.
 * Categories: momentive-page
 * Post Types: page
 * Inserter: true
 */

$img_hero      = esc_url( get_theme_file_uri( 'assets/images/mip/accounting-dashboard.webp' ) );
$img_donut     = esc_url( get_theme_file_uri( 'assets/images/mip/expense-chart.webp' ) );
$img_worksheet = esc_url( get_theme_file_uri( 'assets/images/mip/budget-worksheet.webp' ) );
$img_entry     = esc_url( get_theme_file_uri( 'assets/images/mip/pending-invoices.webp' ) );
$img_statement = esc_url( get_theme_file_uri( 'assets/images/mip/financial-statement.webp' ) );
$img_dashboard = esc_url( get_theme_file_uri( 'assets/images/mip/accounting-dashboard.webp' ) );
$img_logo      = esc_url( get_theme_file_uri( 'assets/images/mip-logo.svg' ) );
$img_guide     = esc_url( get_theme_file_uri( 'assets/images/mip/paper-and-laptop.webp' ) );
?>
<!-- wp:group {"className":"breadcrumb-bar","layout":{"type":"constrained"}} -->
<div class="wp-block-group breadcrumb-bar"><!-- wp:momentive/breadcrumbs /--></div>
<!-- /wp:group -->

<!-- wp:group {"className":"hero-background is-style-bg-dots","style":{"color":{"gradient":"linear-gradient(oklch(0.926858 0.0222414 230.675),rgb(255,255,255))"}},"layout":{"type":"constrained"}} -->
<div class="wp-block-group hero-background is-style-bg-dots has-background" style="background:linear-gradient(oklch(0.926858 0.0222414 230.675),rgb(255,255,255))"><!-- wp:group {"align":"full","className":"hero","style":{"spacing":{"padding":{"top":"var:preset|spacing|large","bottom":"var:preset|spacing|large"}}},"layout":{"type":"constrained","wideSize":"","contentSize":""}} -->
<div class="wp-block-group alignfull hero" style="padding-top:var(--wp--preset--spacing--large);padding-bottom:var(--wp--preset--spacing--large)"><!-- wp:columns -->
<div class="wp-block-columns"><!-- wp:column {"verticalAlignment":"center","width":"55%","className":"page-header"} -->
<div class="wp-block-column is-vertically-aligned-center page-header" style="flex-basis:55%"><!-- wp:heading {"level":1,"className":"is-style-eyebrow","style":{"typography":{"textAlign":"left"}}} -->
<h1 class="wp-block-heading has-text-align-left is-style-eyebrow">Budget Management Software</h1>
<!-- /wp:heading -->

<!-- wp:heading {"className":"is-style-has-swoop","style":{"typography":{"textAlign":"left"}}} -->
<h2 class="wp-block-heading has-text-align-left is-style-has-swoop">Build unlimited budget versions and measure <strong>every transaction</strong> against it.</h2>
<!-- /wp:heading -->

<!-- wp:list {"className":"is-style-circle-checks"} -->
<ul class="wp-block-list is-style-circle-checks"><!-- wp:list-item -->
<li>Budgets tied to every fund, grant, and program</li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li>Warnings before spending goes over budget</li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li>Forecasts you can test before the year changes</li>
<!-- /wp:list-item --></ul>
<!-- /wp:list -->

<!-- wp:paragraph {"style":{"typography":{"textAlign":"left"}}} -->
<p class="has-text-align-left">Your program director asks how much of the grant is left. Right now, that means checking a spreadsheet, then the ledger, then doing the math. MIP’s nonprofit budget management software keeps budgets in the same system as your general ledger, so the answer is already on screen as transactions post.</p>
<!-- /wp:paragraph -->

<!-- wp:buttons {"layout":{"type":"flex","justifyContent":"left"}} -->
<div class="wp-block-buttons"><!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="/demo/">Request a Demo</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:column -->

<!-- wp:column {"verticalAlignment":"center","width":"45%"} -->
<div class="wp-block-column is-vertically-aligned-center" style="flex-basis:45%"><!-- wp:momentive/layered-graphic {"mediaUrl":"<?php echo $img_hero; ?>","mediaAlt":"Dashboard comparing actual expenses to budget in MIP Accounting","mediaWidth":1060,"mediaHeight":642,"photoParallax":false,"className":"no-shadow","style":{"border":{"radius":"0px"}}} -->

<!-- wp:momentive/graphic-overlay {"anchorX":"left","offsetX":-2,"offsetY":-6,"width":32,"enter":"fade-right","variant":"photo","style":{"spacing":{"padding":{"top":"var:preset|spacing|xx-small","bottom":"var:preset|spacing|xx-small","left":"var:preset|spacing|xx-small","right":"var:preset|spacing|xx-small"}}},"backgroundColor":"base"} -->
<!-- wp:image {"width":"148px","height":"auto","aspectRatio":"0.8915196679558532","sizeSlug":"full","linkDestination":"none","style":{"spacing":{"margin":{"top":"0rem","right":"0rem","bottom":"0rem","left":"0rem"}}}} -->
<figure class="wp-block-image size-full is-resized" style="margin-top:0rem;margin-right:0rem;margin-bottom:0rem;margin-left:0rem"><img src="<?php echo $img_donut; ?>" alt="Expense by designation donut chart in MIP Accounting" style="aspect-ratio:0.8915196679558532;width:148px;height:auto"/></figure>
<!-- /wp:image -->
<!-- /wp:momentive/graphic-overlay -->

<!-- wp:momentive/graphic-pill {"icon":"bx-line-chart","text":"Budget vs. actual","look":"chip","anchorX":"right","anchorY":"top","offsetX":2,"offsetY":-4,"depth":-40,"enter":"fade-left","delay":300} /-->

<!-- /wp:momentive/layered-graphic --></div>
<!-- /wp:column --></div>
<!-- /wp:columns --></div>
<!-- /wp:group --></div>
<!-- /wp:group -->

<!-- wp:group {"className":"alignfull","style":{"spacing":{"margin":{"top":"0","bottom":"0"}}},"layout":{"type":"constrained"}} -->
<div class="wp-block-group alignfull" style="margin-top:0;margin-bottom:0"><!-- wp:group {"className":"is-style-sticky-bar","style":{"border":{"radius":{"topLeft":"2rem","topRight":"2rem","bottomLeft":"2rem","bottomRight":"2rem"}}},"backgroundColor":"base","layout":{"type":"flex","flexWrap":"nowrap","justifyContent":"space-between"}} -->
<div class="wp-block-group is-style-sticky-bar has-base-background-color has-background" style="border-top-left-radius:2rem;border-top-right-radius:2rem;border-bottom-left-radius:2rem;border-bottom-right-radius:2rem"><!-- wp:paragraph {"fontSize":"large"} -->
<p class="has-large-font-size"><strong>Budgeting features in</strong></p>
<!-- /wp:paragraph -->

<!-- wp:image {"lightbox":{"enabled":false},"sizeSlug":"full","linkDestination":"none"} -->
<figure class="wp-block-image size-full"><img src="<?php echo $img_logo; ?>" alt="MIP Accounting"/></figure>
<!-- /wp:image -->

<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="#demo">Get a Demo</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:group -->

<!-- wp:group {"className":"narrow","style":{"spacing":{"padding":{"top":"var:preset|spacing|medium","bottom":"var:preset|spacing|small"}}},"layout":{"type":"constrained"}} -->
<div class="wp-block-group narrow" style="padding-top:var(--wp--preset--spacing--medium);padding-bottom:var(--wp--preset--spacing--small)"><!-- wp:heading {"className":"balance fitted","style":{"typography":{"textAlign":"center"}}} -->
<h2 class="wp-block-heading has-text-align-center balance fitted">Why finance teams budget in MIP</h2>
<!-- /wp:heading --></div>
<!-- /wp:group -->

<!-- wp:columns {"style":{"spacing":{"blockGap":{"top":"2.5rem","left":"var:preset|spacing|x-small"}}},"className":"is-style-boxed animate-on-scroll\u002d\u002dstagger"} -->
<div class="wp-block-columns is-style-boxed animate-on-scroll--stagger"><!-- wp:column -->
<div class="wp-block-column"><!-- wp:momentive/icon-block {"iconId":"bx-layer","shape":"circle","backgroundColor":"extralight","iconColor":"accent"} /-->

<!-- wp:heading {"level":3,"fontSize":"large"} -->
<h3 class="wp-block-heading has-large-font-size">Unlimited budgets for any question you have</h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Create original, revised, operating, capital, multi-year, and what-if budgets, then compare them side by side in reports.</p>
<!-- /wp:paragraph --></div>
<!-- /wp:column -->

<!-- wp:column -->
<div class="wp-block-column"><!-- wp:momentive/icon-block {"iconId":"bx-bell","shape":"circle","backgroundColor":"extralight","iconColor":"accent"} /-->

<!-- wp:heading {"level":3,"fontSize":"large"} -->
<h3 class="wp-block-heading has-large-font-size">Catch overspending at the point of entry</h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>MIP warns you when a transaction you’re posting would push a fund over budget, and you set the rules that matter to your organization.</p>
<!-- /wp:paragraph --></div>
<!-- /wp:column -->

<!-- wp:column -->
<div class="wp-block-column"><!-- wp:momentive/icon-block {"iconId":"bx-calendar","shape":"circle","backgroundColor":"extralight","iconColor":"accent"} /-->

<!-- wp:heading {"level":3,"fontSize":"large"} -->
<h3 class="wp-block-heading has-large-font-size">Budget grants on their own calendar</h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Track grants outside your fiscal year and build cross-year budgets, all without workarounds.</p>
<!-- /wp:paragraph --></div>
<!-- /wp:column -->

<!-- wp:column -->
<div class="wp-block-column"><!-- wp:momentive/icon-block {"iconId":"bx-git-compare","shape":"circle","backgroundColor":"extralight","iconColor":"accent"} /-->

<!-- wp:heading {"level":3,"fontSize":"large"} -->
<h3 class="wp-block-heading has-large-font-size">Plan for any funding scenario</h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Run unlimited what-if scenarios to see how a cut, a new award, or a delayed reimbursement changes your position.</p>
<!-- /wp:paragraph --></div>
<!-- /wp:column --></div>
<!-- /wp:columns --></div>
<!-- /wp:group -->

<!-- wp:group {"style":{"spacing":{"padding":{"top":"var:preset|spacing|large","bottom":"0"}}},"layout":{"type":"constrained"}} -->
<div class="wp-block-group" style="padding-top:var(--wp--preset--spacing--large);padding-bottom:0"><!-- wp:heading {"className":"balance fitted","style":{"typography":{"textAlign":"center"},"spacing":{"margin":{"bottom":"var:preset|spacing|x-small"}}},"fontSize":"xxx-large"} -->
<h2 class="wp-block-heading has-text-align-center balance fitted has-xxx-large-font-size" style="margin-bottom:var(--wp--preset--spacing--x-small)">Budgeting tools built into your fund accounting</h2>
<!-- /wp:heading -->

<!-- wp:paragraph {"className":"balance fitted","style":{"typography":{"textAlign":"center"}},"fontSize":"medium"} -->
<p class="has-text-align-center balance fitted has-medium-font-size">Every budget in MIP reads from the same chart of accounts as your actuals making budget checks, grant tracking, and board reports possible without a second system. Here’s how the pieces fit.</p>
<!-- /wp:paragraph -->

<!-- wp:group {"className":"feature-buttons center","style":{"spacing":{"padding":{"bottom":"var:preset|spacing|large"}}},"layout":{"type":"constrained"}} -->
<div class="wp-block-group feature-buttons center" style="padding-bottom:var(--wp--preset--spacing--large)"><!-- wp:momentive/icon-link {"url":"#budget-versions","title":"Budget Versions","iconSlug":"bx-layer","accentColor":"#0078ff","className":"is-style-pill"} /-->

<!-- wp:momentive/icon-link {"url":"#budget-controls","title":"Budget Controls","iconSlug":"bx-bell","accentColor":"#0078ff","className":"is-style-pill"} /-->

<!-- wp:momentive/icon-link {"url":"#fund-tracking","title":"Fund Tracking","iconSlug":"bx-folder","accentColor":"#0078ff","className":"is-style-pill"} /-->

<!-- wp:momentive/icon-link {"url":"#forecasting","title":"Forecasting","iconSlug":"bx-trending-up","accentColor":"#0078ff","className":"is-style-pill"} /--></div>
<!-- /wp:group --></div>
<!-- /wp:group -->

<!-- wp:group {"className":"to-edge","style":{"spacing":{"padding":{"top":"var:preset|spacing|medium","bottom":"var:preset|spacing|medium"}}},"layout":{"type":"constrained"},"anchor":"budget-versions"} -->
<div id="budget-versions" class="wp-block-group to-edge" style="padding-top:var(--wp--preset--spacing--medium);padding-bottom:var(--wp--preset--spacing--medium)"><!-- wp:columns -->
<div class="wp-block-columns"><!-- wp:column {"verticalAlignment":"center","width":"50%"} -->
<div class="wp-block-column is-vertically-aligned-center" style="flex-basis:50%"><!-- wp:group {"style":{"spacing":{"blockGap":"var:preset|spacing|xx-small"}},"layout":{"type":"flex","flexWrap":"nowrap","verticalAlignment":"top"}} -->
<div class="wp-block-group"><!-- wp:momentive/icon-block {"iconId":"bx-layer","iconColor":"accent","className":"heading-block"} /-->

<!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">Unlimited budget versions and worksheets</h3>
<!-- /wp:heading --></div>
<!-- /wp:group -->

<!-- wp:paragraph {"fontSize":"medium"} -->
<p class="has-medium-font-size">Produce as many budgets as you need, with custom codes for each. Build new budgets from prior budgets and historical periods, add comparative columns, and set adjustable time periods that run outside your fiscal year.</p>
<!-- /wp:paragraph -->

<!-- wp:list -->
<ul class="wp-block-list"><!-- wp:list-item -->
<li>Compare original, revised, and multi-year budgets in one report</li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li>Reuse history instead of starting from scratch</li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li>Data visualization ready for board and stakeholder updates</li>
<!-- /wp:list-item --></ul>
<!-- /wp:list --></div>
<!-- /wp:column -->

<!-- wp:column {"verticalAlignment":"center","width":"50%"} -->
<div class="wp-block-column is-vertically-aligned-center" style="flex-basis:50%"><!-- wp:momentive/layered-graphic {"mediaUrl":"<?php echo $img_worksheet; ?>","mediaAlt":"The Add Budget Worksheet screen in MIP Accounting","mediaWidth":1060,"mediaHeight":642,"photoParallax":false,"className":"no-shadow","style":{"border":{"radius":"0px"}}} -->

<!-- wp:momentive/graphic-overlay {"offsetX":-4,"offsetY":-6,"width":30,"depth":-20,"enter":"fade-left","decorative":false} -->
<!-- wp:group {"layout":{"type":"constrained"}} -->
<div class="wp-block-group"><!-- wp:paragraph {"style":{"color":{"text":"#5b5268"},"spacing":{"margin":{"top":"0","bottom":"0"}},"typography":{"fontSize":"0.82em"}}} -->
<p class="has-text-color" style="color:#5b5268;margin-top:0;margin-bottom:0;font-size:0.82em">Budget versions</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph {"style":{"spacing":{"margin":{"top":"0","bottom":"0"}},"typography":{"fontWeight":"700"}}} -->
<p style="margin-top:0;margin-bottom:0;font-weight:700">Original</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph {"style":{"spacing":{"margin":{"top":"0","bottom":"0"}},"typography":{"fontWeight":"700"}}} -->
<p style="margin-top:0;margin-bottom:0;font-weight:700">Revised</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph {"style":{"spacing":{"margin":{"top":"0","bottom":"0"}},"typography":{"fontWeight":"700"}}} -->
<p style="margin-top:0;margin-bottom:0;font-weight:700">Operating</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph {"style":{"spacing":{"margin":{"top":"0","bottom":"0"}},"typography":{"fontWeight":"700"}}} -->
<p style="margin-top:0;margin-bottom:0;font-weight:700">Capital</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph {"style":{"spacing":{"margin":{"top":"0","bottom":"0"}},"typography":{"fontWeight":"700"}}} -->
<p style="margin-top:0;margin-bottom:0;font-weight:700">Multi-year</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph {"style":{"spacing":{"margin":{"top":"0","bottom":"0"}},"typography":{"fontWeight":"700"}}} -->
<p style="margin-top:0;margin-bottom:0;font-weight:700">Hypothetical</p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->
<!-- /wp:momentive/graphic-overlay -->

<!-- /wp:momentive/layered-graphic --></div>
<!-- /wp:column --></div>
<!-- /wp:columns --></div>
<!-- /wp:group -->

<!-- wp:group {"className":"to-edge","style":{"spacing":{"padding":{"top":"var:preset|spacing|medium","bottom":"var:preset|spacing|medium"}}},"layout":{"type":"constrained"},"anchor":"budget-controls"} -->
<div id="budget-controls" class="wp-block-group to-edge" style="padding-top:var(--wp--preset--spacing--medium);padding-bottom:var(--wp--preset--spacing--medium)"><!-- wp:columns {"className":"is-style-columns-reverse"} -->
<div class="wp-block-columns is-style-columns-reverse"><!-- wp:column {"verticalAlignment":"center","width":"50%"} -->
<div class="wp-block-column is-vertically-aligned-center" style="flex-basis:50%"><!-- wp:momentive/layered-graphic {"mediaUrl":"<?php echo $img_entry; ?>","mediaAlt":"A transaction entry screen in MIP Accounting","mediaWidth":1068,"mediaHeight":864,"photoParallax":false,"style":{"border":{"radius":"0px"}}} -->

<!-- wp:momentive/graphic-overlay {"offsetX":-4,"offsetY":8,"width":38,"depth":-20,"enter":"fade-left"} -->
<!-- wp:group {"layout":{"type":"constrained"}} -->
<div class="wp-block-group"><!-- wp:paragraph {"style":{"color":{"text":"#5b5268"},"spacing":{"margin":{"top":"0","bottom":"0"}},"typography":{"fontSize":"0.82em"}}} -->
<p class="has-text-color" style="color:#5b5268;margin-top:0;margin-bottom:0;font-size:0.82em">Remaining budget</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph {"className":"is-style-graphic-stat","style":{"spacing":{"margin":{"top":"0","bottom":"0"}},"typography":{"textAlign":"left"}}} -->
<p class="has-text-align-left is-style-graphic-stat" style="margin-top:0;margin-bottom:0">$1,240</p>
<!-- /wp:paragraph -->

<!-- wp:momentive/graphic-meter {"value":88} /--></div>
<!-- /wp:group -->
<!-- /wp:momentive/graphic-overlay -->

<!-- wp:momentive/graphic-pill {"icon":"bx-bell","text":"Over-budget warning","look":"chip","anchorY":"top","offsetX":-3,"offsetY":10,"depth":-35,"enter":"fade-right","delay":400} /-->

<!-- /wp:momentive/layered-graphic --></div>
<!-- /wp:column -->

<!-- wp:column {"verticalAlignment":"center","width":"50%"} -->
<div class="wp-block-column is-vertically-aligned-center" style="flex-basis:50%"><!-- wp:group {"style":{"spacing":{"blockGap":"var:preset|spacing|xx-small"}},"layout":{"type":"flex","flexWrap":"nowrap","verticalAlignment":"top"}} -->
<div class="wp-block-group"><!-- wp:momentive/icon-block {"iconId":"bx-bell","iconColor":"accent","className":"heading-block"} /-->

<!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">Budget controls that work while you post</h3>
<!-- /wp:heading --></div>
<!-- /wp:group -->

<!-- wp:paragraph {"fontSize":"medium"} -->
<p class="has-medium-font-size">Turn on budget control with a single click. Automated validations alert you when a posting would put a fund over budget. A budget view inside transaction entry shows how each transaction affects your budget as you enter it.</p>
<!-- /wp:paragraph -->

<!-- wp:list -->
<ul class="wp-block-list"><!-- wp:list-item -->
<li>Overspending warnings at the point of entry</li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li>Rules you customize for your organization</li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li>Remaining budget visible as each transaction is created</li>
<!-- /wp:list-item --></ul>
<!-- /wp:list --></div>
<!-- /wp:column --></div>
<!-- /wp:columns --></div>
<!-- /wp:group -->

<!-- wp:group {"className":"to-edge","style":{"spacing":{"padding":{"top":"var:preset|spacing|medium","bottom":"var:preset|spacing|medium"}}},"layout":{"type":"constrained"},"anchor":"fund-tracking"} -->
<div id="fund-tracking" class="wp-block-group to-edge" style="padding-top:var(--wp--preset--spacing--medium);padding-bottom:var(--wp--preset--spacing--medium)"><!-- wp:columns -->
<div class="wp-block-columns"><!-- wp:column {"verticalAlignment":"center","width":"50%"} -->
<div class="wp-block-column is-vertically-aligned-center" style="flex-basis:50%"><!-- wp:group {"style":{"spacing":{"blockGap":"var:preset|spacing|xx-small"}},"layout":{"type":"flex","flexWrap":"nowrap","verticalAlignment":"top"}} -->
<div class="wp-block-group"><!-- wp:momentive/icon-block {"iconId":"bx-folder","iconColor":"accent","className":"heading-block"} /-->

<!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">Restricted funds and grants, tracked to the dollar</h3>
<!-- /wp:heading --></div>
<!-- /wp:group -->

<!-- wp:paragraph {"fontSize":"medium"} -->
<p class="has-medium-font-size">A dynamic chart of accounts tracks an unlimited number of funds, grants, services, projects, and locations. Pair it with budget checking, and it helps you keep restricted funds within budget.</p>
<!-- /wp:paragraph -->

<!-- wp:list -->
<ul class="wp-block-list"><!-- wp:list-item -->
<li>Statements of expenditures by date</li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li>Grant tracking outside fiscal years</li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li>Reports that make sense to your board and funders</li>
<!-- /wp:list-item --></ul>
<!-- /wp:list --></div>
<!-- /wp:column -->

<!-- wp:column {"verticalAlignment":"center","width":"50%"} -->
<div class="wp-block-column is-vertically-aligned-center" style="flex-basis:50%"><!-- wp:momentive/layered-graphic {"mediaUrl":"<?php echo $img_statement; ?>","mediaAlt":"A budget statement of revenues and expenditures in the MIP Accounting report builder","mediaWidth":1200,"mediaHeight":785,"photoParallax":false,"className":"no-shadow","style":{"border":{"radius":"0px"}}} -->

<!-- wp:momentive/graphic-pill {"icon":"bx-folder","text":"Restricted funds","look":"chip","anchorY":"top","offsetX":-3,"depth":-35,"enter":"fade-right"} /-->

<!-- wp:momentive/graphic-pill {"icon":"bx-calendar","text":"Grant periods","look":"chip","anchorX":"right","offsetX":-3,"offsetY":10,"depth":-25,"enter":"fade-left","delay":300} /-->

<!-- /wp:momentive/layered-graphic --></div>
<!-- /wp:column --></div>
<!-- /wp:columns --></div>
<!-- /wp:group -->

<!-- wp:group {"className":"to-edge","style":{"spacing":{"padding":{"top":"var:preset|spacing|medium","bottom":"var:preset|spacing|medium"}}},"layout":{"type":"constrained"},"anchor":"forecasting"} -->
<div id="forecasting" class="wp-block-group to-edge" style="padding-top:var(--wp--preset--spacing--medium);padding-bottom:var(--wp--preset--spacing--medium)"><!-- wp:columns {"className":"is-style-columns-reverse"} -->
<div class="wp-block-columns is-style-columns-reverse"><!-- wp:column {"verticalAlignment":"center","width":"50%"} -->
<div class="wp-block-column is-vertically-aligned-center" style="flex-basis:50%"><!-- wp:momentive/layered-graphic {"mediaUrl":"<?php echo $img_dashboard; ?>","mediaAlt":"Dashboard showing actual expense versus budget in MIP Accounting","mediaWidth":1060,"mediaHeight":642,"photoParallax":false,"className":"no-shadow","style":{"border":{"radius":"0px"}}} -->

<!-- wp:momentive/graphic-overlay {"offsetX":-4,"offsetY":-6,"width":30,"depth":-20,"enter":"fade-left"} -->
<!-- wp:group {"layout":{"type":"constrained"}} -->
<div class="wp-block-group"><!-- wp:paragraph {"style":{"color":{"text":"#5b5268"},"spacing":{"margin":{"top":"0","bottom":"0"}},"typography":{"fontSize":"0.82em"}}} -->
<p class="has-text-color" style="color:#5b5268;margin-top:0;margin-bottom:0;font-size:0.82em">What-if scenario</p>
<!-- /wp:paragraph -->

<!-- wp:momentive/graphic-meter {"variant":"bars","values":"60, 55, 70, 45, 80"} /--></div>
<!-- /wp:group -->
<!-- /wp:momentive/graphic-overlay -->

<!-- wp:momentive/graphic-pill {"icon":"bx-git-compare","text":"Side-by-side scenarios","look":"chip","anchorY":"top","offsetX":-3,"depth":-35,"enter":"fade-right","delay":300} /-->

<!-- /wp:momentive/layered-graphic --></div>
<!-- /wp:column -->

<!-- wp:column {"verticalAlignment":"center","width":"50%"} -->
<div class="wp-block-column is-vertically-aligned-center" style="flex-basis:50%"><!-- wp:group {"style":{"spacing":{"blockGap":"var:preset|spacing|xx-small"}},"layout":{"type":"flex","flexWrap":"nowrap","verticalAlignment":"top"}} -->
<div class="wp-block-group"><!-- wp:momentive/icon-block {"iconId":"bx-trending-up","iconColor":"accent","className":"heading-block"} /-->

<!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">Forecasting you can test</h3>
<!-- /wp:heading --></div>
<!-- /wp:group -->

<!-- wp:paragraph {"fontSize":"medium"} -->
<p class="has-medium-font-size">Forecast without limits and build several what-if scenarios side by side. When state funding shifts or a major donor delays a gift, you can model the impact it’ll have on your books:</p>
<!-- /wp:paragraph -->

<!-- wp:list -->
<ul class="wp-block-list"><!-- wp:list-item -->
<li>Unlimited forecasts</li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li>Multiple what-if scenarios at once</li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li>Budget versus actual in real time</li>
<!-- /wp:list-item --></ul>
<!-- /wp:list --></div>
<!-- /wp:column --></div>
<!-- /wp:columns --></div>
<!-- /wp:group -->

<!-- wp:group {"style":{"spacing":{"padding":{"top":"var:preset|spacing|small","bottom":"var:preset|spacing|medium"}}},"layout":{"type":"constrained"}} -->
<div class="wp-block-group" style="padding-top:var(--wp--preset--spacing--small);padding-bottom:var(--wp--preset--spacing--medium)"><!-- wp:buttons {"layout":{"type":"flex","justifyContent":"center"}} -->
<div class="wp-block-buttons"><!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="/demo/">See budgeting in a demo</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:group -->

<!-- wp:group {"style":{"spacing":{"padding":{"top":"var:preset|spacing|medium","bottom":"var:preset|spacing|medium"}}},"layout":{"type":"constrained"}} -->
<div class="wp-block-group" style="padding-top:var(--wp--preset--spacing--medium);padding-bottom:var(--wp--preset--spacing--medium)"><!-- wp:heading {"className":"balance fitted","style":{"typography":{"textAlign":"center"}}} -->
<h2 class="wp-block-heading has-text-align-center balance fitted">Also included with MIP Accounting</h2>
<!-- /wp:heading -->

<!-- wp:columns {"className":"is-style-boxed"} -->
<div class="wp-block-columns is-style-boxed"><!-- wp:column -->
<div class="wp-block-column"><!-- wp:momentive/icon-block {"iconId":"bx-book","shape":"circle","backgroundColor":"extralight","iconColor":"accent"} /-->

<!-- wp:paragraph {"fontSize":"medium"} -->
<p class="has-medium-font-size">General ledger, grants administration, bank reconciliation, and more in the <a href="/product/core-modules/">MIP core accounting modules</a></p>
<!-- /wp:paragraph --></div>
<!-- /wp:column -->

<!-- wp:column -->
<div class="wp-block-column"><!-- wp:momentive/icon-block {"iconId":"bx-bar-chart-alt-2","shape":"circle","backgroundColor":"extralight","iconColor":"accent"} /-->

<!-- wp:paragraph {"fontSize":"medium"} -->
<p class="has-medium-font-size">Board-ready statements with <a href="/product/nonprofit-reporting-software/">nonprofit financial reporting</a></p>
<!-- /wp:paragraph --></div>
<!-- /wp:column --></div>
<!-- /wp:columns -->

<!-- wp:columns {"className":"is-style-boxed"} -->
<div class="wp-block-columns is-style-boxed"><!-- wp:column -->
<div class="wp-block-column"><!-- wp:momentive/icon-block {"iconId":"bx-search-alt","shape":"circle","backgroundColor":"extralight","iconColor":"accent"} /-->

<!-- wp:paragraph {"fontSize":"medium"} -->
<p class="has-medium-font-size">Presentation-quality reports in MIP with <a href="/product/drillpoint/">DrillDown capabilities</a></p>
<!-- /wp:paragraph --></div>
<!-- /wp:column -->

<!-- wp:column -->
<div class="wp-block-column"><!-- wp:momentive/icon-block {"iconId":"bx-group","shape":"circle","backgroundColor":"extralight","iconColor":"accent"} /-->

<!-- wp:paragraph {"fontSize":"medium"} -->
<p class="has-medium-font-size">Payroll costs allocated to funds with <a href="/product/nonprofit-payroll-human-resource-management/">payroll and HR</a></p>
<!-- /wp:paragraph --></div>
<!-- /wp:column --></div>
<!-- /wp:columns --></div>
<!-- /wp:group -->

<!-- wp:group {"className":"to-edge","gradient":"white-to-superlight","style":{"spacing":{"padding":{"top":"var:preset|spacing|medium","bottom":"var:preset|spacing|medium"}}},"layout":{"type":"constrained"}} -->
<div class="wp-block-group to-edge has-white-to-superlight-gradient-background has-background" style="padding-top:var(--wp--preset--spacing--medium);padding-bottom:var(--wp--preset--spacing--medium)"><!-- wp:heading {"className":"balance fitted","style":{"typography":{"textAlign":"center"}}} -->
<h2 class="wp-block-heading has-text-align-center balance fitted">What MIP clients say about budgeting</h2>
<!-- /wp:heading -->

<!-- wp:query {"queryId":41,"query":{"perPage":3,"pages":0,"offset":0,"postType":"testimonials","order":"desc","orderBy":"date","inherit":false,"sticky":""}} -->
<div class="wp-block-query"><!-- wp:post-template {"layout":{"type":"grid","columnCount":3}} -->
<!-- wp:momentive/testimonial {"showCaseStudyButton":false} /-->
<!-- /wp:post-template --></div>
<!-- /wp:query -->

<!-- wp:buttons {"layout":{"type":"flex","justifyContent":"center"},"style":{"spacing":{"margin":{"top":"var:preset|spacing|small"}}}} -->
<div class="wp-block-buttons" style="margin-top:var(--wp--preset--spacing--small)"><!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="https://momentivesoftware.com/case-studies/">Read MIP client success stories</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:group -->

<!-- wp:group {"style":{"spacing":{"padding":{"top":"var:preset|spacing|medium","bottom":"0"}}},"layout":{"type":"constrained"}} -->
<div class="wp-block-group" style="padding-top:var(--wp--preset--spacing--medium);padding-bottom:0"><!-- wp:heading {"className":"balance fitted","style":{"typography":{"textAlign":"center"}}} -->
<h2 class="wp-block-heading has-text-align-center balance fitted">Run MIP your way</h2>
<!-- /wp:heading -->

<!-- wp:columns {"className":"is-style-boxed"} -->
<div class="wp-block-columns is-style-boxed"><!-- wp:column -->
<div class="wp-block-column"><!-- wp:momentive/icon-block {"iconId":"bx-cloud","shape":"circle","backgroundColor":"extralight","iconColor":"accent"} /-->

<!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">MIP Cloud</h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>MIP Cloud keeps your budgets available 24/7 in a browser, with backups and updates handled for you.</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph {"className":"read-more has-arrow upward"} -->
<p class="read-more has-arrow upward"><a href="/product/mip-cloud/">Discover MIP Cloud</a></p>
<!-- /wp:paragraph --></div>
<!-- /wp:column -->

<!-- wp:column -->
<div class="wp-block-column"><!-- wp:momentive/icon-block {"iconId":"bx-data","shape":"circle","backgroundColor":"extralight","iconColor":"accent"} /-->

<!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">MIP On-Premise</h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Run MIP in your own environment.</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph {"className":"read-more has-arrow upward"} -->
<p class="read-more has-arrow upward"><a href="/product/on-premise/">Explore MIP On-Premise</a></p>
<!-- /wp:paragraph --></div>
<!-- /wp:column --></div>
<!-- /wp:columns --></div>
<!-- /wp:group -->

<!-- wp:group {"className":"featured-item is-style-bg-dark","style":{"spacing":{"padding":{"right":"0","left":"0"},"margin":{"top":"var:preset|spacing|large","bottom":"var:preset|spacing|large"}}},"gradient":"dark-navy","layout":{"type":"constrained"}} -->
<div class="wp-block-group featured-item is-style-bg-dark has-dark-navy-gradient-background has-background" style="margin-top:var(--wp--preset--spacing--large);margin-bottom:var(--wp--preset--spacing--large);padding-right:0;padding-left:0"><!-- wp:columns {"style":{"spacing":{"padding":{"top":"var:preset|spacing|small","bottom":"var:preset|spacing|small","left":"var:preset|spacing|small","right":"var:preset|spacing|small"}}},"className":"is-style-outline is-style-columns-reverse"} -->
<div class="wp-block-columns is-style-outline is-style-columns-reverse" style="padding-top:var(--wp--preset--spacing--small);padding-right:var(--wp--preset--spacing--small);padding-bottom:var(--wp--preset--spacing--small);padding-left:var(--wp--preset--spacing--small)"><!-- wp:column {"verticalAlignment":"center","style":{"spacing":{"padding":{"right":"var:preset|spacing|small","left":"var:preset|spacing|small"}}}} -->
<div class="wp-block-column is-vertically-aligned-center" style="padding-right:var(--wp--preset--spacing--small);padding-left:var(--wp--preset--spacing--small)"><!-- wp:paragraph {"className":"is-style-eyebrow"} -->
<p class="is-style-eyebrow">GUIDE</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":3,"fontSize":"xx-large"} -->
<h3 class="wp-block-heading has-xx-large-font-size">Starting next year’s budget?</h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>The Mission-Driven Budgeting Guide walks through planning to approval.</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph {"className":"read-more chevron"} -->
<p class="read-more chevron"><a href="https://momentivesoftware.com/whitepapers/mission-driven-budgeting-guide/">Get the budgeting guide</a></p>
<!-- /wp:paragraph --></div>
<!-- /wp:column -->

<!-- wp:column {"verticalAlignment":"center","className":"no-padding","style":{"spacing":{"padding":{"right":"var:preset|spacing|small","left":"var:preset|spacing|small"}}}} -->
<div class="wp-block-column is-vertically-aligned-center no-padding" style="padding-right:var(--wp--preset--spacing--small);padding-left:var(--wp--preset--spacing--small)"><!-- wp:image {"sizeSlug":"full","linkDestination":"none"} -->
<figure class="wp-block-image size-full"><img src="<?php echo $img_guide; ?>" alt="A budget worksheet and laptop on a desk"/></figure>
<!-- /wp:image --></div>
<!-- /wp:column --></div>
<!-- /wp:columns --></div>
<!-- /wp:group -->

<!-- wp:group {"className":"faq-wrapper alignfull","style":{"spacing":{"padding":{"top":"var:preset|spacing|medium","bottom":"var:preset|spacing|large"}}},"gradient":"white-to-superlight","layout":{"type":"constrained"}} -->
<div class="wp-block-group alignfull has-white-to-superlight-gradient-background has-background" style="padding-top:var(--wp--preset--spacing--medium);padding-bottom:var(--wp--preset--spacing--large)"><!-- wp:group {"metadata":{"categories":[],"name":"Basic FAQ accordion"},"className":"faq-wrapper","layout":{"type":"constrained"},"anchor":"faq"} -->
<div id="faq" class="wp-block-group faq-wrapper"><!-- wp:paragraph {"className":"is-style-eyebrow"} -->
<p class="is-style-eyebrow">Help &amp; Support</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"style":{"spacing":{"margin":{"bottom":"var:preset|spacing|x-small"}}}} -->
<h2 class="wp-block-heading" style="margin-bottom:var(--wp--preset--spacing--x-small)">Nonprofit budget management software FAQs</h2>
<!-- /wp:heading -->

<!-- wp:paragraph {"fontSize":"medium"} -->
<p class="has-medium-font-size">Answers to the budgeting questions nonprofit finance teams ask most.</p>
<!-- /wp:paragraph -->

<!-- wp:momentive/accordion {"items":[{"_key":"mipbq1","question":"What is nonprofit budget management software?","answer":"\u003cp\u003eNonprofit budget management software builds, tracks, and controls budgets by fund, grant, and program. Unlike a spreadsheet, it reads actuals from your general ledger, so budget versus actual stays current. In MIP Accounting, budgets and accounting share one chart of accounts.\u003c/p\u003e","iconSlug":"","category":""},{"_key":"mipbq2","question":"How do nonprofits budget for grants that cross fiscal years?","answer":"\u003cp\u003eBudget each grant on its own period instead of forcing it into your fiscal year. MIP supports cross-year budgets and tracks grants outside fiscal years, so a grant’s spending and remaining balance stay accurate from award to closeout. Our \u003ca href=\u0022https://momentivesoftware.com/blog/nonprofit-budget-monitoring-best-practices/\u0022\u003enonprofit budget monitoring best practices\u003c/a\u003e cover the review cadence.\u003c/p\u003e","iconSlug":"","category":""},{"_key":"mipbq3","question":"Can MIP stop spending that would go over budget?","answer":"\u003cp\u003eWith budget control turned on, automated validations flag any posting that would push a fund over budget, and you decide which rules apply. A budget view in transaction entry shows what’s left before you save.\u003c/p\u003e","iconSlug":"","category":""},{"_key":"mipbq4","question":"How many budget versions can I create in MIP?","answer":"\u003cp\u003eAs many as you need. MIP supports unlimited budget versions, including original, revised, operating, capital, multi-year, and hypothetical budgets, and you can compare them in one report.\u003c/p\u003e","iconSlug":"","category":""},{"_key":"mipbq5","question":"What’s the difference between a nonprofit budget and a forecast?","answer":"\u003cp\u003eA budget is the plan your board approves; a forecast is your current best estimate of how the year will end. Most nonprofits update forecasts during the year as funding changes. MIP keeps both in the same system, so you can compare the approved budget, the latest forecast, and actuals side by side.\u003c/p\u003e","iconSlug":"","category":""}],"faqSchema":true} /--></div>
<!-- /wp:group --></div>
<!-- /wp:group -->

<!-- wp:group {"className":"prefooter is-style-bg-rings","style":{"spacing":{"padding":{"top":"var:preset|spacing|x-large","bottom":"var:preset|spacing|x-large"},"margin":{"top":"0","bottom":"0"}}},"layout":{"type":"default"},"anchor":"demo"} -->
<div id="demo" class="wp-block-group prefooter is-style-bg-rings" style="margin-top:0;margin-bottom:0;padding-top:var(--wp--preset--spacing--x-large);padding-bottom:var(--wp--preset--spacing--x-large)"><!-- wp:heading {"className":"narrow","style":{"typography":{"textAlign":"center"},"spacing":{"margin":{"top":"0","bottom":"0"}}},"fontSize":"xl"} -->
<h2 class="wp-block-heading has-text-align-center narrow has-xl-font-size" style="margin-top:0;margin-bottom:0">See budgeting in MIP Accounting</h2>
<!-- /wp:heading -->

<!-- wp:paragraph {"style":{"typography":{"textAlign":"center"}},"fontSize":"medium"} -->
<p class="has-text-align-center has-medium-font-size">Bring the budget that gives you the most trouble, whether it’s a cross-year grant or a board that wants three versions. See how budgeting works in MIP.</p>
<!-- /wp:paragraph -->

<!-- wp:buttons {"layout":{"type":"flex","justifyContent":"center"}} -->
<div class="wp-block-buttons"><!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="/demo/">Request a Demo</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:group -->
