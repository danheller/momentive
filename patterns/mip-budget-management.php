<?php
/**
 * Title: MIP Budget Management
 * Slug: momentive/mip-budget-management
 * Description: Budget Management leaf page for MIP Accounting (replaces mip.com/product/budget-management/). Draft built from mip-budget-ai-package.docx, using the Phase 2 Feature/Child structure and the MIP screenshot set in assets/images/mip/.
 * Categories: momentive-page
 * Post Types: page
 * Inserter: true
 */

$img_hero      = esc_url( get_theme_file_uri( 'assets/images/mip/custom-dashboard.webp' ) );
$img_donut     = esc_url( get_theme_file_uri( 'assets/images/mip/expense-chart.webp' ) );
$img_worksheet = esc_url( get_theme_file_uri( 'assets/images/mip/budget-worksheet.webp' ) );
$img_entry     = esc_url( get_theme_file_uri( 'assets/images/mip/pending-invoices.webp' ) );
$img_statement = esc_url( get_theme_file_uri( 'assets/images/mip/financial-statement.webp' ) );
$img_dashboard = esc_url( get_theme_file_uri( 'assets/images/mip/accounting-dashboard.webp' ) );
$img_guide     = esc_url( get_theme_file_uri( 'assets/images/mip/paper-and-laptop.webp' ) );
?>
<!-- wp:group {"className":"breadcrumb-bar","layout":{"type":"constrained"}} -->
<div class="wp-block-group breadcrumb-bar"><!-- wp:momentive/breadcrumbs /--></div>
<!-- /wp:group -->

<!-- wp:group {"align":"full","className":"hero-background is-style-bg-dots is-style-ellipse-top","style":{"background":{"gradient":"linear-gradient(0deg,rgb(237,232,243) 0%,rgb(255,255,255) 100%)"}},"layout":{"type":"constrained"}} -->
<div class="wp-block-group alignfull hero-background is-style-bg-dots is-style-ellipse-top"><!-- wp:group {"align":"full","className":"hero","style":{"spacing":{"padding":{"top":"var:preset|spacing|large","bottom":"var:preset|spacing|large"}}},"layout":{"type":"constrained","wideSize":"","contentSize":""}} -->
<div class="wp-block-group alignfull hero" style="padding-top:var(--wp--preset--spacing--large);padding-bottom:var(--wp--preset--spacing--large)"><!-- wp:columns -->
<div class="wp-block-columns"><!-- wp:column {"verticalAlignment":"center","width":"55%"} -->
<div class="wp-block-column is-vertically-aligned-center" style="flex-basis:55%"><!-- wp:heading {"level":1,"className":"is-style-eyebrow","style":{"typography":{"textAlign":"left"}}} -->
<h1 class="wp-block-heading has-text-align-left is-style-eyebrow">Budget Management Software</h1>
<!-- /wp:heading -->

<!-- wp:heading {"className":"is-style-has-swoop","style":{"typography":{"textAlign":"left"}}} -->
<h2 class="wp-block-heading has-text-align-left is-style-has-swoop">Build <strong>unlimited budget versions</strong> and measure every transaction against it.</h2>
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
<div class="wp-block-column is-vertically-aligned-center" style="flex-basis:45%"><!-- wp:momentive/layered-graphic {"mediaUrl":"<?php echo $img_hero; ?>","mediaAlt":"The MIP Accounting dashboard comparing actual expenses to budget","mediaWidth":1068,"mediaHeight":647,"photoParallax":false,"style":{"border":{"radius":"0px"}}} -->

<!-- wp:momentive/graphic-overlay {"anchorX":"left","anchorY":"bottom","offsetX":-2,"offsetY":-6,"width":22,"depth":-30,"enter":"fade-right","variant":"photo"} -->
<!-- wp:image {"sizeSlug":"large","linkDestination":"none"} -->
<figure class="wp-block-image size-large"><img src="<?php echo $img_donut; ?>" alt="Expense by designation donut chart"/></figure>
<!-- /wp:image -->
<!-- /wp:momentive/graphic-overlay -->

