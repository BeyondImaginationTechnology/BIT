#!/bin/sh
# Exercise the read-only update path with a local curl fixture.
set -eu
root=$(CDPATH= cd -- "$(dirname "$0")/.." && pwd)
work=$(mktemp -d)
trap 'rm -rf "$work"' EXIT

cat > "$work/curl" <<'EOF'
#!/bin/sh
previous=
for argument do
  if [ "$previous" = -o ]; then
    cp "$BIT_TEST_MANIFEST" "$argument"
    exit
  fi
  previous=$argument
done
exit 1
EOF
chmod 0755 "$work/curl"

write_manifest() {
  cat > "$work/manifest.json" <<EOF
{"version":"$1","rootfs_url":"$2","rootfs_sha256":"$3","kernel_url":"https://example.test/bzImage","kernel_sha256":"$3"}
EOF
}
digest=aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa
write_manifest 9.9.9 https://example.test/rootfs.tar.gz "$digest"
BIT_TEST_MANIFEST="$work/manifest.json" PATH="$work:$PATH" \
  sh "$root/overlay/usr/bin/beyond-update" --check > "$work/result"
grep -q 'Update available' "$work/result"

write_manifest '$(id)' https://example.test/rootfs.tar.gz "$digest"
if BIT_TEST_MANIFEST="$work/manifest.json" PATH="$work:$PATH" \
   sh "$root/overlay/usr/bin/beyond-update" --check >/dev/null 2>&1; then
  echo "invalid version was accepted" >&2
  exit 1
fi

write_manifest 9.9.9 https://example.test/rootfs.tar.gz invalid
if BIT_TEST_MANIFEST="$work/manifest.json" PATH="$work:$PATH" \
   sh "$root/overlay/usr/bin/beyond-update" --check >/dev/null 2>&1; then
  echo "invalid digest was accepted" >&2
  exit 1
fi

write_manifest 9.9.9 http://example.test/rootfs.tar.gz "$digest"
if BIT_TEST_MANIFEST="$work/manifest.json" PATH="$work:$PATH" \
   sh "$root/overlay/usr/bin/beyond-update" --check >/dev/null 2>&1; then
  echo "non-HTTPS URL was accepted" >&2
  exit 1
fi
echo "PASS: updater check accepts valid metadata and rejects unsafe metadata"
