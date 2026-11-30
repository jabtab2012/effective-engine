#!/usr/bin/env python3
"""Download every GoDaddy photo referenced by import/content.json that isn't in the photo folder yet.

    python3 tools/fetch_photos.py /path/to/photos
"""
import json, os, re, sys, urllib.parse, urllib.request
from pathlib import Path

dest = Path(sys.argv[1] if len(sys.argv) > 1 else "/home/user/wp-local/photos")
dest.mkdir(parents=True, exist_ok=True)
items = json.loads((Path(__file__).resolve().parent.parent / "import" / "content.json").read_text(encoding="utf-8"))
urls = {u.split("/:/")[0] for x in items for u in re.findall(r'src="(https://img1\.wsimg\.com/[^"]+)"', x["html"])}
new = []
for u in sorted(urls):
    name = urllib.parse.unquote(u.rsplit("/", 1)[1])
    if not (dest / name).exists():
        urllib.request.urlretrieve(u, dest / name)
        new.append(name)
print(f"{len(urls)} referenced, {len(new)} downloaded:", *new, sep="\n  ")
