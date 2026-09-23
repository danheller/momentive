#!/usr/bin/env python3
"""
build-seo-migration-data.py

Reads current legacy WXR exports for every CPT, matches each legacy post
to its rebuilt counterpart (exact slug first, title-similarity fallback),
and writes a JSON data file that migrate-seo-rankmath-to-yoast.php reads.

Output: migrations/exports/seo-migration-data.json

Usage:
    python3 migrations/build-seo-migration-data.py
    python3 migrations/build-seo-migration-data.py --verbose
"""

import xml.etree.ElementTree as ET
import json, re, sys, html
from difflib import SequenceMatcher
from pathlib import Path

VERBOSE = '--verbose' in sys.argv

NS  = {'wp': 'http://wordpress.org/export/1.2/'}
def t(el): return (el.text or '').strip() if el is not None else ''
def sim(a, b): return SequenceMatcher(None, a.lower(), b.lower()).ratio()

SCRIPT_DIR  = Path(__file__).parent
EXPORTS_DIR = SCRIPT_DIR / 'exports'
OUT_FILE    = EXPORTS_DIR / 'seo-migration-data.json'

RM_KEYS = ['rank_math_title', 'rank_math_description', 'rank_math_focus_keyword']

# Convert Rank Math single-%var% to Yoast double-%%var%% where needed.
# Only known variables; pass through anything else as-is.
RM_VAR_RE = re.compile(r'%([a-z_]+)%')
YOAST_VARS = {
    'title', 'sep', 'sitename', 'page', 'currentyear', 'date',
    'modified', 'excerpt', 'tag', 'category', 'author', 'primary_category',
    'searchphrase', 'term_title', 'term_description', 'post_type',
}
def rm_to_yoast(v: str) -> str:
    """Convert Rank Math %-delimited variables to Yoast %%-delimited ones."""
    def replace(m):
        name = m.group(1)
        if name in YOAST_VARS:
            return f'%%{name}%%'
        return m.group(0)  # unknown var — leave alone
    return RM_VAR_RE.sub(replace, v)

def decode(v: str) -> str:
    """HTML-decode WXR meta values (they may contain &amp; etc.)."""
    return html.unescape(v)

# ── CPT configuration ─────────────────────────────────────────────────────────
#
# rebuilt_pt   : post type slug on the rebuilt site (used as the JSON top-level key)
# wxr          : path to the current legacy WXR export
# legacy_pt    : post_type value inside that WXR
# rebuilt_wxr  : path to the rebuilt site WXR (for slug → title matching)
# rebuilt_wxr_pt: post type in the rebuilt WXR
# slug_map     : explicit legacy_slug → rebuilt_slug overrides (known renames)
# sim_threshold: minimum similarity to accept a title-based match

