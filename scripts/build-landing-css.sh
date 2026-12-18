#!/usr/bin/env bash
# Builds public/assets/css/landing-tailwind.css (the home page's Tailwind CSS).
# The file is committed: the shared OVH host has no Node.js.
set -euo pipefail
cd "$(dirname "$0")/.."
npx --yes tailwindcss@3.4.17 \
    -c tailwind.landing.config.js \
    -i resources/css/landing-tailwind.css \
    -o public/assets/css/landing-tailwind.css \
    --minify
