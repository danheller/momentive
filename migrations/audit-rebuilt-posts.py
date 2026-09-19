#!/usr/bin/env python3
"""
audit-rebuilt-posts.py
Three-way staleness audit: old legacy → new legacy → rebuilt site.

Reports posts where the rebuilt site still has July-era text that has since
changed on the legacy site — i.e., content that needs updating before launch.

Structural differences (highlight blocks that moved from custom fields into
inline content, elementor shortcodes removed, template wrapper in rebuilt WXR)
are filtered out automatically: if the old text is also absent from the rebuilt
version, that segment is treated as a structural change and skipped.

Usage:
  python3 migrations/audit-rebuilt-posts.py \\
    OLD_LEGACY.xml NEW_LEGACY.xml REBUILT.xml

Save report:
  python3 migrations/audit-rebuilt-posts.py \\
    migrations/exports/old/momentivesoftware.posts.current.2026-07-06.xml \\
    migrations/exports/momentivesoftware.posts.current.2026-09-13.xml \\
    migrations/exports/momentive.posts.rebuild.2026-09-13.xml \\
    > migrations/exports/posts-staleness-audit.txt
"""

import sys
import re
import difflib
import html
import xml.etree.ElementTree as ET

# ---------------------------------------------------------------------------
# Config
# ---------------------------------------------------------------------------

NS = {
    "content": "http://purl.org/rss/1.0/modules/content/",
    "excerpt":  "http://wordpress.org/export/1.2/excerpt/",
    "wp":       "http://wordpress.org/export/1.2/",
    "dc":       "http://purl.org/dc/elements/1.1/",
}

INCLUDE_STATUSES = {"publish", "draft", "pending", "private", "future"}

# Similarity threshold for paragraph matching (0–1). Paragraphs above this
# are considered "the same" even with minor HTML/whitespace differences.
SIMILARITY_THRESHOLD = 0.82

# postmeta keys to include in staleness check (plain text values)
POSTMETA_KEYS = {
    "rank_math_title",
    "rank_math_description",
    "rank_math_focus_keyword",
    "custom_breadcrumb_title",
}

# ---------------------------------------------------------------------------
# Text extraction
# ---------------------------------------------------------------------------

SHORTCODE_RE = re.compile(r'\[[^\]]+\]')
BLOCK_COMMENT_RE = re.compile(r'<!--.*?-->', re.DOTALL)
HTML_TAG_RE = re.compile(r'<[^>]+>')
WHITESPACE_RE = re.compile(r'[ \t]+')


def to_plain(raw: str) -> str:
    """Strip markup and return normalised plain text."""
    s = html.unescape(raw)
    s = BLOCK_COMMENT_RE.sub('', s)
    s = SHORTCODE_RE.sub('', s)
    s = HTML_TAG_RE.sub(' ', s)
    s = WHITESPACE_RE.sub(' ', s)
    # Normalise line endings and collapse blank lines
    lines = [ln.strip() for ln in s.splitlines()]
    lines = [ln for ln in lines if ln]
    return '\n'.join(lines)


def to_paragraphs(plain: str) -> list[str]:
    """Split plain text into non-empty paragraph strings."""
    paras = re.split(r'\n{2,}', plain)
    return [p.strip() for p in paras if p.strip()]


def similarity(a: str, b: str) -> float:
    return difflib.SequenceMatcher(None, a, b).ratio()


def best_match(needle: str, haystack: list[str]) -> float:
    """Return the highest similarity score of needle against any haystack item."""
    if not haystack:
        return 0.0
    return max(similarity(needle, h) for h in haystack)


# ---------------------------------------------------------------------------
# WXR parsing
# ---------------------------------------------------------------------------

def el_text(el) -> str:
    return (el.text or '').strip() if el is not None else ''


def parse_wxr(path: str) -> dict:
    """
    Return {slug: {title, content_raw, excerpt_raw, postmeta: {key: val}}}.
    Only post_type=post with a recognised status.
    """
    tree = ET.parse(path)
    root = tree.getroot()
    channel = root.find('channel')
    posts = {}

    for item in channel.findall('item'):
        if el_text(item.find('wp:post_type', NS)) != 'post':
            continue
        if el_text(item.find('wp:status', NS)) not in INCLUDE_STATUSES:
            continue
        slug = el_text(item.find('wp:post_name', NS))
        if not slug:
            continue

        meta = {}
        for pm in item.findall('wp:postmeta', NS):
            k = el_text(pm.find('wp:meta_key', NS))
            if k in POSTMETA_KEYS:
                meta[k] = el_text(pm.find('wp:meta_value', NS)).strip()

        posts[slug] = {
            'title':       el_text(item.find('title')),
            'content_raw': el_text(item.find('content:encoded', NS)),
            'excerpt_raw': el_text(item.find('excerpt:encoded', NS)),
            'postmeta':    meta,
        }

    return posts