<!-- wp:momentive/graphic-pill {"icon":"bx-line-chart","text":"Budget vs. actual","look":"chip","anchorX":"right","anchorY":"top","offsetX":2,"offsetY":-4,"depth":-40,"enter":"fade-left","delay":300} /-->

<!-- /wp:momentive/layered-graphic --></div>
<!-- /wp:column --></div>
<!-- /wp:columns --></div>
<!-- /wp:group --></div>
<!-- /wp:group -->

<!-- wp:group {"className":"alignfull","style":{"spacing":{"padding":{"top":"0","bottom":"var:preset|spacing|medium"}}},"layout":{"type":"constrained"}} -->
<div class="wp-block-group alignfull" style="padding-top:0;padding-bottom:var(--wp--preset--spacing--medium)"><!-- wp:group {"className":"narrow","style":{"spacing":{"padding":{"top":"var:preset|spacing|medium","bottom":"var:preset|spacing|small"}}},"layout":{"type":"constrained"}} -->
<div class="wp-block-group narrow" style="padding-top:var(--wp--preset--spacing--medium);padding-bottom:var(--wp--preset--spacing--small)"><!-- wp:heading {"className":"balance fitted","style":{"typography":{"textAlign":"center"}}} -->
<h2 class="wp-block-heading has-text-align-center balance fitted">Why finance teams budget in MIP</h2>
<!-- /wp:heading --></div>
<!-- /wp:group -->

<!-- wp:columns {"className":"is-style-boxed"} -->
<div class="wp-block-columns is-style-boxed"><!-- wp:column -->
<div class="wp-block-column"><!-- wp:momentive/icon-block {"iconId":"bx-layer"} /-->

<!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">Unlimited budgets for any question you have</h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Create original, revised, operating, capital, multi-year, and what-if budgets, then compare them side by side in reports.</p>
<!-- /wp:paragraph --></div>
<!-- /wp:column -->

<!-- wp:column -->
<div class="wp-block-column"><!-- wp:momentive/icon-block {"iconId":"bx-bell"} /-->

<!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">Catch overspending at the point of entry</h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>MIP warns you when a transaction you’re posting would push a fund over budget, and you set the rules that matter to your organization.</p>
<!-- /wp:paragraph --></div>
<!-- /wp:column -->

<!-- wp:column -->
<div class="wp-block-column"><!-- wp:momentive/icon-block {"iconId":"bx-calendar"} /-->

<!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">Budget grants on their own calendar</h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Track grants outside your fiscal year and build cross-year budgets, all without workarounds.</p>
<!-- /wp:paragraph --></div>
<!-- /wp:column -->

<!-- wp:column -->
<div class="wp-block-column"><!-- wp:momentive/icon-block {"iconId":"bx-git-compare"} /-->

<!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">Plan for any funding scenario</h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Run unlimited what-if scenarios to see how a cut, a new award, or a delayed reimbursement changes your position.</p>
<!-- /wp:paragraph --></div>
<!-- /wp:column --></div>
<!-- /wp:columns --></div>
<!-- /wp:group -->

<!-- wp:group {"className":"alignfull","style":{"background":{"gradient":"linear-gradient(0deg,rgb(255,255,255) 0%,rgb(246,244,249) 100%)"},"spacing":{"padding":{"top":"var:preset|spacing|medium","bottom":"var:preset|spacing|small"},"margin":{"top":"0","bottom":"0"}}},"layout":{"type":"constrained"}} -->
<div class="wp-block-group alignfull" style="margin-top:0;margin-bottom:0;padding-top:var(--wp--preset--spacing--medium);padding-bottom:var(--wp--preset--spacing--small)"><!-- wp:heading {"className":"balance narrow","style":{"typography":{"textAlign":"center"}}} -->
<h2 class="wp-block-heading has-text-align-center balance narrow">Budgeting tools built into your fund accounting</h2>
<!-- /wp:heading -->