CPTS = [
    dict(
        rebuilt_pt    = 'post',
        wxr           = EXPORTS_DIR / 'momentivesoftware.posts.current.2026-09-19.xml',
        legacy_pt     = 'post',
        rebuilt_wxr   = EXPORTS_DIR / 'momentive.posts.rebuild.2026-09-13.xml',
        rebuilt_wxr_pt= 'post',
        slug_map      = {},
        sim_threshold = 0.80,
    ),
    dict(
        rebuilt_pt    = 'page',
        wxr           = EXPORTS_DIR / 'momentivesoftware.pages.current.2026-09-19.xml',
        legacy_pt     = 'page',
        rebuilt_wxr   = EXPORTS_DIR / 'momentive.pages.rebuild.2026-09-19.xml',
        rebuilt_wxr_pt= 'page',
        # Known slug renames (legacy → rebuilt)
        slug_map      = {
            'driving-lp'      : 'driving-non-dues-revenue-success',
            'reviews-2'       : 'reviews',
            'support-mip-csm' : 'mip-csm',
            'givesmart'       : 'terms-of-service',
        },
        sim_threshold = 0.80,
    ),
    dict(
        rebuilt_pt    = 'press-article',
        wxr           = EXPORTS_DIR / 'momentivesoftware.press-articles.current.2026-09-21.xml',
        legacy_pt     = 'press-article',
        rebuilt_wxr   = EXPORTS_DIR / 'momentive.press-article.rebuild.2026-09-21.xml',
        rebuilt_wxr_pt= 'press-article',
        slug_map      = {},
        sim_threshold = 0.80,
    ),
    dict(
        rebuilt_pt    = 'case-study',
        wxr           = EXPORTS_DIR / 'momentivesoftware.case-studies.current.2026-09-21.xml',
        legacy_pt     = 'case_studies',
        rebuilt_wxr   = EXPORTS_DIR / 'momentive.case-studies.rebuild.2026-09-21.xml',
        rebuilt_wxr_pt= 'case-study',
        slug_map      = {},
        sim_threshold = 0.80,
    ),
    dict(
        rebuilt_pt    = 'webinar',
        wxr           = EXPORTS_DIR / 'momentivesoftware.webinars.current.2026-09-19.xml',
        legacy_pt     = 'webinars',
        rebuilt_wxr   = EXPORTS_DIR / 'momentive.webinars.rebuild.2026-09-19.xml',
        rebuilt_wxr_pt= 'webinar',
        slug_map      = {},
        sim_threshold = 0.80,
    ),
    dict(
        rebuilt_pt    = 'whitepaper',
        wxr           = EXPORTS_DIR / 'momentivesoftware.whitepapers.current.2026-09-21.xml',
        legacy_pt     = 'whitepapers',
        rebuilt_wxr   = EXPORTS_DIR / 'momentive.whitepapers.rebuild.2026-09-21.xml',
        rebuilt_wxr_pt= 'whitepaper',
        slug_map      = {},
        sim_threshold = 0.80,
    ),
    dict(
        rebuilt_pt    = 'solutions',
        wxr           = EXPORTS_DIR / 'momentivesoftware.solutions.current.2026-09-22.xml',
        legacy_pt     = 'solutions',
        rebuilt_wxr   = EXPORTS_DIR / 'momentive.solutions.rebuild.2026-09-22.xml',
        rebuilt_wxr_pt= 'solutions',
        # Known slug renames (from our audit — legacy slug → rebuilt slug)
        slug_map      = {
            'ai-agent'                                         : 'agentic-workers',
            'ai-powered-content'                               : 'ai-powered',
            'audit-ready-security-and-compliance'              : 'audit-management',
            'budgeting-and-forecasting-software'               : 'budget',
            'compliance-verification-and-reporting'            : 'certification-compliance-management',
            'data-and-segmentation-tools'                      : 'segmentation',
            'donor-engagement-and-stewardship'                 : 'engagement',
            'donor-management-and-retention'                   : 'retention',
            'e-commerce'                                       : 'ecommerce',
            'financial-management-operations'                  : 'financial-management',
            'fundraising-auctions-mobile-bidding'              : 'auction',
            'fundraising-campaign-and-event-management'        : 'event-management',
            'fundraising-custom-forms'                         : 'form-building',
            'fundraising-online-giving-and-payments'           : 'online',
            'fundraising-peer-to-peer-fundraising-and-crowdfunding': 'peer-to-peer',
            'fundraising-raffles-voting-and-item-sales'        : 'raffle',
            'fundraising-ticketing-and-guest-management'       : 'ticketing',
            'gift-tracking-and-acknowledgment'                 : 'tracking',
            'givesmart-donor-crm-integrations-and-consolidation': 'integration',
            'learning-development'                             : 'consulting',
            'live-events'                                      : 'events',
            'payroll-and-people-management'                    : 'hr-management',
            'reporting-and-analytics-2'                        : 'reporting',
            'solutions-association-management-software-accounting-financial': 'accounting-financial',
            'solutions-association-management-software-ai-automation'      : 'ai-automation',
            'solutions-association-management-software-crm'                : 'crm-certification-software',
            'solutions-association-management-software-events'             : 'events',
            'solutions-association-management-software-member-engagement'  : 'member-engagement',
            'solutions-association-management-software-member-management'  : 'member-management',
            'solutions-association-management-software-member-portal-and-e-commerce': 'member-portal-and-e-commerce',
            'solutions-association-management-software-professional-services': 'professional-services',
            'solutions-association-management-software-reporting-and-analytics': 'analytics',
            'solutions-career-centers-software-career-fair'    : 'career-fair',
            'solutions-career-centers-software-development'    : 'development',
            'solutions-career-centers-software-implementation' : 'implementation',
            'solutions-career-centers-software-integration'    : 'integration',
            'solutions-career-centers-software-job-board'      : 'job-board',
            'solutions-career-centers-software-non-dues-revenue': 'non-dues-revenue',
            'solutions-career-centers-software-recruitment-marketing': 'recruitment-marketing',
            'solutions-volunteer-management-software'          : 'volunteer-management-software',
            'solutions-volunteer-management-software-engagement': 'member-engagement',
            'solutions-volunteer-management-software-onboarding': 'onboarding',
            'solutions-volunteer-management-software-recruitment': 'recruitment',
            'solutions-volunteer-management-software-registration': 'registration',
            'solutions-volunteer-management-software-scheduling': 'scheduling',
            'solutions-volunteer-management-software-tracking' : 'tracking',
            'workflows-automation-and-team-efficiency'         : 'workflow-automation',
            'reporting-mission-intelligence-insights'          : 'reporting',
        },
        sim_threshold = 0.75,
    ),
    dict(
        rebuilt_pt    = 'product',
        wxr           = EXPORTS_DIR / 'momentivesoftware.branded-products.current.2026-09-22.xml',
        legacy_pt     = 'branded-products',
        rebuilt_wxr   = EXPORTS_DIR / 'momentive.products.rebuild.2026-09-22.xml',
        rebuilt_wxr_pt= 'product',
        slug_map      = {
            'ym-careers': 'momentive-careers',
        },
        sim_threshold = 0.80,
    ),
    dict(
        rebuilt_pt    = 'infographic',
        wxr           = EXPORTS_DIR / 'momentivesoftware.infographics.current.2026-09-21.xml',
        legacy_pt     = 'infographics',
        rebuilt_wxr   = EXPORTS_DIR / 'momentive.infographics.rebuild.2026-09-22.xml',
        rebuilt_wxr_pt= 'infographic',
        slug_map      = {},
        sim_threshold = 0.80,
    ),
    dict(
        rebuilt_pt    = 'guide',
        wxr           = EXPORTS_DIR / 'momentivesoftware.guides.current.2026-09-22.xml',
        legacy_pt     = 'guides',
        rebuilt_wxr   = EXPORTS_DIR / 'momentive.guides.rebuild.2026-09-22.xml',
        rebuilt_wxr_pt= 'guide',
        slug_map      = {
            # Legacy kept the year-suffixed slug; rebuilt cleaned it up
            '2025-association-trends-study': 'association-trends',
        },
        sim_threshold = 0.80,
    ),
    dict(
        rebuilt_pt    = 'toolkit',
        wxr           = EXPORTS_DIR / 'momentivesoftware.toolkits.current.2026-09-21.xml',
        legacy_pt     = 'toolkits',
        rebuilt_wxr   = EXPORTS_DIR / 'momentive.toolkits.rebuild.2026-09-22.xml',
        rebuilt_wxr_pt= 'toolkit',
        slug_map      = {},
        sim_threshold = 0.80,
    ),
    dict(
        rebuilt_pt    = 'interactive-tool',
        wxr           = EXPORTS_DIR / 'momentivesoftware.interactive-tools.current.2026-09-22.xml',
        legacy_pt     = 'interactive-tools',
        rebuilt_wxr   = EXPORTS_DIR / 'momentive.interactive-tools.rebuild.2026-09-22.xml',
        rebuilt_wxr_pt= 'interactive-tool',
        # quiz-2 and quiz-3 are A/B variants collapsed into the single rebuilt quiz;
        # the original slug matches directly so no slug_map entry needed.
        slug_map      = {},
        sim_threshold = 0.80,
    ),
]

