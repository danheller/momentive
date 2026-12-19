#!/usr/bin/env python3
"""Assemble src/ + data/ into one self-contained product-finder.html.
Run from this folder:  python3 build.py
Edit the pieces in src/ (rules.js is the fit-rules block, logos.js the logo data URIs); never edit product-finder.html directly."""
import pathlib
here = pathlib.Path(__file__).parent
rd = lambda p: (here / p).read_text(encoding='utf-8')
html = rd('src/template.html')
html = html.replace('/*@@css@@*/', rd('src/styles.css'))
html = html.replace('/*@@regdata@@*/', rd('data/regdata.b64'))
js = '\n'.join([rd('src/logos.js'), rd('src/rules.js'), rd('src/app.js')])
html = html.replace('/*@@js@@*/', js)
(here / 'product-finder.html').write_text(html, encoding='utf-8')
print('built product-finder.html', len(html) // 1024, 'KB')
