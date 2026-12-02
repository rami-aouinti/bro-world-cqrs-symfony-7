#!/bin/sh
set -eu
cd "$(dirname "$0")/.."
npm install --save-dev --save-exact --strict-peer-deps storybook@8.6.19 @storybook/react-vite@8.6.19