# ---------------------------------------------------------------------------
# Three-way staleness detection
# ---------------------------------------------------------------------------

def classify_content_staleness(old_raw, new_raw, rebuilt_raw):
    """
    Compare old vs new legacy content and check rebuilt.

    Returns a list of dicts:
      {
        'old': str,        # old legacy paragraph
        'new': str,        # new legacy paragraph
        'status': 'stale' | 'current' | 'structural',
      }

    - stale:      old text matches rebuilt; new text doesn't → needs updating
    - current:    new text matches rebuilt → already synced
    - structural: neither old nor new present in rebuilt → structural difference
    """
    old_plain = to_plain(old_raw)
    new_plain = to_plain(new_raw)
    rebuilt_plain = to_plain(rebuilt_raw)

    if old_plain == new_plain:
        return []  # no change between old and new

    old_paras = to_paragraphs(old_plain)
    new_paras = to_paragraphs(new_plain)
    rebuilt_paras = to_paragraphs(rebuilt_plain)

    # Use SequenceMatcher to get opcodes between old and new paragraphs
    sm = difflib.SequenceMatcher(None, old_paras, new_paras, autojunk=False)
    results = []

    for tag, i1, i2, j1, j2 in sm.get_opcodes():
        if tag == 'equal':
            continue

        old_chunk = old_paras[i1:i2]
        new_chunk = new_paras[j1:j2]

        # Pair up changed paragraphs; handle insertions/deletions too
        pairs = list(zip(old_chunk, new_chunk))
        # Unpaired old (deletions)
        for p in old_chunk[len(pairs):]:
            pairs.append((p, ''))
        # Unpaired new (insertions)
        for p in new_chunk[len(pairs):]:
            pairs.append(('', p))

        for old_p, new_p in pairs:
            old_score = best_match(old_p, rebuilt_paras) if old_p else 0.0
            new_score = best_match(new_p, rebuilt_paras) if new_p else 0.0

            old_in_rebuilt = old_score >= SIMILARITY_THRESHOLD
            new_in_rebuilt = new_score >= SIMILARITY_THRESHOLD

            if old_p and not new_p:
                # Pure deletion in new legacy
                if old_in_rebuilt:
                    status = 'stale'       # rebuilt still has the deleted text
                else:
                    status = 'structural'  # absent from rebuilt too — already removed
            elif new_p and not old_p:
                # Pure insertion in new legacy
                if new_in_rebuilt:
                    status = 'current'
                else:
                    status = 'structural'  # new text not in rebuilt — likely a structural add
            else:
                # Replacement
                if old_in_rebuilt and not new_in_rebuilt:
                    status = 'stale'
                elif new_in_rebuilt:
                    status = 'current'
                else:
                    status = 'structural'

            results.append({
                'old': old_p,
                'new': new_p,
                'status': status,
            })

    return results


def classify_field_staleness(old_val, new_val, rebuilt_val):
    """Simple equality-based check for postmeta and excerpt fields."""
    if old_val == new_val:
        return None  # no change
    if rebuilt_val == new_val:
        return 'current'
    if rebuilt_val == old_val:
        return 'stale'
    # rebuilt differs from both — probably was edited independently on rebuilt site
    return 'diverged'


# ---------------------------------------------------------------------------
# Main
# ---------------------------------------------------------------------------

