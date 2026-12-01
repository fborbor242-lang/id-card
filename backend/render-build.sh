#!/usr/bin/env bash
# Exit on error
set -o errexit

# Install Node dependencies
npm install

# Download Chrome into project-relative .cache/puppeteer (defined in .puppeteerrc.cjs)
npx puppeteer browsers install chrome

# Verify Chrome was downloaded
echo "=== Chrome binary location ==="
find .cache/puppeteer -name "chrome" -type f 2>/dev/null || echo "WARNING: chrome binary not found!"
