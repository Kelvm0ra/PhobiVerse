#!/usr/bin/env python3
"""Regenerate vr_features.json from Boom's vr_features.generated.json.

Keeps this site's own group titles: the map group id -> title is derived from
the current vr_features.json (groups unknown to the site keep the generated
title). Offline developer tool; not meant to be served over the web.

Usage:
  python3 tools_sync_catalog.py [--source PATH] [--check]
  --check  write nothing; exit 1 if vr_features.json is out of date.
"""
import argparse
import json
import os
import sys

HERE = os.path.dirname(os.path.abspath(__file__))
TARGET = os.path.join(HERE, "vr_features.json")
DEFAULT_SOURCE = "/home/mathew/Boom/Docs/vr_features.generated.json"


def iter_groups(catalog):
    for phobia in catalog.get("phobias", []):
        for level in phobia.get("levels", []):
            for group in level.get("settings", []):
                yield group
    for group in catalog.get("globalSettings", []):
        yield group


def title_map(catalog):
    return {g["group"]: g["title"] for g in iter_groups(catalog)}


def render(source, titles):
    for group in iter_groups(source):
        if group["group"] in titles:
            group["title"] = titles[group["group"]]
    return json.dumps(source, indent=2, ensure_ascii=False) + "\n"


def main():
    ap = argparse.ArgumentParser()
    ap.add_argument("--source", default=DEFAULT_SOURCE)
    ap.add_argument("--check", action="store_true")
    args = ap.parse_args()

    with open(args.source, encoding="utf-8") as f:
        source = json.load(f)
    titles = {}
    if os.path.isfile(TARGET):
        with open(TARGET, encoding="utf-8") as f:
            titles = title_map(json.load(f))

    out = render(source, titles)
    current = None
    if os.path.isfile(TARGET):
        with open(TARGET, encoding="utf-8", newline="") as f:
            current = f.read()

    if args.check:
        if current == out:
            print("vr_features.json is up to date (hash %s)" % source.get("catalogHash"))
            return 0
        print("vr_features.json is OUT OF DATE vs %s" % args.source)
        return 1

    with open(TARGET, "w", encoding="utf-8", newline="") as f:
        f.write(out)
    print("wrote %s (hash %s)" % (TARGET, source.get("catalogHash")))
    return 0


if __name__ == "__main__":
    sys.exit(main())
