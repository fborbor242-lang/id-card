#!/usr/bin/env bash
# Exit on error
set -o errexit

# Install Node dependencies
npm install

# Ensure Puppeteer cache directory exists
PUPPETEER_CACHE_DIR=/opt/render/.cache/puppeteer
mkdir -p $PUPPETEER_CACHE_DIR

# Download Chrome for Puppeteer
npx puppeteer browsers install chrome

# Cache Chrome binary between deploys
if [[ ! -d $PUPPETEER_CACHE_DIR/chrome ]]; then
  echo "...Copying Puppeteer cache from build cache"
  cp -R /opt/render/project/src/backend/.cache/puppeteer/chrome/ $PUPPETEER_CACHE_DIR/
else
  echo "...Storing Puppeteer cache in build cache"
  mkdir -p /opt/render/project/src/backend/.cache/puppeteer/
  cp -R $PUPPETEER_CACHE_DIR/chrome /opt/render/project/src/backend/.cache/puppeteer/
fi
