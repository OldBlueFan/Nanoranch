#!/usr/bin/env python3
"""Kitchen archive importer.

Reads the extracted Kitchen archive (read-only) and writes, somewhere else:
  hashes.json            cache of file hashes (resumable)
  dry-run-report.json    validation report (aggregate counts, issue lists by id)
  archive.sqlite         the read-only catalogue the web app serves
  media/ab/<sha>_t.jpg   thumbnails and _v.jpg view copies, metadata stripped

The archive is never modified. Re-running is safe: the database is rebuilt
from scratch each time (member data lives in a separate database on the host),
and hashing and previews resume where they stopped.

  import_archive.py --archive DIR --out DIR hash     [--seconds N]
  import_archive.py --archive DIR --out DIR validate
  import_archive.py --archive DIR --out DIR db
  import_archive.py --archive DIR --out DIR media    [--seconds N]
"""
import argparse, collections, hashlib, json, os, re, sqlite3, subprocess, sys, time
from concurrent.futures import ProcessPoolExecutor, as_completed

VOLUMES = ["Kitchen-01", "Kitchen-02", "Kitchen-03", "Kitchen-04", "Kitchen-05"]
TARGETS = {"Kitchen-01": (343, 0), "Kitchen-02": (251, 0), "Kitchen-03": (308, 0),
           "Kitchen-04": (341, 0), "Kitchen-05": (54, 55)}
IMAGE_MIMES = {"image/jpeg", "image/png", "image/jp2", "image/gif"}
THUMB, VIEW = 480, 1800


def record_dirs(archive):
    """Only <volume>/evernote/* and Kitchen-05/gallery/* are sources."""
    out = []
    for vol in VOLUMES:
        for kind in ("evernote", "gallery"):
            if kind == "gallery" and vol != "Kitchen-05":
                continue
            base = os.path.join(archive, vol, kind)
            if not os.path.isdir(base):
                continue
            for name in sorted(os.listdir(base)):
                d = os.path.join(base, name)
                if os.path.isdir(d):
                    out.append((vol, kind, name, d))
    return out


def sha256_file(path):
    h = hashlib.sha256()
    with open(path, "rb") as f:
        for chunk in iter(lambda: f.read(1 << 20), b""):
            h.update(chunk)
    return h.hexdigest()


def load_hashes(out):
    p = os.path.join(out, "hashes.json")
    return json.load(open(p)) if os.path.exists(p) else {}


def cmd_hash(archive, out, seconds):
    cache, t0, n = load_hashes(out), time.time(), 0
    todo = []
    for vol in VOLUMES:
        for root, _dirs, files in os.walk(os.path.join(archive, vol)):
            for f in files:
                p = os.path.join(root, f)
                rel = os.path.relpath(p, archive)
                st = os.stat(p)
                c = cache.get(rel)
                if not c or c[1] != st.st_size or c[2] != int(st.st_mtime):
                    todo.append((rel, p, st.st_size, int(st.st_mtime)))
    for rel, p, size, mt in todo:
        cache[rel] = [sha256_file(p), size, mt]
        n += 1
        if time.time() - t0 > seconds:
            break
    json.dump(cache, open(os.path.join(out, "hashes.json"), "w"))
    print(json.dumps({"hashed_now": n, "remaining": len(todo) - n, "cached": len(cache)}))


def parse_front_matter(text):
    """Schema 1.0: each top-level YAML key holds a JSON-encoded value."""
    if not text.startswith("---"):
        return None, text
    end = text.find("\n---", 3)
    if end < 0:
        return None, text
    fm, body = {}, text[end + 4:].lstrip("\n")
    for line in text[3:end].strip().splitlines():
        if ":" not in line:
            continue
        k, v = line.split(":", 1)
        try:
            fm[k.strip()] = json.loads(v.strip())
        except ValueError:
            fm[k.strip()] = ("__unparsed__", v.strip())
    return fm, body


def safe_join(base, rel):
    if not isinstance(rel, str) or rel.startswith(("/", "\\")) or "\x00" in rel:
        return None
    p = os.path.realpath(os.path.join(base, rel))
    b = os.path.realpath(base)
    return p if p == b or p.startswith(b + os.sep) else None


def load_all(archive):
    recs = []
    for vol, kind, name, d in record_dirs(archive):
        rp = os.path.join(d, "record.json")
        rec = json.load(open(rp, encoding="utf-8")) if os.path.exists(rp) else None
        recs.append({"vol": vol, "kind": kind, "name": name, "dir": d, "rec": rec})
    return recs