<!-- wp:paragraph {"className":"balance fitted","style":{"typography":{"textAlign":"center"}},"fontSize":"medium"} -->
<p class="has-text-align-center balance fitted has-medium-font-size">Every budget in MIP reads from the same chart of accounts as your actuals making budget checks, grant tracking, and board reports possible without a second system. Here’s how the pieces fit.</p>
<!-- /wp:paragraph -->

<!-- wp:buttons {"layout":{"type":"flex","justifyContent":"center"}} -->
<div class="wp-block-buttons"><!-- wp:button {"className":"is-style-outline"} -->
<div class="wp-block-button is-style-outline"><a class="wp-block-button__link wp-element-button" href="#budget-versions">Budget Versions</a></div>
<!-- /wp:button -->

<!-- wp:button {"className":"is-style-outline"} -->
<div class="wp-block-button is-style-outline"><a class="wp-block-button__link wp-element-button" href="#budget-controls">Budget Controls</a></div>
<!-- /wp:button -->

<!-- wp:button {"className":"is-style-outline"} -->
<div class="wp-block-button is-style-outline"><a class="wp-block-button__link wp-element-button" href="#fund-tracking">Fund Tracking</a></div>
<!-- /wp:button -->

<!-- wp:button {"className":"is-style-outline"} -->
<div class="wp-block-button is-style-outline"><a class="wp-block-button__link wp-element-button" href="#forecasting">Forecasting</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:group -->

<!-- wp:group {"className":"to-edge","style":{"spacing":{"padding":{"top":"var:preset|spacing|medium","bottom":"var:preset|spacing|medium"}}},"layout":{"type":"constrained"},"anchor":"budget-versions"} -->
<div id="budget-versions" class="wp-block-group to-edge" style="padding-top:var(--wp--preset--spacing--medium);padding-bottom:var(--wp--preset--spacing--medium)"><!-- wp:columns -->
<div class="wp-block-columns"><!-- wp:column {"verticalAlignment":"center","width":"50%"} -->
<div class="wp-block-column is-vertically-aligned-center" style="flex-basis:50%"><!-- wp:heading {"level":3,"fontSize":"xx-large"} -->
<h3 class="wp-block-heading has-xx-large-font-size">Unlimited budget versions and worksheets</h3>
<!-- /wp:heading -->

<!-- wp:paragraph {"fontSize":"medium"} -->
<p class="has-medium-font-size">Produce as many budgets as you need, with custom codes for each. Build new budgets from prior budgets and historical periods, add comparative columns, and set adjustable time periods that run outside your fiscal year.</p>
<!-- /wp:paragraph -->

<!-- wp:list {"className":"is-style-circle-checks"} -->
<ul class="wp-block-list is-style-circle-checks"><!-- wp:list-item -->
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
<div class="wp-block-column is-vertically-aligned-center" style="flex-basis:50%"><!-- wp:momentive/layered-graphic {"mediaUrl":"<?php echo $img_worksheet; ?>","mediaAlt":"The Add Budget Worksheet screen in MIP Accounting","mediaWidth":1060,"mediaHeight":642,"photoParallax":false,"style":{"border":{"radius":"0px"}}} -->

<!-- wp:momentive/graphic-overlay {"anchorX":"right","anchorY":"bottom","offsetX":-4,"offsetY":-6,"width":30,"depth":-20,"enter":"fade-left","variant":"card","decorative":false} -->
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

<!-- wp:group {"className":"to-edge","backgroundColor":"neutral","style":{"spacing":{"padding":{"top":"var:preset|spacing|medium","bottom":"var:preset|spacing|medium"}}},"layout":{"type":"constrained"},"anchor":"budget-controls"} -->
<div id="budget-controls" class="wp-block-group to-edge has-neutral-background-color has-background" style="padding-top:var(--wp--preset--spacing--medium);padding-bottom:var(--wp--preset--spacing--medium)"><!-- wp:columns {"className":"is-style-columns-reverse"} -->
<div class="wp-block-columns is-style-columns-reverse"><!-- wp:column {"verticalAlignment":"center","width":"50%"} -->
<div class="wp-block-column is-vertically-aligned-center" style="flex-basis:50%"><!-- wp:momentive/layered-graphic {"mediaUrl":"<?php echo $img_entry; ?>","mediaAlt":"A transaction entry screen in MIP Accounting","mediaWidth":1068,"mediaHeight":864,"photoParallax":false,"style":{"border":{"radius":"0px"}}} -->