def main():
    if len(sys.argv) < 4:
        print(
            "Usage: python3 audit-rebuilt-posts.py OLD_LEGACY.xml NEW_LEGACY.xml REBUILT.xml",
            file=sys.stderr,
        )
        sys.exit(1)

    old_path, new_path, rebuilt_path = sys.argv[1], sys.argv[2], sys.argv[3]

    print(f"Parsing OLD legacy:  {old_path}", file=sys.stderr)
    old_posts = parse_wxr(old_path)
    print(f"Parsing NEW legacy:  {new_path}", file=sys.stderr)
    new_posts = parse_wxr(new_path)
    print(f"Parsing REBUILT:     {rebuilt_path}", file=sys.stderr)
    rebuilt_posts = parse_wxr(rebuilt_path)

    all_three = sorted(set(old_posts) & set(new_posts) & set(rebuilt_posts))
    new_and_rebuilt_only = sorted((set(new_posts) & set(rebuilt_posts)) - set(old_posts))
    not_yet_rebuilt = sorted(set(new_posts) - set(rebuilt_posts))

    stale_posts = []
    current_count = 0
    unchanged_count = 0

    for slug in all_three:
        old = old_posts[slug]
        new = new_posts[slug]
        rebuilt = rebuilt_posts[slug]

        issues = {}  # field_label -> list of stale segments

        # --- Content ---
        content_results = classify_content_staleness(
            old['content_raw'], new['content_raw'], rebuilt['content_raw']
        )
        stale_content = [r for r in content_results if r['status'] == 'stale']
        if stale_content:
            issues['Content'] = stale_content

        # --- Excerpt ---
        exc_status = classify_field_staleness(
            to_plain(old['excerpt_raw']),
            to_plain(new['excerpt_raw']),
            to_plain(rebuilt['excerpt_raw']),
        )
        if exc_status == 'stale':
            issues['Excerpt'] = [{
                'old': to_plain(old['excerpt_raw']),
                'new': to_plain(new['excerpt_raw']),
                'status': 'stale',
            }]

        # --- Title ---
        title_status = classify_field_staleness(
            old['title'], new['title'], rebuilt['title']
        )
        if title_status == 'stale':
            issues['Title'] = [{
                'old': old['title'],
                'new': new['title'],
                'status': 'stale',
            }]

        # --- Postmeta ---
        for key in POSTMETA_KEYS:
            old_v = old['postmeta'].get(key, '')
            new_v = new['postmeta'].get(key, '')
            rebuilt_v = rebuilt['postmeta'].get(key, '')
            pm_status = classify_field_staleness(old_v, new_v, rebuilt_v)
            if pm_status == 'stale':
                label = {
                    'rank_math_title': 'SEO title',
                    'rank_math_description': 'SEO description',
                    'rank_math_focus_keyword': 'Focus keyword',
                    'custom_breadcrumb_title': 'Breadcrumb title',
                }.get(key, key)
                issues[label] = [{'old': old_v, 'new': new_v, 'status': 'stale'}]

        if issues:
            stale_posts.append((slug, new['title'] or old['title'], issues))
        elif any(r['status'] != 'structural' for r in content_results):
            current_count += 1
        else:
            unchanged_count += 1

    # -----------------------------------------------------------------------
    # Report
    # -----------------------------------------------------------------------

    sep = '=' * 72

    print(sep)
    print('POST STALENESS AUDIT — rebuilt site vs. legacy changes (Jul→Sep)')
    print(f'OLD: {old_path}')
    print(f'NEW: {new_path}')
    print(f'REBUILT: {rebuilt_path}')
    print(sep)
    print()
    print(f'Posts in all three files:          {len(all_three)}')
    print(f'Posts added since July, rebuilt:   {len(new_and_rebuilt_only)}')
    print(f'Posts in new legacy, not rebuilt:  {len(not_yet_rebuilt)}')
    if not_yet_rebuilt:
        for s in not_yet_rebuilt:
            print(f'    - {s}  [{new_posts[s]["title"]}]')
    print()
    print(f'STALE (rebuilt has old text):      {len(stale_posts)}  ← need updating')
    print(f'Current (rebuilt already synced):  {current_count}')
    print(f'No content change between exports: {unchanged_count}')
    print()
    print(sep)

    for slug, title, issues in stale_posts:
        print()
        print(f'POST: {slug}')
        print(f'      {title}')
        print('-' * 72)

        for field, segments in issues.items():
            print(f'\n  [{field}]')
            for seg in segments:
                if seg['old']:
                    print()
                    print('  REPLACE:')
                    for line in seg['old'].splitlines():
                        print(f'    - {line}')
                if seg['new']:
                    print('  WITH:')
                    for line in seg['new'].splitlines():
                        print(f'    + {line}')
        print()

    print(sep)
    print(f'Summary: {len(stale_posts)} posts need updates before launch')
    print(sep)


if __name__ == '__main__':
    main()