def cmd_validate(archive, out):
    hashes = load_hashes(out)
    recs = load_all(archive)
    R = {"targets": {}, "counts": {}, "problems": collections.defaultdict(list)}
    P = R["problems"]
    per = collections.Counter((r["vol"], r["kind"]) for r in recs)
    for vol, (ev, ga) in TARGETS.items():
        R["targets"][vol] = {"evernote": [per[(vol, "evernote")], ev], "gallery": [per[(vol, "gallery")], ga]}
    ids = collections.Counter()
    cap, mimes, occ, distinct, total_bytes = collections.Counter(), collections.Counter(), 0, set(), 0
    rows_seen, fm_diff_keys = [], collections.Counter()
    ext_img = 0
    for r in recs:
        rec, d = r["rec"], r["dir"]
        rid = (rec or {}).get("id") or r["name"]
        if rec is None:
            P["missing_record_json"].append(r["name"]); continue
        ids[rid] += 1
        cap[rec.get("capture_type") or r["kind"]] += 1
        if rec.get("inventory_row") is not None:
            rows_seen.append(rec["inventory_row"])
        mdp = os.path.join(d, "recipe.md")
        if not os.path.exists(mdp):
            P["missing_recipe_md"].append(rid)
        else:
            fm, _body = parse_front_matter(open(mdp, encoding="utf-8").read())
            if fm is None:
                P["no_front_matter"].append(rid)
            else:
                diff = [k for k in set(fm) | set(rec) if fm.get(k, "__absent__") != rec.get(k, "__absent__")]
                # keys only present in record.json are expected for rare extras
                diff = [k for k in diff if k in fm]
                for k in diff:
                    fm_diff_keys[k] += 1
                if diff:
                    P["front_matter_differs"].append(rid)
        so = rec.get("source_original")
        sp = safe_join(d, so) if so else None
        if so and (sp is None or not os.path.exists(sp)):
            P["source_original_missing"].append(rid)
        elif sp:
            h = hashes.get(os.path.relpath(sp, archive), [None])[0]
            if h and rec.get("source_sha256") and h != rec["source_sha256"]:
                P["source_hash_mismatch"].append(rid)
            if sp.endswith(".enml"):
                t = open(sp, encoding="utf-8", errors="replace").read()
                ext_img += len(re.findall(r"<img[^>]+src=[\"']https?://", t, re.I))
        for a in rec.get("assets", []):
            occ += 1
            ap = safe_join(d, a.get("path"))
            if ap is None:
                P["asset_path_escape"].append(rid); continue
            if not os.path.exists(ap):
                P["asset_missing"].append(rid); continue
            st = os.stat(ap)
            total_bytes += st.st_size
            mimes[a.get("mime")] += 1
            if a.get("bytes") is not None and a["bytes"] != st.st_size:
                P["asset_size_mismatch"].append(rid)
            h = hashes.get(os.path.relpath(ap, archive), [None])[0]
            if h is None:
                P["asset_not_hashed_yet"].append(rid)
            else:
                distinct.add(h)
                if a.get("sha256") and a["sha256"] != h:
                    P["asset_hash_mismatch"].append(rid)
        listed = {os.path.basename(a.get("path", "")) for a in rec.get("assets", [])}
        ad = os.path.join(d, "assets")
        if os.path.isdir(ad):
            for f in os.listdir(ad):
                if f not in listed and not f.startswith("."):
                    P["asset_file_not_in_record"].append(rid)
    P["duplicate_ids"] = [i for i, n in ids.items() if n > 1]
    exp = set(range(1, 1298))
    R["inventory_rows"] = {"seen": len(rows_seen), "distinct": len(set(rows_seen)),
                           "missing": len(exp - set(rows_seen)), "unexpected": len(set(rows_seen) - exp)}
    # volume checksum files
    R["sha256sums"] = {}
    for vol in VOLUMES:
        ok = bad = missing = unhashed = 0
        for line in open(os.path.join(archive, vol, "SHA256SUMS"), encoding="utf-8"):
            line = line.rstrip("\n")
            if not line.strip():
                continue
            want, rel = line[:64], line[64:].lstrip(" *")
            p = safe_join(os.path.join(archive, vol), rel)
            if p is None or not os.path.exists(p):
                missing += 1; continue
            h = hashes.get(os.path.relpath(p, archive), [None])[0]
            if h is None: unhashed += 1
            elif h == want: ok += 1
            else: bad += 1
        R["sha256sums"][vol] = {"ok": ok, "mismatch": bad, "missing": missing, "not_hashed_yet": unhashed}
    gc = json.load(open(os.path.join(archive, "Kitchen-01", "gallery-comparison.json"), encoding="utf-8"))
    R["gallery_comparison"] = dict(collections.Counter(str(x.get("comparison")) for x in gc))
    R["counts"] = {"records": len(recs), "capture_types": dict(cap), "asset_occurrences": occ,
                   "distinct_asset_hashes": len(distinct), "asset_bytes": total_bytes,
                   "asset_mimes": dict(mimes), "external_image_refs_not_fetched": ext_img,
                   "front_matter_diff_keys": dict(fm_diff_keys)}
    R["problems"] = {k: v for k, v in P.items()}
    json.dump(R, open(os.path.join(out, "dry-run-report.json"), "w"), indent=1)
    summary = dict(R)
    summary["problems"] = {k: len(v) for k, v in R["problems"].items()}
    print(json.dumps(summary, indent=1))


