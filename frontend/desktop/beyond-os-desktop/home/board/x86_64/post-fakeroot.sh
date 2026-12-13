#!/bin/sh
# Rootfs ownership is applied while Buildroot runs under fakeroot.
set -eu
target=$(realpath "$1")
[ "$target" != / ] || exit 1
chown -R 1000:1000 "$target/home/home"
