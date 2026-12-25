#!/usr/bin/env python3
"""Builds a small synthetic archive for tests. No family content: every title,
name and image here is invented. Usage: make_fixture.py OUT_DIR"""
import hashlib, json, os, sys
from PIL import Image, ImageDraw

out = sys.argv[1]
def sha(b): return hashlib.sha256(b).hexdigest()
def img(path, color, label, fmt="JPEG"):
    im = Image.new("RGB", (900, 1200), color); ImageDraw.Draw(im).text((40, 40), label, fill="white")
    im.save(path, fmt)
def write(path, data):
    os.makedirs(os.path.dirname(path), exist_ok=True)
    open(path, "wb").write(data if isinstance(data, bytes) else data.encode())

rows, sums = [], {}
def record(vol, kind, name, rec, body, assets=()):
    d = os.path.join(out, vol, kind, name); os.makedirs(os.path.join(d, "assets"), exist_ok=True)
    alist = []
    for i, (fname, mime, maker) in enumerate(assets):
        p = os.path.join(d, "assets", fname); maker(p); b = open(p, "rb").read()
        a = {"path": "assets/" + fname, "mime": mime, "sha256": sha(b), "bytes": len(b), "original_name": fname}
        if kind == "evernote": a.update(evernote_hash="0" * 32, declared_mime=mime, resource_number=i + 1)
        else: a.update(width=900, height=1200, download_name=fname, rendition="original", role="gallery_photo", credit="Test Photographer")
        alist.append(a)
    src = "source.enml" if kind == "evernote" else "source.txt"
    srcb = ("<en-note>" + body + '<img src="https://tracker.example/pixel.gif"/></en-note>').encode()
    write(os.path.join(d, src), srcb)
    rec = dict(rec, schema_version="1.0", assets=alist, source_original=src, source_sha256=sha(srcb), visibility="private")
    write(os.path.join(d, "record.json"), json.dumps(rec))
    fm = "\n".join("%s: %s" % (k, json.dumps(v)) for k, v in rec.items())
    write(os.path.join(d, "recipe.md"), "---\n" + fm + "\n---\n\n" + body)
    return rec

def ev(vol, n, title, cap, body, assets=(), **extra):
    rec = dict(id="evernote-%024x" % n, title=title, source_type="evernote", source_url=None, source_group="Test Notebook",
               source_author=None, created_at="2015-03-01T12:00:00Z", updated_at="2016-04-02T12:00:00Z", tags=[], status="unreviewed",
               issues=[], source_file="test.enex", source_index=n, source_guid=None, resource_count=len(assets), inventory_row=n,
               inventory_title=title, inventory_updated_at="2016-04-02T12:00:00Z", capture_type=cap)
    rec.update(extra)
    r = record(vol, "evernote", "%08x-%024x" % (n, n), rec, body, assets)
    rows.append({"id": r["id"], "title": title, "inventory_row": n})
    return r

J = lambda c, l: (lambda p: img(p, c, l))
ev("Kitchen-01", 1, "Test Lemon Bars", "text", "# Test Lemon Bars\n\n## Ingredients\n\n- 2 cups flour\n- 1/2 cup sugar\n\n1. Mix.\n2. Bake at 350.\n\nNotes with **bold** and a [link](https://example.com/x) and [bad](javascript:alert(1)).\n")
ev("Kitchen-01", 2, "Secret Vault Stew <script>alert(1)</script>", "text_and_attachments",
   "# Secret Vault Stew\n\n![stew](assets/stew.jpg)\n\n<script>alert('xss')</script>\n\n<img src=x onerror=alert(2)>\n\n![remote](https://evil.example/a.png)\n\nvaultonlyword simmer.\n",
   [("stew.jpg", "image/jpeg", J("#553311", "stew"))], source_author="Test Magazine")
ev("Kitchen-02", 3, "Scanned Card", "attachment_only", "# Scanned Card\n\n![card.png](assets/card.png)\n",
   [("card.png", "image/png", lambda p: img(p, "#225577", "card", "PNG"))], issues=["Attachment-only note. Open the original files to read it."])
ev("Kitchen-03", 4, "Voice Memo", "attachment_only", "# Voice Memo\n", [("memo.m4a", "audio/x-m4a", lambda p: open(p, "wb").write(b"\x00\x00\x00\x18ftypM4A fake"))])
ev("Kitchen-04", 5, "Empty", "empty_body", "# Empty\n")
ev("Kitchen-05", 6, "Carnitas Test", "text", "# Carnitas Test\n\nPork shoulder.\n")
def gal(n, gid, title, group):
    rec = dict(id=gid, title=title, source_type="gallery", source_url="https://gallery.example/p/" + gid, source_group=group,
               source_author=None, created_at=None, updated_at=None, tags=[group.lower()], status="unreviewed", issues=[],
               gallery_order=n, gallery_published="2019-05-05", photo_taken_local="2019-05-01T18:00:00",
               collection="Test Collection", source_credit="Test credit")
    return record("Kitchen-05", "gallery", gid, rec, "# %s\n\n![%s](assets/photo.jpg)\n\n## Original caption\n\nA public caption for %s.  \nSecond line.\n" % (title, title, title),
                  [("photo.jpg", "image/jpeg", J("#883322", title))])
gal(1, "gallery-aaaaaaa", "Public Carnitas", "Cooking")
gal(2, "gallery-bbbbbbb", "Public Lemonade", "Drinks")
write(os.path.join(out, "Kitchen-01", "inventory.json"), json.dumps(rows))
write(os.path.join(out, "Kitchen-01", "gallery-comparison.json"), json.dumps([
    {"gallery_id": "gallery-aaaaaaa", "title": "Public Carnitas", "comparison": "Possible related title", "rows": [{"inventory_row": 6}]},
    {"gallery_id": "gallery-bbbbbbb", "title": "Public Lemonade", "comparison": "Unmatched in this pass", "rows": []}]))
for vol in ["Kitchen-0%d" % i for i in range(1, 6)]:
    lines = []
    for root, _d, files in os.walk(os.path.join(out, vol)):
        for f in sorted(files):
            p = os.path.join(root, f); lines.append("%s  %s" % (sha(open(p, "rb").read()), os.path.relpath(p, os.path.join(out, vol))))
    write(os.path.join(out, vol, "SHA256SUMS"), "\n".join(sorted(lines)) + "\n")
print("fixture ok")
