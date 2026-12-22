#!/usr/bin/env python3
"""PostToolUse hook: run phpcbf, then phpcs (errors only) on an edited PHP source file."""

import json
import os
import subprocess
import sys

from workspace import find_template

data = json.load(sys.stdin)
path = data.get("tool_input", {}).get("file_path", "")
root = os.environ.get("CLAUDE_PROJECT_DIR") or os.getcwd()
components = os.path.join(root, "joomla_components") + os.sep

if not path.endswith(".php"):
    sys.exit(0)
path = os.path.realpath(path if os.path.isabs(path) else os.path.join(root, path))
if not path.startswith(components) or f"{os.sep}vendor{os.sep}" in path or f"{os.sep}dist{os.sep}" in path:
    sys.exit(0)
if not os.path.isfile(path):
    sys.exit(0)

template = find_template(root)
if template is None:
    sys.exit(0)

bin_dir = os.path.join(template, "src", "vendor", "bin")
standard = os.path.join(template, "phpcs.xml")
phpcbf = os.path.join(bin_dir, "phpcbf")
phpcs = os.path.join(bin_dir, "phpcs")

# Tools are missing after `composer install --no-dev` in the template: skip silently.
if not (os.access(phpcbf, os.X_OK) and os.access(phpcs, os.X_OK)):
    sys.exit(0)

common = ["-q", "--no-colors", f"--standard={standard}"]
subprocess.run([phpcbf, *common, path], capture_output=True, text=True)

result = subprocess.run([phpcs, *common, "-n", "--report=emacs", path], capture_output=True, text=True)
if result.returncode != 0 and result.stdout.strip():
    print(f"phpcs found errors that phpcbf could not fix:\n{result.stdout.strip()}", file=sys.stderr)
    sys.exit(2)