# ── Helpers ───────────────────────────────────────────────────────────────────

def load_wxr(path: Path, post_type: str) -> dict:
    """Return {slug: {title, meta, status}} for the given post_type in a WXR."""
    tree = ET.parse(path)
    ch   = tree.getroot().find('channel')
    out  = {}
    for item in ch.findall('item'):
        if t(item.find('wp:post_type', NS)) != post_type: continue
        status = t(item.find('wp:status', NS))
        if status not in {'publish', 'draft', 'pending', 'private', 'future'}: continue
        slug = t(item.find('wp:post_name', NS))
        if not slug: continue
        meta = {t(pm.find('wp:meta_key', NS)): t(pm.find('wp:meta_value', NS))
                for pm in item.findall('wp:postmeta', NS)}
        out[slug] = {
            'title':  t(item.find('title')),
            'status': status,
            'meta':   meta,
        }
    return out

def extract_seo(meta: dict) -> dict:
    """Pull Rank Math fields, decode HTML, convert variables to Yoast format."""
    return {
        'title':    rm_to_yoast(decode(meta.get('rank_math_title', ''))),
        'desc':     rm_to_yoast(decode(meta.get('rank_math_description', ''))),
        'focuskw':  rm_to_yoast(decode(meta.get('rank_math_focus_keyword', ''))),
    }