def md_to_text(md):
    t = re.sub(r"!\[[^\]]*\]\([^)]*\)", " ", md)
    t = re.sub(r"\[([^\]]*)\]\([^)]*\)", r"\1", t)
    t = re.sub(r"[#>*_`|]+", " ", t)
    return re.sub(r"[ \t]+", " ", t).strip()


SCHEMA = """
CREATE TABLE meta(key TEXT PRIMARY KEY, value TEXT);
CREATE TABLE sources(
  id TEXT PRIMARY KEY, source_type TEXT, volume TEXT, rel_dir TEXT,
  title TEXT, source_group TEXT, collection TEXT, source_url TEXT, source_author TEXT,
  source_credit TEXT, created_at TEXT, updated_at TEXT, inventory_row INTEGER,
  inventory_title TEXT, inventory_updated_at TEXT, gallery_order INTEGER,
  gallery_published TEXT, photo_taken_local TEXT, capture_type TEXT, status TEXT,
  archive_visibility TEXT, visibility TEXT, source_original TEXT, source_sha256 TEXT,
  body_md TEXT, has_text INTEGER, asset_count INTEGER, cover_sha TEXT, record_json TEXT);
CREATE INDEX sources_vis ON sources(visibility, source_group);
CREATE INDEX sources_row ON sources(inventory_row);
CREATE TABLE assets(
  id INTEGER PRIMARY KEY, source_id TEXT, ord INTEGER, rel_path TEXT, mime TEXT,
  declared_mime TEXT, sha256 TEXT, bytes INTEGER, original_name TEXT,
  resource_number INTEGER, role TEXT, credit TEXT, kind TEXT, hidden INTEGER,
  embedded_text TEXT);
CREATE INDEX assets_source ON assets(source_id, ord);
CREATE INDEX assets_sha ON assets(sha256);
CREATE TABLE previews(sha256 TEXT PRIMARY KEY, ok INTEGER, width INTEGER, height INTEGER, pages INTEGER, error TEXT);
CREATE TABLE issues(source_id TEXT, text TEXT);
CREATE TABLE tags(source_id TEXT, tag TEXT);
CREATE INDEX tags_tag ON tags(tag);
CREATE TABLE matches(gallery_id TEXT, comparison TEXT, inventory_row INTEGER, source_id TEXT);
CREATE VIRTUAL TABLE search USING fts5(id UNINDEXED, visibility UNINDEXED, title, body, extra, tokenize='unicode61 remove_diacritics 2');
"""


def kind_of(mime):
    if mime in IMAGE_MIMES: return "image"
    if mime == "application/pdf": return "pdf"
    if (mime or "").startswith("audio/"): return "audio"
    return "file"


def pdf_text(path):
    try:
        r = subprocess.run(["pdftotext", "-layout", "-l", "40", path, "-"], capture_output=True, timeout=40)
        return r.stdout.decode("utf-8", "replace").strip() if r.returncode == 0 else ""
    except Exception:
        return ""


