#!/bin/bash
# Gera docs/blueprint/index.html (PT) e docs/blueprint/en/index.html (EN) a partir desta pasta
cd "$(dirname "$0")" && python3 -I tools/build.py "$PWD" "$PWD/.."