<!-- wp:momentive/graphic-overlay {"anchorX":"right","anchorY":"bottom","offsetX":-4,"offsetY":8,"width":38,"depth":-20,"enter":"fade-left"} -->
<!-- wp:group {"layout":{"type":"constrained"}} -->
<div class="wp-block-group"><!-- wp:paragraph {"style":{"color":{"text":"#5b5268"},"spacing":{"margin":{"top":"0","bottom":"0"}},"typography":{"fontSize":"0.82em"}}} -->
<p class="has-text-color" style="color:#5b5268;margin-top:0;margin-bottom:0;font-size:0.82em">Remaining budget</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph {"className":"is-style-graphic-stat","style":{"spacing":{"margin":{"top":"0","bottom":"0"}},"typography":{"textAlign":"left"}}} -->
<p class="has-text-align-left is-style-graphic-stat" style="margin-top:0;margin-bottom:0">$1,240</p>
<!-- /wp:paragraph -->

<!-- wp:momentive/graphic-meter {"variant":"bar","value":88} /--></div>
<!-- /wp:group -->
<!-- /wp:momentive/graphic-overlay -->

<!-- wp:momentive/graphic-pill {"icon":"bx-bell","text":"Over-budget warning","look":"chip","anchorX":"left","anchorY":"top","offsetX":-3,"offsetY":10,"depth":-35,"enter":"fade-right","delay":400} /-->

<!-- /wp:momentive/layered-graphic --></div>
<!-- /wp:column -->

<!-- wp:column {"verticalAlignment":"center","width":"50%"} -->
<div class="wp-block-column is-vertically-aligned-center" style="flex-basis:50%"><!-- wp:heading {"level":3,"fontSize":"xx-large"} -->
<h3 class="wp-block-heading has-xx-large-font-size">Budget controls that work while you post</h3>
<!-- /wp:heading -->

<!-- wp:paragraph {"fontSize":"medium"} -->
<p class="has-medium-font-size">Turn on budget control with a single click. Automated validations alert you when a posting would put a fund over budget. A budget view inside transaction entry shows how each transaction affects your budget as you enter it.</p>
<!-- /wp:paragraph -->

<!-- wp:list {"className":"is-style-circle-checks"} -->
<ul class="wp-block-list is-style-circle-checks"><!-- wp:list-item -->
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
<div class="wp-block-column is-vertically-aligned-center" style="flex-basis:50%"><!-- wp:heading {"level":3,"fontSize":"xx-large"} -->
<h3 class="wp-block-heading has-xx-large-font-size">Restricted funds and grants, tracked to the dollar</h3>
<!-- /wp:heading -->

<!-- wp:paragraph {"fontSize":"medium"} -->
<p class="has-medium-font-size">A dynamic chart of accounts tracks an unlimited number of funds, grants, services, projects, and locations. Pair it with budget checking, and it helps you keep restricted funds within budget.</p>
<!-- /wp:paragraph -->

<!-- wp:list {"className":"is-style-circle-checks"} -->
<ul class="wp-block-list is-style-circle-checks"><!-- wp:list-item -->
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
<div class="wp-block-column is-vertically-aligned-center" style="flex-basis:50%"><!-- wp:momentive/layered-graphic {"mediaUrl":"<?php echo $img_statement; ?>","mediaAlt":"A budget statement of revenues and expenditures in the MIP report builder","mediaWidth":1200,"mediaHeight":785,"photoParallax":false,"style":{"border":{"radius":"0px"}}} -->