def cmd_db(archive, out):
    # Build under a fresh name, then rename into place. The journal is kept in
    # memory so no side files are created or deleted beside the database.
    tmp = os.path.join(out, "archive.sqlite.%d.tmp" % int(time.time()))
    db = sqlite3.connect(tmp)
    db.execute("PRAGMA journal_mode=MEMORY")
    db.executescript(SCHEMA)
    recs = [r for r in load_all(archive) if r["rec"]]
    row_to_id = {}
    for r in recs:
        rec, d = r["rec"], r["dir"]
        mdp = os.path.join(d, "recipe.md")
        body = ""
        if os.path.exists(mdp):
            _fm, body = parse_front_matter(open(mdp, encoding="utf-8").read())
        is_gallery = rec.get("source_type") == "gallery"
        assets, extra, cover = [], [], None
        for i, a in enumerate(rec.get("assets", [])):
            ap = safe_join(d, a.get("path"))
            if ap is None or not os.path.exists(ap):
                continue
            k = kind_of(a.get("mime"))
            txt = pdf_text(ap) if k == "pdf" else ""
            if txt: extra.append(txt)
            if k in ("image", "pdf") and cover is None:
                cover = a.get("sha256")
            assets.append((rec["id"], i, os.path.relpath(ap, archive), a.get("mime"), a.get("declared_mime"),
                           a.get("sha256"), a.get("bytes"), a.get("original_name"), a.get("resource_number"),
                           a.get("role"), a.get("credit"), k, 1 if k == "audio" else 0, txt or None))
        text = md_to_text(body)
        vis = "public" if is_gallery else "vault"
        db.execute("INSERT INTO sources VALUES(%s)" % ",".join("?" * 29), (
            rec["id"], rec.get("source_type"), r["vol"], os.path.relpath(d, archive), rec.get("title"),
            rec.get("source_group"), rec.get("collection"), rec.get("source_url"), rec.get("source_author"),
            rec.get("source_credit"), rec.get("created_at"), rec.get("updated_at"), rec.get("inventory_row"),
            rec.get("inventory_title"), rec.get("inventory_updated_at"), rec.get("gallery_order"),
            rec.get("gallery_published"), rec.get("photo_taken_local"), rec.get("capture_type"),
            rec.get("status"), rec.get("visibility"), vis, rec.get("source_original"), rec.get("source_sha256"),
            body, 1 if text else 0, len(assets), cover, json.dumps(rec, ensure_ascii=False)))
        db.executemany("INSERT INTO assets(source_id,ord,rel_path,mime,declared_mime,sha256,bytes,original_name,"
                       "resource_number,role,credit,kind,hidden,embedded_text) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?)", assets)
        db.executemany("INSERT INTO issues VALUES(?,?)", [(rec["id"], i) for i in rec.get("issues", [])])
        db.executemany("INSERT INTO tags VALUES(?,?)", [(rec["id"], t) for t in rec.get("tags", [])])
        names = " ".join(filter(None, [rec.get("source_group"), rec.get("source_author"), rec.get("inventory_title"),
                                       " ".join(rec.get("tags", []))]))
        db.execute("INSERT INTO search(id,visibility,title,body,extra) VALUES(?,?,?,?,?)",
                   (rec["id"], vis, rec.get("title") or "", text, names + "\n" + "\n".join(extra)))
        if rec.get("inventory_row") is not None:
            row_to_id[rec["inventory_row"]] = rec["id"]
    gc = json.load(open(os.path.join(archive, "Kitchen-01", "gallery-comparison.json"), encoding="utf-8"))
    for g in gc:
        rows = g.get("rows") or [None]
        for row in rows:
            n = row.get("inventory_row") if isinstance(row, dict) else row
            db.execute("INSERT INTO matches VALUES(?,?,?,?)", (g.get("gallery_id"), g.get("comparison"), n, row_to_id.get(n)))
    db.execute("INSERT INTO meta VALUES('built_at',?)", (time.strftime("%Y-%m-%dT%H:%M:%SZ", time.gmtime()),))
    db.execute("INSERT INTO meta VALUES('schema','1')")
    # carry over preview results from a previous build so media work is not repeated
    old = os.path.join(out, "archive.sqlite")
    if os.path.exists(old):
        try:
            o = sqlite3.connect(old)
            db.executemany("INSERT OR IGNORE INTO previews VALUES(?,?,?,?,?,?)", o.execute("SELECT * FROM previews").fetchall())
            o.close()
        except sqlite3.Error:
            pass
    db.commit()
    stats = {"sources": db.execute("SELECT count(*) FROM sources").fetchone()[0],
             "public": db.execute("SELECT count(*) FROM sources WHERE visibility='public'").fetchone()[0],
             "assets": db.execute("SELECT count(*) FROM assets").fetchone()[0],
             "with_text": db.execute("SELECT count(*) FROM sources WHERE has_text=1").fetchone()[0],
             "pdf_with_embedded_text": db.execute("SELECT count(*) FROM assets WHERE kind='pdf' AND embedded_text IS NOT NULL").fetchone()[0],
             "pdf_total": db.execute("SELECT count(*) FROM assets WHERE kind='pdf'").fetchone()[0],
             "matches": db.execute("SELECT count(*) FROM matches").fetchone()[0],
             "matches_resolved": db.execute("SELECT count(*) FROM matches WHERE source_id IS NOT NULL").fetchone()[0]}
    db.close()
    os.replace(tmp, old)
    print(json.dumps(stats))


