# Compare SEO tags of live snapshot pages with the Next.js build, and check internal links.
import re, sys, os, json, html, urllib.parse
snap, out, bp = sys.argv[1], sys.argv[2], "/preview"
def tags(h):
    hd = h[:h.find('</head>')] if '</head>' in h else h
    t = re.search(r'<title>(.*?)</title>', hd, re.S)
    g = lambda pat: [html.unescape(x) for x in re.findall(pat, hd)]
    return {
      'title': html.unescape(t.group(1)).strip() if t else '',
      'description': g(r'<meta name="description" content="([^"]*)"'),
      'canonical': g(r'<link rel="canonical" href="([^"]*)"'),
      'og': sorted(set(g(r'<meta property="og:(?:title|url|type|image)" content="([^"]*)"'))),
      'ld': len(re.findall(r'application/ld\+json', h)),
    }
pages = ['', 'about', 'services', 'contact', 'insights', 'terms', 'privacy-policy', 'cookie-policy'] + \
  ['services/'+d for d in os.listdir(os.path.join(snap,'services')) if os.path.isdir(os.path.join(snap,'services',d))] + \
  [d for d in os.listdir(snap) if d not in ('services','wp-content','wp-includes','about','contact','insights','terms','privacy-policy','cookie-policy') and os.path.isfile(os.path.join(snap,d,'index.html'))]
bad = 0
for p in pages:
    a = tags(open(os.path.join(snap,p,'index.html')).read())
    f = os.path.join(out,p,'index.html')
    if not os.path.exists(f): print('MISSING', p); bad += 1; continue
    b = tags(open(f).read())
    for k in a:
        if a[k] != b[k] and not (k == 'ld' and b[k] >= 1):
            print(f'DIFF /{p} {k}:\n  live: {a[k]}\n  next: {b[k]}'); bad += 1
# internal links
for root, _, files in os.walk(out):
    for fn in files:
        if not fn.endswith('.html'): continue
        h = open(os.path.join(root, fn)).read()
        for href in set(re.findall(r'(?:href|src)="(/preview/[^"#?]*)', h)):
            rel = urllib.parse.unquote(href[len(bp):].lstrip('/'))
            t = os.path.join(out, rel)
            if not (os.path.isfile(t) or os.path.isfile(os.path.join(t, 'index.html'))):
                print('BROKEN', os.path.relpath(os.path.join(root, fn), out), '->', href); bad += 1
        for href in set(re.findall(r'<a [^>]*href="(https://fizurpro\.com/(?!wp-content|wp-json|wp-admin|crm)[^"]*)"', h)):
            print('LIVE-LINK', os.path.relpath(os.path.join(root, fn), out), '->', href); bad += 1
print('pages checked:', len(pages), 'problems:', bad)
