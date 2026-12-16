#!/usr/bin/env python3
"""Build the redesign CSS (assets/css/v2.min.css): shared pieces of the old CSS
(fonts, forms, accessibility toolbar, cookie card, reviews, TOC, expert box)
plus assets/v2/v2.css. Same URL rewriting and minifying as build_css.py."""
import re, os
root = os.path.join(os.path.dirname(__file__), '..', 'cleanew')
files = ['assets/src/' + f for f in ['00-fonts.css', '30-cf7.css', '31-cf7-rtl.css', '32-cf7tc.css', '34-acwp.css', '35-cookie.css', '38-reviews.css', '39-lwptoc.css', '90-cleanew.css']] + ['assets/v2/v2.css']
out = []
for rel in files:
    css = open(os.path.join(root, rel), encoding='utf-8').read()
    def fix(m):
        u = m.group(2).strip()
        if u.startswith(('data:', 'http:', 'https:', '//', '%THEME%')):
            return m.group(0)
        if u.startswith('../fonts/'):
            u = '%THEME%/assets/fonts/' + u[len('../fonts/'):]
        elif u.startswith('images/'):
            u = '%THEME%/' + u
        else:
            u = '%THEME%/css/' + u.lstrip('./')
        return 'url(' + u + ')'
    css = re.sub(r'url\(\s*(["\']?)([^"\')]+)\1\s*\)', fix, css)
    out.append(css)
css = '\n'.join(out)
css = re.sub(r'/\*.*?\*/', '', css, flags=re.S)
css = re.sub(r'\s+', ' ', css)
css = re.sub(r'\s*([{};,>])\s*', r'\1', css)
css = re.sub(r';}', '}', css)
css = re.sub(r'[^{}]+\{\}', '', css)
open(os.path.join(root, 'assets/css/v2.min.css'), 'w', encoding='utf-8').write(css.strip() + '\n')
print(len(css), 'bytes')
