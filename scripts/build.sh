#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."
root="$PWD"
mkdir -p dist
stage=$(mktemp -d)
trap 'rm -rf "$stage"' EXIT
mkdir "$stage/xparser"
cp xparser.php LICENSE "$stage/xparser/"
cp -R includes "$stage/xparser/"
cp -R examples/xparser-sample "$stage/"
cp LICENSE "$stage/xparser-sample/"
rm -f dist/xparser.zip dist/xparser-sample.zip
(cd "$stage" && zip -qr "$root/dist/xparser.zip" xparser && zip -qr "$root/dist/xparser-sample.zip" xparser-sample)