<!-- wp:momentive/graphic-pill {"icon":"bx-folder","text":"Restricted funds","look":"chip","anchorX":"left","anchorY":"top","offsetX":-3,"offsetY":8,"depth":-35,"enter":"fade-right"} /-->

<!-- wp:momentive/graphic-pill {"icon":"bx-calendar","text":"Grant periods","look":"chip","anchorX":"right","anchorY":"bottom","offsetX":-3,"offsetY":10,"depth":-25,"enter":"fade-left","delay":300} /-->

<!-- /wp:momentive/layered-graphic --></div>
<!-- /wp:column --></div>
<!-- /wp:columns --></div>
<!-- /wp:group -->

<!-- wp:group {"className":"to-edge","backgroundColor":"neutral","style":{"spacing":{"padding":{"top":"var:preset|spacing|medium","bottom":"var:preset|spacing|medium"}}},"layout":{"type":"constrained"},"anchor":"forecasting"} -->
<div id="forecasting" class="wp-block-group to-edge has-neutral-background-color has-background" style="padding-top:var(--wp--preset--spacing--medium);padding-bottom:var(--wp--preset--spacing--medium)"><!-- wp:columns {"className":"is-style-columns-reverse"} -->
<div class="wp-block-columns is-style-columns-reverse"><!-- wp:column {"verticalAlignment":"center","width":"50%"} -->
<div class="wp-block-column is-vertically-aligned-center" style="flex-basis:50%"><!-- wp:momentive/layered-graphic {"mediaUrl":"<?php echo $img_dashboard; ?>","mediaAlt":"The MIP Accounting dashboard showing actual expense versus budget","mediaWidth":1060,"mediaHeight":642,"photoParallax":false,"style":{"border":{"radius":"0px"}}} -->

<!-- wp:momentive/graphic-overlay {"anchorX":"right","anchorY":"bottom","offsetX":-4,"offsetY":-6,"width":30,"depth":-20,"enter":"fade-left"} -->
<!-- wp:group {"layout":{"type":"constrained"}} -->
<div class="wp-block-group"><!-- wp:paragraph {"style":{"color":{"text":"#5b5268"},"spacing":{"margin":{"top":"0","bottom":"0"}},"typography":{"fontSize":"0.82em"}}} -->
<p class="has-text-color" style="color:#5b5268;margin-top:0;margin-bottom:0;font-size:0.82em">What-if scenario</p>
<!-- /wp:paragraph -->

<!-- wp:momentive/graphic-meter {"variant":"bars","values":"60, 55, 70, 45, 80"} /--></div>
<!-- /wp:group -->
<!-- /wp:momentive/graphic-overlay -->

<!-- wp:momentive/graphic-pill {"icon":"bx-git-compare","text":"Side-by-side scenarios","look":"chip","anchorX":"left","anchorY":"top","offsetX":-3,"offsetY":8,"depth":-35,"enter":"fade-right","delay":300} /-->

<!-- /wp:momentive/layered-graphic --></div>
<!-- /wp:column -->

<!-- wp:column {"verticalAlignment":"center","width":"50%"} -->
<div class="wp-block-column is-vertically-aligned-center" style="flex-basis:50%"><!-- wp:heading {"level":3,"fontSize":"xx-large"} -->
<h3 class="wp-block-heading has-xx-large-font-size">Forecasting you can test</h3>
<!-- /wp:heading -->

<!-- wp:paragraph {"fontSize":"medium"} -->
<p class="has-medium-font-size">Forecast without limits and build several what-if scenarios side by side. When state funding shifts or a major donor delays a gift, you can model the impact it’ll have on your books:</p>
<!-- /wp:paragraph -->

<!-- wp:list {"className":"is-style-circle-checks"} -->
<ul class="wp-block-list is-style-circle-checks"><!-- wp:list-item -->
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
<div class="wp-block-column"><!-- wp:momentive/icon-block {"iconId":"bx-book"} /-->

<!-- wp:paragraph {"fontSize":"medium"} -->
<p class="has-medium-font-size">General ledger, grants administration, bank reconciliation, and more in the <a href="/product/core-modules/">MIP core accounting modules</a></p>
<!-- /wp:paragraph --></div>
<!-- /wp:column -->

