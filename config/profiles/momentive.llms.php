<?php
/**
 * Curated llms.txt layer for the Momentive Software profile.
 *
 * Loaded by config/profiles/momentive.php (`llms` key) and read by
 * inc/llms-txt.php. This file holds only the EDITORIAL decisions: which
 * sections exist, their order, the link titles and the descriptions written for
 * AI readers. The site stays the source of truth for everything else:
 *
 *   - each entry resolves against live content by `path` (or `archive` for a
 *     post type archive), so unpublished/deleted pages drop out, permalink
 *     changes and redirect-to-solution product aliases are followed, and
 *     who-we-serve stubs are skipped;
 *   - `title`/`note` are optional. Leave them out to use the post title / the
 *     post excerpt (truncated to 160 characters);
 *   - published solutions, active products and who-we-serve pages that are NOT
 *     listed below are appended automatically under `leftovers`, so new content
 *     appears without editing this file.
 *
 * Sections render in the order written, except `Optional`, which is always
 * moved last (llmstxt.org: clients may skip it when context is tight).
 *
 * @package momentive
 */

return [

	// Blockquote under the H1 (the one-sentence summary), then a short
	// paragraph of context. Reviewed and verified by the web team.
	'summary' => 'Momentive Software provides membership, event, learning, certification, career center, fundraising, volunteer, and accounting software for associations and nonprofits, with MomentiveIQ adding AI analytics and automation across its products.',
	'intro'   => 'Momentive Software serves membership associations, nonprofits, foundations, and healthcare and medical organizations. Its association management products cover organizations of every size, from WildApricot and MemberClicks for small teams to NetForum AMS for mid-size associations and Nimble AMS, Cobalt AMS, Aptify, and ThreeSixty for larger, more complex ones. Other products include GiveSmart for fundraising, A2Z Events for trade shows and conferences, Path LMS for continuing education, MIP Accounting for fund accounting, VolunteerMatters, and Momentive Careers. The company draws on more than 40 years of experience in the sector and is trusted by over 37,000 nonprofits and associations.',

	// Where automatically discovered, unlisted content goes: post type => section.
	'leftovers' => [
		'solutions'    => 'Optional',
		'product'      => 'Optional',
		'who-we-serve' => 'Who We Serve',
	],

	// Never auto-append posts whose title matches (legacy test variants/drafts).
	'leftover_exclude_title' => '/\((?:Split Test|OLD|DUPLICATE)/i',

	'sections' => [

		'Platform Overview' => [
			[ 'path' => 'solutions/momentiveiq', 'title' => 'MomentiveIQ: AI Platform for Nonprofits & Associations', 'note' => 'Explains MomentiveIQ, the AI layer across Momentive products, including Agentic Workers that handle renewals, outreach, and compliance tracking with logged, reviewable actions, and analytics that flag early-warning signals in membership and fundraising data.' ],
			[ 'archive' => 'product', 'title' => 'Product Suite', 'note' => 'Directory of every Momentive product, organized by category, from association management and fundraising to accounting and data analytics.' ],
		],

		'Association Management' => [
			[ 'path' => 'solutions/association-management-software', 'title' => 'Association Management Software', 'note' => 'Overview of Momentive\'s association management software (AMS) options, matched to association size and complexity, covering member data, dues and renewals, financials, and engagement.' ],
			[ 'path' => 'products/yourmembership-ams', 'title' => 'YourMembership AMS', 'note' => 'All-in-one membership software for associations, combining member management, a branded online community, and tools for non-dues revenue.' ],
			[ 'path' => 'products/memberclicks', 'title' => 'MemberClicks: Membership Software for Associations', 'note' => 'Membership software for small-staff associations and chambers of commerce, with automated dues, renewals, member records, email, and reporting.' ],
			[ 'path' => 'products/wild-apricot', 'title' => 'WildApricot: Membership Management Software', 'note' => 'Membership software for clubs, associations, and community groups that handles applications, renewals, events, payments, and a members-only website, with a free trial.' ],
			[ 'path' => 'products/netforum-ams', 'title' => 'NetForum AMS', 'note' => 'Association management software for mid-size associations, covering contact records, dues history, engagement tracking, and committee management without enterprise-level implementation overhead.' ],
			[ 'path' => 'products/nimble-ams', 'title' => 'Nimble AMS: Salesforce-Built Association Software', 'note' => 'Association management software built on Salesforce that connects dues, events, certifications, and member communications in one system.' ],
			[ 'path' => 'products/cobalt-ams', 'title' => 'Cobalt AMS for Associations & Certification Management', 'note' => 'Association management software built on Microsoft Dynamics 365 that manages membership and certification in one system.' ],
			[ 'path' => 'products/aptify', 'title' => 'Aptify: Enterprise Association Management Software', 'note' => 'Configurable association management software for large associations with complex membership structures, chapters, multi-entity financials, and global operations.' ],
			[ 'path' => 'products/threesixty', 'title' => 'ThreeSixty: Association Management Software', 'note' => 'Configurable platform for associations that manage membership, events, and complex financial operations in one system, with member self-service.' ],
			[ 'path' => 'solutions/community', 'title' => 'Online Community Software', 'note' => 'Describes Momentive Community, an online member community with discussion groups, AI-assisted moderation, and two-way sync with Momentive AMS products.' ],
			[ 'path' => 'solutions/career-centers-software', 'title' => 'Career Center Software', 'note' => 'Explains how association career centers give members industry job listings and virtual career fairs while generating non-dues revenue from employer postings.' ],
			[ 'path' => 'products/momentive-careers', 'title' => 'Momentive Careers (Formerly YM Careers)', 'note' => 'Niche job board product for associations, with employer recruiting tools and virtual career fairs.' ],
			[ 'path' => 'solutions/certification-management', 'title' => 'Certification Management Software', 'note' => 'Credentialing software built on Microsoft Dynamics 365 that covers applications and eligibility, exam scheduling, CE tracking, renewals, and a candidate portal.' ],
		],

		'Learning and Events' => [
			[ 'path' => 'solutions/learning-management-software', 'title' => 'Learning Management Software', 'note' => 'Overview of Momentive\'s learning management system for associations and nonprofits, covering course creation, live and virtual events, CE credits, certificates, and learning analytics.' ],
			[ 'path' => 'products/path-lms', 'title' => 'Path LMS: Learning Management Software', 'note' => 'Learning management system for continuing education and certification programs, including assessments with question banks, proctoring, and weighted scoring.' ],
			[ 'path' => 'solutions/event-management-software', 'title' => 'Event Management Software for Associations & Nonprofits', 'note' => 'Covers Momentive\'s event tools for large-scale events, including floor plans, exhibitor and sponsor management, registration, sessions, attendee engagement, and post-event analytics.' ],
			[ 'path' => 'solutions/event-management-software/associations', 'title' => 'Association Event Software', 'note' => 'Explains event software for association conferences, workshops, and chapter events, with member pricing, AMS data sync, and CE compliance.' ],
			[ 'path' => 'products/a2z-events', 'title' => 'A2Z Events: Event Management Software for Trade Shows & Expos', 'note' => 'Event platform for trade show organizers, expos, and large conferences, with an interactive exhibit hall floor plan, registration, check-in, and attendee management.' ],
		],

		'Fundraising and Nonprofit Operations' => [
			[ 'path' => 'solutions/fundraising-software', 'title' => 'Fundraising Software for Nonprofits', 'note' => 'Overview of nonprofit fundraising tools covering charity auctions, online giving, peer-to-peer campaigns, and donor management in one platform.' ],
			[ 'path' => 'products/givesmart', 'title' => 'GiveSmart: Fundraising Platform', 'note' => 'Fundraising product that combines mobile bidding and auctions, online giving, campaigns, and donor management.' ],
			[ 'path' => 'solutions/donor-management-software', 'title' => 'Donor Management Software', 'note' => 'Describes donor management tools that keep every gift, event, and communication in one donor profile and help identify donors at risk of lapsing.' ],
			[ 'path' => 'solutions/accounting-software', 'title' => 'Nonprofit Accounting Software', 'note' => 'Explains fund accounting software for nonprofits, associations, and government organizations, covering grant management, financial reporting, budgeting, and audit readiness.' ],
			[ 'path' => 'products/mip-accounting', 'title' => 'MIP Accounting: Fund Accounting Software', 'note' => 'Fund accounting product for nonprofits and municipalities, with a chart of accounts and compliance workflows built around fund structures.' ],
			[ 'path' => 'solutions/volunteer-management-software', 'title' => 'Volunteer Management Software', 'note' => 'Covers volunteer recruitment, onboarding, background checks, shift scheduling, hour tracking, and a volunteer self-service portal and mobile app.' ],
			[ 'path' => 'products/volunteermatters', 'title' => 'VolunteerMatters: Volunteer Management Software', 'note' => 'Volunteer management product for recruiting, scheduling, and retaining volunteers, with automated shift management and waitlists.' ],
		],

		'Who We Serve' => [
			[ 'path' => 'who-we-serve/associations', 'title' => 'Association Software & Tools', 'note' => 'How Momentive supports associations with membership management, non-dues revenue programs, event management, and reporting for association leaders.' ],
			[ 'path' => 'who-we-serve/nonprofits', 'title' => 'Nonprofit Software', 'note' => 'How Momentive supports nonprofits with fundraising, volunteer, event, and program management tools that share data.' ],
			[ 'path' => 'who-we-serve/healthcare-medical', 'title' => 'Healthcare & Medical', 'note' => 'How Momentive\'s learning and credentialing tools help healthcare and medical organizations track continuing education and accreditation requirements.' ],
			[ 'path' => 'who-we-serve/foundations', 'title' => 'Foundation Software & Tools', 'note' => 'How Momentive supports foundations with grant tracking, donor engagement, restricted and unrestricted fund management, and audit-ready reporting.' ],
		],

		'Guides and Research' => [
			[ 'path' => 'blog/ams-vs-crm', 'title' => 'What Is an AMS System (vs CRM vs ERP Systems)?', 'note' => 'Defines association management systems and compares them with CRM and ERP systems, with questions associations can ask when choosing software.' ],
			[ 'path' => 'blog/best-association-management-software', 'title' => 'Best Association Management Software in 2026', 'note' => 'A buyer\'s guide to association management software with reviews and pricing information to help associations compare AMS options.' ],
			[ 'path' => 'blog/member-retention', 'title' => 'Member Retention Strategies for Associations', 'note' => 'Practical retention strategies for associations, including early engagement, auto-renewal, lifecycle outreach, win-back campaigns, and retention rate benchmarks.' ],
			[ 'path' => 'blog/non-dues-revenue', 'title' => 'How to Increase Non-Dues Revenue for Associations', 'note' => 'Guide to building long-term non-dues revenue strategies for associations beyond membership renewals.' ],
			[ 'path' => 'blog/membership-model', 'title' => 'Membership Models: Types & How to Choose Yours', 'note' => 'Compares subscription, freemium, tiered, and all-access membership models, with pros and cons of each.' ],
			[ 'path' => 'research-study/association-trends', 'title' => '2026 Association Trends Report: The Innovation Mandate', 'note' => 'Momentive\'s 11th annual association research, comparing what members value with what association professionals prioritize, especially career support and technology.' ],
			[ 'path' => 'research-study/membership-report', 'title' => '2026 Membership Report: The Member Advantage', 'note' => 'Research comparing association members with people who have never joined an association, covering career growth, financial stability, and member loyalty.' ],
			[ 'path' => 'research-study/nonprofit-trends', 'title' => '2026 Nonprofit Trends Report', 'note' => 'Research conducted by Wakefield Research and commissioned by Momentive on donor trust, nonprofit technology, operations, and financial resilience.' ],
			[ 'path' => 'blog/fund-accounting', 'title' => 'Fund Accounting for Nonprofits: Complete Basics Guide', 'note' => 'Explains how nonprofits use fund accounting to separate restricted and unrestricted funds and track spending by purpose.' ],
			[ 'path' => 'blog/nonprofit-donor-management', 'title' => 'What Is Donor Management?', 'note' => 'Defines donor management, explains how it works, and covers how organizations retain donors and grow giving over time.' ],
		],

		'About Momentive' => [
			[ 'path' => 'about-us', 'title' => 'About Us', 'note' => 'Momentive\'s mission, values, and more than 40 years of work with associations and nonprofits.' ],
			[ 'path' => 'our-team', 'title' => 'Our Team', 'note' => 'Profiles of Momentive Software\'s leadership team, including CEO Ravi Venkatesan.' ],
			[ 'archive' => 'case-study', 'title' => 'Case Studies', 'note' => 'Client stories filterable by product area, including association management, fundraising, events, learning, accounting, and career centers.' ],
			[ 'path' => 'reviews', 'title' => 'Reviews, Testimonials & Awards', 'note' => 'Client reviews, testimonials, and industry awards, filterable by product area.' ],
			[ 'archive' => 'press-article', 'title' => 'Newsroom', 'note' => 'Momentive press releases and media coverage, including acquisitions and product announcements.' ],
		],

		'Optional' => [
			[ 'path' => 'solutions/crm-software', 'title' => 'CRM Software', 'note' => 'Overview of Momentive\'s association CRM and nonprofit CRM capabilities, which sit within its AMS products.' ],
			[ 'path' => 'blog/nonprofit-crm', 'title' => 'Best Nonprofit CRM Software', 'note' => 'Guide to nonprofit CRM features, costs, and how to choose a platform.' ],
			[ 'path' => 'blog/what-is-volunteer-management', 'title' => 'What Is Volunteer Management?', 'note' => 'Explains volunteer management from recruitment and scheduling to engagement and retention.' ],
			[ 'path' => 'blog/ai-policy', 'title' => 'AI Policy for Nonprofits and Associations', 'note' => 'Section-by-section guidance for writing an AI policy, covering approved tools, data privacy, and human oversight.' ],
			[ 'path' => 'ai-resource-hub', 'title' => 'AI Resource Hub', 'note' => 'Collection of Momentive blogs, research, and on-demand webinars on using AI at nonprofits and associations.' ],
			[ 'archive' => 'post', 'title' => 'Blog', 'note' => 'Momentive\'s articles on association management, fundraising, events, learning, accounting, and volunteer management.' ],
			[ 'archive' => 'webinar', 'title' => 'Webinars', 'note' => 'Upcoming and on-demand webinars.' ],
		],

	],
];
