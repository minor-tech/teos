# scripts/convert-headers.py
# One-off Phase D helper: turns the old page top ("<p class="mb-1"><a href>← Back</a></p>" + "<h1 class="teos-page-title">"
# + an optional intro paragraph) into <x-page-header>. Only exact {{ ... }} expressions are converted; anything else is
# left for a person. Prints what it changed. Usage: python scripts/convert-headers.py resources/views/<folder> ...
import re, sys, pathlib

EXPR = r'\{\{\s*(.+?)\s*\}\}'
back = re.compile(r'[ \t]*<p class="mb-1"><a href="' + EXPR + r'">' + EXPR + r'</a></p>\s*\n')
title = re.compile(r'([ \t]*)<h1 class="teos-page-title(?: mb-\d)?">' + EXPR + r'</h1>\s*\n')
intro = re.compile(r'[ \t]*<p class="(?:small )?text-muted(?: mb-\d)?">' + EXPR + r'</p>\s*\n')

def attr(expr):
    return expr.replace('"', "'") if '"' in expr and "'" not in expr else expr

changed = 0
for folder in sys.argv[1:]:
    for path in pathlib.Path(folder).rglob('*.blade.php'):
        text = path.read_text(encoding='utf8')
        match = title.search(text)
        if not match or '"' in match.group(2):
            continue
        start, end = match.start(), match.end()
        indent, title_expr = match.group(1), match.group(2)
        parts = [f':title="{title_expr}"']

        before = text[:start]
        back_match = None
        for candidate in back.finditer(before):
            back_match = candidate
        if back_match and back_match.end() == start and '"' not in back_match.group(1) + back_match.group(2):
            parts += [f':back="{back_match.group(1)}"', f':back-label="{back_match.group(2)}"']
            start = back_match.start()

        intro_match = intro.match(text, end)
        if intro_match and '"' not in intro_match.group(1):
            parts.append(f':description="{intro_match.group(1)}"')
            end = intro_match.end()

        new = f'{indent}<x-page-header {" ".join(parts)} />\n'
        text = text[:start] + new + text[end:]
        path.write_text(text, encoding='utf8')
        changed += 1
        print(f'{path}: {" ".join(parts)[:120]}')

print(f'{changed} files changed')