<!-- wp:column -->
<div class="wp-block-column"><!-- wp:momentive/icon-block {"iconId":"bx-bar-chart-alt-2"} /-->

<!-- wp:paragraph {"fontSize":"medium"} -->
<p class="has-medium-font-size">Board-ready statements with <a href="/product/nonprofit-reporting-software/">nonprofit financial reporting</a></p>
<!-- /wp:paragraph --></div>
<!-- /wp:column --></div>
<!-- /wp:columns -->

<!-- wp:columns {"className":"is-style-boxed"} -->
<div class="wp-block-columns is-style-boxed"><!-- wp:column -->
<div class="wp-block-column"><!-- wp:momentive/icon-block {"iconId":"bx-search-alt"} /-->

<!-- wp:paragraph {"fontSize":"medium"} -->
<p class="has-medium-font-size">Presentation-quality reports in MIP with <a href="/product/drillpoint/">DrillDown capabilities</a></p>
<!-- /wp:paragraph --></div>
<!-- /wp:column -->

<!-- wp:column -->
<div class="wp-block-column"><!-- wp:momentive/icon-block {"iconId":"bx-group"} /-->

<!-- wp:paragraph {"fontSize":"medium"} -->
<p class="has-medium-font-size">Payroll costs allocated to funds with <a href="/product/nonprofit-payroll-human-resource-management/">payroll and HR</a></p>
<!-- /wp:paragraph --></div>
<!-- /wp:column --></div>
<!-- /wp:columns --></div>
<!-- /wp:group -->

<!-- wp:group {"className":"alignfull","style":{"background":{"gradient":"linear-gradient(0deg,rgb(255,255,255) 0%,rgb(246,244,249) 100%)"},"spacing":{"padding":{"top":"var:preset|spacing|medium","bottom":"var:preset|spacing|medium"}}},"layout":{"type":"constrained"}} -->
<div class="wp-block-group alignfull" style="padding-top:var(--wp--preset--spacing--medium);padding-bottom:var(--wp--preset--spacing--medium)"><!-- wp:heading {"className":"balance fitted","style":{"typography":{"textAlign":"center"}}} -->
<h2 class="wp-block-heading has-text-align-center balance fitted">What MIP clients say about budgeting</h2>
<!-- /wp:heading -->

<!-- wp:columns -->
<div class="wp-block-columns"><!-- wp:column -->
<div class="wp-block-column"><!-- wp:quote {"className":"is-style-shadow-light"} -->
<blockquote class="wp-block-quote is-style-shadow-light"><!-- wp:paragraph -->
<p>“We have 10-15 grants and use [MIP] to track expenditures, employee time, and costs allocated to the appropriate grants. MIP handles budgets operating on different grant periods and is easy to use.”</p>
<!-- /wp:paragraph --><cite>Fiscal Director, Health and Human Services Nonprofit</cite></blockquote>
<!-- /wp:quote --></div>
<!-- /wp:column -->

<!-- wp:column -->
<div class="wp-block-column"><!-- wp:quote {"className":"is-style-shadow-light"} -->
<blockquote class="wp-block-quote is-style-shadow-light"><!-- wp:paragraph -->
<p>“MIP’s ability to track expenses, budgets and taxes has allowed growth to skyrocket over the last four years.”</p>
<!-- /wp:paragraph --><cite>Jacob O., CFO, Ponca Tribe of Nebraska</cite></blockquote>
<!-- /wp:quote --></div>
<!-- /wp:column -->

<!-- wp:column -->
<div class="wp-block-column"><!-- wp:quote {"className":"is-style-shadow-light"} -->
<blockquote class="wp-block-quote is-style-shadow-light"><!-- wp:paragraph -->
<p>“Our greatest challenge with our organization is the multiple programs we offer and the different funding sources we have to report to. We have foundations, we have grants, and we have individual donors.”</p>
<!-- /wp:paragraph --><cite>Karen K., Executive Director, Homer Senior Citizen’s Incorporated</cite></blockquote>
<!-- /wp:quote --></div>
<!-- /wp:column --></div>
<!-- /wp:columns -->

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
<div class="wp-block-column"><!-- wp:momentive/icon-block {"iconId":"bx-cloud"} /-->