def make_preview(job):
    sha, path, kind, mdir = job
    from PIL import Image, ImageOps
    Image.MAX_IMAGE_PIXELS = 250_000_000
    sub = os.path.join(mdir, sha[:2])
    os.makedirs(sub, exist_ok=True)
    pages = None
    try:
        if kind == "pdf":
            import tempfile
            with tempfile.TemporaryDirectory() as td:
                base = os.path.join(td, "p")
                subprocess.run(["pdftoppm", "-f", "1", "-l", "1", "-r", "110", "-jpeg", "-singlefile", path, base],
                               check=True, capture_output=True, timeout=60)
                im = Image.open(base + ".jpg"); im.load()
            try:
                from pypdf import PdfReader
                pages = len(PdfReader(path).pages)
            except Exception:
                pages = None
        else:
            im = Image.open(path)
            if getattr(im, "is_animated", False):
                im.seek(0)
            im = ImageOps.exif_transpose(im)
        if im.mode in ("RGBA", "LA", "P"):
            im = im.convert("RGBA")
            bg = Image.new("RGB", im.size, (255, 255, 255)); bg.paste(im, mask=im.split()[-1]); im = bg
        else:
            im = im.convert("RGB")
        w, h = im.size
        for size, suffix, q in ((VIEW, "v", 84), (THUMB, "t", 78)):
            c = im.copy(); c.thumbnail((size, size), Image.LANCZOS)
            # a fresh save of RGB pixels carries no EXIF, GPS or device metadata
            c.save(os.path.join(sub, "%s_%s.jpg" % (sha, suffix)), "JPEG", quality=q, optimize=False, progressive=True)
        return (sha, 1, w, h, pages, None)
    except Exception as e:
        return (sha, 0, None, None, pages, type(e).__name__ + ": " + str(e)[:160])


def cmd_media(archive, out, seconds):
    mdir = os.path.join(out, "media")
    os.makedirs(mdir, exist_ok=True)
    db = sqlite3.connect(os.path.join(out, "archive.sqlite"))
    db.execute("PRAGMA journal_mode=MEMORY")
    done = {r[0] for r in db.execute("SELECT sha256 FROM previews")}
    jobs, seen = [], set()
    for sha, rel, kind in db.execute("SELECT sha256, rel_path, kind FROM assets WHERE kind IN ('image','pdf')"):
        if sha in done or sha in seen:
            continue
        seen.add(sha); jobs.append((sha, os.path.join(archive, rel), kind, mdir))
    t0, n = time.time(), 0
    with ProcessPoolExecutor(max_workers=3) as ex:
        it = iter(jobs); pending = set()
        def fill():
            while len(pending) < 6 and time.time() - t0 < seconds:
                j = next(it, None)
                if j is None: return
                pending.add(ex.submit(make_preview, j))
        fill()
        while pending:
            f = next(as_completed(pending)); pending.discard(f)
            db.execute("INSERT OR REPLACE INTO previews VALUES(?,?,?,?,?,?)", f.result()); n += 1
            if n % 25 == 0: db.commit()
            fill()
    db.commit()
    left = len(jobs) - n
    fails = db.execute("SELECT count(*) FROM previews WHERE ok=0").fetchone()[0]
    print(json.dumps({"made_now": n, "remaining": left, "failed_total": fails}))


if __name__ == "__main__":
    ap = argparse.ArgumentParser()
    ap.add_argument("--archive", required=True); ap.add_argument("--out", required=True)
    ap.add_argument("--seconds", type=int, default=150)
    ap.add_argument("cmd", choices=["hash", "validate", "db", "media"])
    a = ap.parse_args()
    arc, outd = os.path.realpath(a.archive), os.path.realpath(a.out)
    if outd == arc or outd.startswith(arc + os.sep):
        sys.exit("refusing to write inside the archive")
    os.makedirs(outd, exist_ok=True)
    {"hash": lambda: cmd_hash(arc, outd, a.seconds), "validate": lambda: cmd_validate(arc, outd),
     "db": lambda: cmd_db(arc, outd), "media": lambda: cmd_media(arc, outd, a.seconds)}[a.cmd]()
