#!/usr/bin/env bash
# Exit on error
set -o errexit

# Install Node dependencies
npm install

# Set Puppeteer cache to a persistent location
export PUPPETEER_CACHE_DIR=/opt/render/.cache/puppeteer
mkdir -p $PUPPETEER_CACHE_DIR

# Download Chrome for Puppeteer into the cache dir
npx puppeteer browsers install chrome

# Verify Chrome was downloaded
echo "Chrome binary location:"
find $PUPPETEER_CACHE_DIR -name "chrome" -type f 2>/dev/null || echo "WARNING: chrome binary not found!"