<!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">MIP Cloud</h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>MIP Cloud keeps your budgets available 24/7 in a browser, with backups and updates handled for you.</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p><a href="/product/mip-cloud/">Discover MIP Cloud</a></p>
<!-- /wp:paragraph --></div>
<!-- /wp:column -->

<!-- wp:column -->
<div class="wp-block-column"><!-- wp:momentive/icon-block {"iconId":"bx-data"} /-->

<!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">MIP On-Premise</h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Run MIP in your own environment.</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p><a href="/product/on-premise/">Explore MIP On-Premise</a></p>
<!-- /wp:paragraph --></div>
<!-- /wp:column --></div>
<!-- /wp:columns --></div>
<!-- /wp:group -->

<!-- wp:group {"className":"is-style-rounder","style":{"spacing":{"padding":{"right":"0","left":"0"},"margin":{"top":"var:preset|spacing|medium","bottom":"var:preset|spacing|medium"}},"background":{"gradient":"linear-gradient(270deg,rgb(237,232,243) 0%,rgb(246,244,249) 100%)"}},"layout":{"type":"constrained"}} -->
<div class="wp-block-group is-style-rounder" style="margin-top:var(--wp--preset--spacing--medium);margin-bottom:var(--wp--preset--spacing--medium);padding-right:0;padding-left:0"><!-- wp:columns {"style":{"spacing":{"padding":{"top":"var:preset|spacing|x-small","bottom":"var:preset|spacing|x-small","left":"0","right":"0"},"margin":{"top":"0","bottom":"0"}}}} -->
<div class="wp-block-columns" style="margin-top:0;margin-bottom:0;padding-top:var(--wp--preset--spacing--x-small);padding-right:0;padding-bottom:var(--wp--preset--spacing--x-small);padding-left:0"><!-- wp:column {"verticalAlignment":"center","width":"60%"} -->
<div class="wp-block-column is-vertically-aligned-center" style="flex-basis:60%"><!-- wp:heading {"level":3,"fontSize":"xx-large","style":{"spacing":{"margin":{"top":"0","bottom":"0"}}}} -->
<h3 class="wp-block-heading has-xx-large-font-size" style="margin-top:0;margin-bottom:0">Starting next year’s budget?</h3>
<!-- /wp:heading -->

<!-- wp:paragraph {"fontSize":"medium","style":{"spacing":{"margin":{"top":"0","bottom":"0"}}}} -->
<p class="has-medium-font-size" style="margin-top:0;margin-bottom:0">The Mission-Driven Budgeting Guide walks through planning to approval.</p>
<!-- /wp:paragraph -->

<!-- wp:buttons {"style":{"spacing":{"margin":{"top":"var:preset|spacing|xx-small"}}}} -->
<div class="wp-block-buttons" style="margin-top:var(--wp--preset--spacing--xx-small)"><!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="https://momentivesoftware.com/whitepapers/mission-driven-budgeting-guide/">Get the budgeting guide</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:column -->

<!-- wp:column {"verticalAlignment":"center","width":"40%","className":"no-padding"} -->
<div class="wp-block-column is-vertically-aligned-center no-padding" style="flex-basis:40%"><!-- wp:image {"sizeSlug":"large","linkDestination":"none","className":"is-style-rounder"} -->
<figure class="wp-block-image size-large is-style-rounder"><img src="<?php echo $img_guide; ?>" alt="A budget worksheet and laptop on a desk"/></figure>
<!-- /wp:image --></div>
<!-- /wp:column --></div>
<!-- /wp:columns --></div>
<!-- /wp:group -->

