#!/usr/bin/env bash
set -euo pipefail
# Revisar previamente cada versión y aviso de seguridad en el proyecto oficial.
cd "$(dirname "$0")/.."
tmp=$(mktemp); trap 'rm -f "$tmp"' EXIT
while read -r name image; do
  docker pull "$image" >&2
  ref=$(docker image inspect --format '{{index .RepoDigests 0}}' "$image")
  [[ "$ref" =~ @sha256:[a-f0-9]{64}$ ]] || exit 1
  printf '%s=%s\n' "$name" "$ref" >> "$tmp"
done < scripts/imagenes.tsv
mv "$tmp" scripts/imagenes.lock
base=$(grep '^base=' scripts/imagenes.lock | cut -d= -f2-)
# Conserva la etiqueta para facilitar las actualizaciones de Dependabot.
base_tag=$(awk '$1=="base"{print $2}' scripts/imagenes.tsv)
python - "$base_tag@${base##*@}" <<'PY2'
from pathlib import Path
import sys
p=Path('servicio/Dockerfile'); lines=p.read_text().splitlines(); lines[0]='FROM '+sys.argv[1]; p.write_text('\n'.join(lines)+'\n')
PY2
