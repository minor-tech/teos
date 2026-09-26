# scripts/permission-row.py
# Inserts a row into the Routes table of docs/PERMISSIONS.md, keeping rows sorted by URI.
# Usage: python scripts/permission-row.py "| GET | `/settings` | `settings` | Signed in | `web`, `auth` | notes |"
import re, sys

path = 'docs/PERMISSIONS.md'
lines = open(path, encoding='utf8').read().split('\n')
start = next(i for i, l in enumerate(lines) if l.startswith('## Routes'))
end = next((i for i, l in enumerate(lines) if i > start and l.startswith('## ')), len(lines))
uri = lambda l: re.match(r'\| \w+ \| `([^`]*)`', l).group(1) if re.match(r'\| \w+ \| `', l) else None

for row in sys.argv[1:]:
    new = uri(row)
    rows = [i for i in range(start, end) if uri(lines[i]) is not None]
    at = next((i for i in rows if uri(lines[i]) > new), rows[-1] + 1)
    lines.insert(at, row)
    end += 1

open(path, 'w', encoding='utf8').write('\n'.join(lines))