<!-- wp:group {"className":"prefooter is-style-bg-rings","style":{"spacing":{"padding":{"top":"var:preset|spacing|x-large","bottom":"var:preset|spacing|x-large"},"margin":{"top":"0","bottom":"0"}}},"layout":{"type":"default"}} -->
<div class="wp-block-group prefooter is-style-bg-rings" style="margin-top:0;margin-bottom:0;padding-top:var(--wp--preset--spacing--x-large);padding-bottom:var(--wp--preset--spacing--x-large)"><!-- wp:heading {"className":"narrow","style":{"typography":{"textAlign":"center"},"spacing":{"margin":{"top":"0","bottom":"0"}}},"fontSize":"xl"} -->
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

<!-- wp:group {"className":"alignfull","style":{"background":{"gradient":"var:preset|gradient|white-to-superlight"},"spacing":{"margin":{"top":"0","bottom":"0"},"padding":{"top":"var:preset|spacing|medium","bottom":"var:preset|spacing|medium"}}},"layout":{"type":"constrained"}} -->
<div class="wp-block-group alignfull" style="margin-top:0;margin-bottom:0;padding-top:var(--wp--preset--spacing--medium);padding-bottom:var(--wp--preset--spacing--medium)"><!-- wp:group {"metadata":{"categories":[],"name":"Basic FAQ accordion"},"className":"faq-wrapper","layout":{"type":"constrained"},"anchor":"faq"} -->
<div id="faq" class="wp-block-group faq-wrapper"><!-- wp:heading {"className":"balance fitted","style":{"typography":{"textAlign":"left"}}} -->
<h2 class="wp-block-heading has-text-align-left balance fitted">Nonprofit budget management software FAQs</h2>
<!-- /wp:heading -->

<!-- wp:paragraph {"style":{"typography":{"textAlign":"left"}}} -->
<p class="has-text-align-left">Answers to the budgeting questions nonprofit finance teams ask most.</p>
<!-- /wp:paragraph -->

<!-- wp:momentive/accordion {"items":[{"_key":"mipbq1","question":"What is nonprofit budget management software?","answer":"\u003cp\u003eNonprofit budget management software builds, tracks, and controls budgets by fund, grant, and program. Unlike a spreadsheet, it reads actuals from your general ledger, so budget versus actual stays current. In MIP Accounting, budgets and accounting share one chart of accounts.\u003c/p\u003e","iconSlug":"","category":""},{"_key":"mipbq2","question":"How do nonprofits budget for grants that cross fiscal years?","answer":"\u003cp\u003eBudget each grant on its own period instead of forcing it into your fiscal year. MIP supports cross-year budgets and tracks grants outside fiscal years, so a grant’s spending and remaining balance stay accurate from award to closeout. Our \u003ca href=\"https://momentivesoftware.com/blog/nonprofit-budget-monitoring-best-practices/\"\u003enonprofit budget monitoring best practices\u003c/a\u003e cover the review cadence.\u003c/p\u003e","iconSlug":"","category":""},{"_key":"mipbq3","question":"Can MIP stop spending that would go over budget?","answer":"\u003cp\u003eWith budget control turned on, automated validations flag any posting that would push a fund over budget, and you decide which rules apply. A budget view in transaction entry shows what’s left before you save.\u003c/p\u003e","iconSlug":"","category":""},{"_key":"mipbq4","question":"How many budget versions can I create in MIP?","answer":"\u003cp\u003eAs many as you need. MIP supports unlimited budget versions, including original, revised, operating, capital, multi-year, and hypothetical budgets, and you can compare them in one report.\u003c/p\u003e","iconSlug":"","category":""},{"_key":"mipbq5","question":"What’s the difference between a nonprofit budget and a forecast?","answer":"\u003cp\u003eA budget is the plan your board approves; a forecast is your current best estimate of how the year will end. Most nonprofits update forecasts during the year as funding changes. MIP keeps both in the same system, so you can compare the approved budget, the latest forecast, and actuals side by side.\u003c/p\u003e","iconSlug":"","category":""}],"faqSchema":true} /--></div>
<!-- /wp:group --></div>
<!-- /wp:group -->
