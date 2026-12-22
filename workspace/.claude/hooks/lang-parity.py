#!/usr/bin/env python3
"""PostToolUse hook: check that an edited language .ini has the same keys in en-GB and de-DE."""

import json
import os
import re
import sys

LANGS = ("en-GB", "de-DE")
KEY = re.compile(r"^\s*([A-Z0-9_]+)\s*=")

data = json.load(sys.stdin)
path = data.get("tool_input", {}).get("file_path", "")
root = os.environ.get("CLAUDE_PROJECT_DIR") or os.getcwd()
path = os.path.realpath(path if os.path.isabs(path) else os.path.join(root, path))

if not path.endswith(".ini") or not path.startswith(os.path.join(root, "joomla_components") + os.sep):
    sys.exit(0)
if f"{os.sep}dist{os.sep}" in path:
    sys.exit(0)

lang_dir = os.path.dirname(path)
lang = os.path.basename(lang_dir)
if lang not in LANGS:
    sys.exit(0)


def keys(file):
    """Return the set of language keys in an .ini file, or None if it does not exist."""
    if not os.path.isfile(file):
        return None
    with open(file, encoding="utf-8") as fh:
        return {m.group(1) for line in fh if (m := KEY.match(line))}


name = os.path.basename(path)
base = os.path.dirname(lang_dir)
found = {code: keys(os.path.join(base, code, name)) for code in LANGS}

problems = []
for code, other in ((LANGS[0], LANGS[1]), (LANGS[1], LANGS[0])):
    if found[other] is None:
        problems.append(f"{other}/{name} does not exist")
    elif found[code] is not None:
        missing = sorted(found[code] - found[other])
        if missing:
            problems.append(f"missing in {other}/{name}: {', '.join(missing)}")

if problems:
    print("Language key parity:\n" + "\n".join(f"- {p}" for p in problems), file=sys.stderr)
    sys.exit(2)
