#!/usr/bin/env python3
import re
from pathlib import Path

text = "".join(p.read_text() for p in Path("resources/js").rglob("*.jsx"))
names = sorted(set(re.findall(r'<Icon[^>]*name=["\']([a-z0-9_]+)["\']', text))
)
print("count", len(names))
print("names", ",".join(names))
