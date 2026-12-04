#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."
export MSYS_NO_PATHCONV=1
getref(){ local ref; ref=$(grep "^$1=" scripts/imagenes.lock | cut -d= -f2-); [[ "$ref" =~ ^[a-zA-Z0-9./:_-]+@sha256:[a-f0-9]{64}$ ]] || return 1; printf '%s' "$ref"; }
case "${1:-}" in
  secretos) docker run --rm -e GIT_CONFIG_COUNT=1 -e GIT_CONFIG_KEY_0=safe.directory -e GIT_CONFIG_VALUE_0=/repo -v "$PWD:/repo:ro" "$(getref gitleaks)" git /repo --redact ;;
  sast) docker run --rm -v "$PWD:/src:ro" "$(getref semgrep)" semgrep scan --config p/owasp-top-ten --error --metrics=off --jobs 1 --timeout 30 --max-memory 2048 --strict --exclude='sistema/smartpet-theme/chunk-7IXB4OZO.js' --exclude='sistema/smartpet-theme-original/chunk-7IXB4OZO.js' /src ;;
  sca) docker run --rm -v "$PWD:/repo:ro" "$(getref trivy)" fs --scanners vuln,misconfig --severity HIGH,CRITICAL --ignore-unfixed --exit-code 1 /repo ;;
  politicas) docker run --rm -w /project -v "$PWD:/project:ro" "$(getref conftest)" test servicio/Dockerfile --policy policy/docker; docker run --rm -w /project -v "$PWD:/project:ro" "$(getref conftest)" test k8s --policy policy/k8s ;;
  imagen) docker run --rm -v "$PWD:/work:ro" "$(getref trivy)" image --input /work/sistema-api.tar --severity HIGH,CRITICAL --ignore-unfixed --exit-code 1 ;;
  sbom) docker run --rm -v "$PWD:/work:ro" "$(getref trivy)" image --input /work/sistema-api.tar --format cyclonedx > sbom.cdx.json ;;
  previo) docker run --rm -v "$PWD:/repo:ro" "$(getref gitleaks)" dir /repo --redact ;;
  *) echo 'Usa previo, secretos, sast, sca, politicas, imagen o sbom'; exit 2 ;;
esac