def has_seo(seo: dict) -> bool:
    return any(seo.values())

# ── Main ──────────────────────────────────────────────────────────────────────

output   = {}   # {rebuilt_pt: {rebuilt_slug: {title, desc, focuskw}}}
warnings = []

for cfg in CPTS:
    pt      = cfg['rebuilt_pt']
    slug_map= cfg['slug_map']
    thresh  = cfg['sim_threshold']

    print(f"\n{'─'*60}")
    print(f"  {pt}")
    print(f"{'─'*60}")

    legacy  = load_wxr(cfg['wxr'],         cfg['legacy_pt'])
    rebuilt = load_wxr(cfg['rebuilt_wxr'], cfg['rebuilt_wxr_pt'])

    print(f"  Legacy:  {len(legacy)} posts")
    print(f"  Rebuilt: {len(rebuilt)} posts")

    # Invert slug_map so we have rebuilt_slug → legacy_slug
    inv_slug_map = {v: k for k, v in slug_map.items()}

    # Index legacy by title (lowercased) for fallback matching
    legacy_by_title = {d['title'].lower(): slug for slug, d in legacy.items()}

    pt_data   = {}
    matched   = unmatched = skipped_no_seo = 0

    for reb_slug, reb_data in sorted(rebuilt.items()):
        # 1. Exact slug match (after applying inverse slug map)
        leg_slug = inv_slug_map.get(reb_slug, reb_slug)
        if leg_slug in legacy:
            seo = extract_seo(legacy[leg_slug]['meta'])
            match_how = 'exact'
        else:
            # 2. Title similarity fallback
            best_s, best_leg_slug = 0.0, None
            for ls, ld in legacy.items():
                sc = sim(reb_data['title'], ld['title'])
                if sc > best_s:
                    best_s, best_leg_slug = sc, ls
            if best_leg_slug and best_s >= thresh:
                seo = extract_seo(legacy[best_leg_slug]['meta'])
                match_how = f'title-sim({best_s:.2f})'
                if VERBOSE:
                    print(f"    [sim] {reb_slug} ← {best_leg_slug}  ({best_s:.2f})")
            else:
                seo = {}
                match_how = 'no-match'

        if not seo or not has_seo(seo):
            skipped_no_seo += 1
            if VERBOSE and match_how != 'no-match':
                print(f"    [skip-noseo] {reb_slug}  (matched but no SEO fields on legacy)")
            continue

        if match_how == 'no-match':
            unmatched += 1
            warnings.append(f"  [{pt}] no legacy match for rebuilt slug '{reb_slug}' [{reb_data['title']}]")
            continue

        pt_data[reb_slug] = seo
        matched += 1

    output[pt] = pt_data
    print(f"  Matched: {matched}  |  No SEO on legacy: {skipped_no_seo}  |  Unmatched: {unmatched}")

# Summary
print(f"\n{'═'*60}")
print("SUMMARY")
for pt, data in output.items():
    total = len(data)
    has_title  = sum(1 for v in data.values() if v.get('title'))
    has_desc   = sum(1 for v in data.values() if v.get('desc'))
    has_kw     = sum(1 for v in data.values() if v.get('focuskw'))
    print(f"  {pt:<18} {total:>4} posts  (title:{has_title} desc:{has_desc} kw:{has_kw})")

total_all = sum(len(v) for v in output.values())
print(f"\n  Total posts with SEO data: {total_all}")

if warnings:
    print(f"\nWARNINGS — rebuilt posts with no legacy SEO match ({len(warnings)}):")
    for w in warnings:
        print(w)

OUT_FILE.parent.mkdir(parents=True, exist_ok=True)
with open(OUT_FILE, 'w', encoding='utf-8') as f:
    json.dump(output, f, ensure_ascii=False, indent=2)
print(f"\nWrote: {OUT_FILE}")
