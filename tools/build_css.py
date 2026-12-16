#!/usr/bin/env python3
"""Combine and minify the theme CSS into cleanew/assets/css/site.min.css.
URLs are rewritten to %THEME%/..., which functions.php swaps for the theme URL when inlining."""
import re, glob, os
root = os.path.join(os.path.dirname(__file__), '..', 'cleanew')
src = sorted(glob.glob(os.path.join(root, 'assets/src/*.css')))
out = []
for f in src:
    css = open(f, encoding='utf-8').read()
    name = os.path.basename(f)
    def fix(m):
        u = m.group(2).strip()
        if u.startswith(('data:', 'http:', 'https:', '//', '%THEME%')):
            return m.group(0)
        if u.startswith('../fonts/'):
            u = '%THEME%/assets/fonts/' + u[len('../fonts/'):]
        elif u.startswith('images/'):
            webp = os.path.splitext(u)[0] + '.webp'
            if os.path.exists(os.path.join(root, webp)):
                u = webp
            u = '%THEME%/' + u
        else:
            u = '%THEME%/css/' + u.lstrip('./')
        return 'url(' + u + ')'
    css = re.sub(r'url\(\s*(["\']?)([^"\')]+)\1\s*\)', fix, css)
    out.append(css)
css = '\n'.join(out)
css = re.sub(r'/\*.*?\*/', '', css, flags=re.S)
css = re.sub(r'\s+', ' ', css)
css = re.sub(r'\s*([{};,])\s*', r'\1', css)
css = re.sub(r';}', '}', css)
css = re.sub(r'[^{}]+\{\}', '', css)
os.makedirs(os.path.join(root, 'assets/css'), exist_ok=True)
open(os.path.join(root, 'assets/css/site.min.css'), 'w', encoding='utf-8').write(css.strip() + '\n')
print(len(css), 'bytes')
