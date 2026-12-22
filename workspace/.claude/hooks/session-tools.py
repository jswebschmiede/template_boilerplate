#!/usr/bin/env python3
"""SessionStart hook: warn when PHP dev tools or an extension's node_modules are missing."""

import json
import os
import sys

from workspace import find_template

root = os.environ.get("CLAUDE_PROJECT_DIR") or os.getcwd()
components = os.path.join(root, "joomla_components")
template = find_template(root)
name = os.path.basename(template) if template else ""
bin_dir = os.path.join(template, "src", "vendor", "bin") if template else ""

problems = []

missing_bins = [b for b in ("phpcs", "phpcbf") if template and not os.access(os.path.join(bin_dir, b), os.X_OK)]
if missing_bins:
    problems.append(
        f"PHP dev tools missing in joomla_components/{name}/src/vendor/bin ({', '.join(missing_bins)}), "
        f"probably after `composer install --no-dev`. The php-lint hook is skipping "
        f"every PHP edit until you run `composer install` in joomla_components/{name}."
    )

if os.path.isdir(components):
    no_modules = sorted(
        entry
        for entry in os.listdir(components)
        if os.path.isfile(os.path.join(components, entry, "package.json"))
        and not os.path.isdir(os.path.join(components, entry, "node_modules"))
    )
    if no_modules:
        problems.append(
            f"No node_modules in: {', '.join(no_modules)}. Run `pnpm install` there before `pnpm dev`."
        )

if not problems:
    sys.exit(0)

text = "\n".join(f"- {p}" for p in problems)
print(
    json.dumps(
        {
            "systemMessage": f"Dev setup incomplete:\n{text}",
            "hookSpecificOutput": {
                "hookEventName": "SessionStart",
                "additionalContext": f"Dev setup incomplete:\n{text}\n"
                "Tell the user before relying on linting or builds for the affected extensions.",
            },
        }
    )
)
