"""Shared helpers for the workspace hooks."""

import glob
import os


def find_template(root):
    """Return the folder of the first template in joomla_components/, or None."""
    manifests = sorted(glob.glob(os.path.join(root, "joomla_components", "*", "src", "templateDetails.xml")))
    return os.path.dirname(os.path.dirname(manifests[0])) if manifests else None
