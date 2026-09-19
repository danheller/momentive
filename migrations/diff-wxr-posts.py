#!/usr/bin/env python3
"""
diff-wxr-posts.py
Compare two WordPress WXR exports and report text changes per post.

Usage (dry run — prints to stdout):
  python3 migrations/diff-wxr-posts.py OLD.xml NEW.xml

Usage (save report):
  python3 migrations/diff-wxr-posts.py OLD.xml NEW.xml > migrations/exports/posts-diff-report.txt

What it compares per post (matched by post slug):
  - post_title
  - content:encoded  (block comment markers stripped; HTML kept)
  - excerpt:encoded
  - postmeta: rank_math_title, rank_math_description,
              rank_math_focus_keyword, custom_breadcrumb_title

Slugs present only in OLD are listed as "removed".
Slugs present only in NEW are listed as "added".
"""

import sys
import re
import difflib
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

# postmeta keys to include in the comparison
POSTMETA_KEYS = {
    "rank_math_title",
    "rank_math_description",
    "rank_math_focus_keyword",
    "custom_breadcrumb_title",
}

# post_status values to include (skip attachments, auto-drafts, etc.)
INCLUDE_STATUSES = {"publish", "draft", "pending", "private", "future"}

# ---------------------------------------------------------------------------
# Helpers
# ---------------------------------------------------------------------------

def strip_block_comments(text: str) -> str:
    """Remove <!-- wp:... --> and <!-- /wp:... --> markers, leaving inner HTML."""
    text = re.sub(r"<!--\s*/?\s*wp:[^\-]*?-->", "", text)
    return text.strip()


def normalise(text: str) -> str:
    """Collapse whitespace for cleaner diffs."""
    return re.sub(r"\n{3,}", "\n\n", text).strip()


def text(el) -> str:
    return (el.text or "").strip() if el is not None else ""


def parse_wxr(path: str) -> dict:
    """
    Parse a WXR file and return a dict keyed by post_name (slug).
    Each value is a dict of comparable fields.
    """
    tree = ET.parse(path)
    root = tree.getroot()
    channel = root.find("channel")
    posts = {}

    for item in channel.findall("item"):
        status_el = item.find("wp:status", NS)
        if text(status_el) not in INCLUDE_STATUSES:
            continue

        post_type_el = item.find("wp:post_type", NS)
        if text(post_type_el) != "post":
            continue

        slug_el = item.find("wp:post_name", NS)
        slug = text(slug_el)
        if not slug:
            continue

        title_el = item.find("title")
        content_el = item.find("content:encoded", NS)
        excerpt_el = item.find("excerpt:encoded", NS)

        raw_content = text(content_el)
        cleaned_content = normalise(strip_block_comments(raw_content))

        record = {
            "title":   text(title_el),
            "content": cleaned_content,
            "excerpt": normalise(text(excerpt_el)),
        }

        for pm in item.findall("wp:postmeta", NS):
            key_el = pm.find("wp:meta_key", NS)
            val_el = pm.find("wp:meta_value", NS)
            k = text(key_el)
            if k in POSTMETA_KEYS:
                record[k] = normalise(text(val_el))

        # Ensure all tracked keys exist
        for k in POSTMETA_KEYS:
            record.setdefault(k, "")

        posts[slug] = record

    return posts


def unified_diff(label: str, old: str, new: str) -> list[str]:
    """Return unified diff lines for a single field, or [] if unchanged."""
    if old == new:
        return []
    old_lines = old.splitlines(keepends=True)
    new_lines = new.splitlines(keepends=True)
    diff = list(difflib.unified_diff(
        old_lines, new_lines,
        fromfile=f"{label} (old)",
        tofile=f"{label} (new)",
        lineterm="",
    ))
    return diff


FIELD_LABELS = {
    "title":                    "Title",
    "content":                  "Content",
    "excerpt":                  "Excerpt",
    "rank_math_title":          "SEO title (rank_math_title)",
    "rank_math_description":    "SEO description (rank_math_description)",
    "rank_math_focus_keyword":  "Focus keyword",
    "custom_breadcrumb_title":  "Breadcrumb title",
}

COMPARE_FIELDS = list(FIELD_LABELS.keys())

# ---------------------------------------------------------------------------
# Main
# ---------------------------------------------------------------------------

def main():
    if len(sys.argv) < 3:
        print("Usage: python3 diff-wxr-posts.py OLD.xml NEW.xml", file=sys.stderr)
        sys.exit(1)

    old_path, new_path = sys.argv[1], sys.argv[2]

    print(f"Parsing OLD: {old_path}", file=sys.stderr)
    old_posts = parse_wxr(old_path)
    print(f"Parsing NEW: {new_path}", file=sys.stderr)
    new_posts = parse_wxr(new_path)

    old_slugs = set(old_posts)
    new_slugs = set(new_posts)

    added   = sorted(new_slugs - old_slugs)
    removed = sorted(old_slugs - new_slugs)
    common  = sorted(old_slugs & new_slugs)

    changed_posts = []
    for slug in common:
        diffs = {}
        for field in COMPARE_FIELDS:
            old_val = old_posts[slug].get(field, "")
            new_val = new_posts[slug].get(field, "")
            lines = unified_diff(FIELD_LABELS[field], old_val, new_val)
            if lines:
                diffs[field] = lines
        if diffs:
            changed_posts.append((slug, diffs))

    # -----------------------------------------------------------------------
    # Report
    # -----------------------------------------------------------------------

    sep = "=" * 72

    print(sep)
    print("WXR DIFF REPORT — blog posts (post_type=post)")
    print(f"OLD: {old_path}")
    print(f"NEW: {new_path}")
    print(sep)
    print()

    print(f"Posts in OLD only (removed or slug-changed): {len(removed)}")
    for s in removed:
        print(f"  - {s}  [{old_posts[s]['title']}]")
    print()

    print(f"Posts in NEW only (added or slug-changed): {len(added)}")
    for s in added:
        print(f"  + {s}  [{new_posts[s]['title']}]")
    print()

    print(f"Posts with text changes: {len(changed_posts)} of {len(common)} shared")
    print()
    print(sep)

    for slug, diffs in changed_posts:
        title = new_posts[slug]["title"] or old_posts[slug]["title"]
        print()
        print(f"POST: {slug}")
        print(f"      {title}")
        print("-" * 72)
        for field, lines in diffs.items():
            print(f"\n  [{FIELD_LABELS[field]}]")
            for line in lines:
                print("  " + line)
        print()

    print(sep)
    print(f"Summary: {len(changed_posts)} changed, {len(added)} added, {len(removed)} removed")
    print(sep)


if __name__ == "__main__":
    main()
