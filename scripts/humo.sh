#!/usr/bin/env bash
set -euo pipefail
url=${1:-http://127.0.0.1:8000}
: "${API_KEY:?Define API_KEY en la terminal}"
for i in $(seq 1 30); do curl -fsS "$url/health" >/dev/null && break; sleep 1; done
curl -fsS "$url/health"; echo
code=$(curl -sS -o /dev/null -w '%{http_code}' "$url/api/resumen")
echo "Sin clave: $code"; test "$code" = 401
curl -fsS -H "X-API-Key: $API_KEY" "$url/api/resumen"; echo
curl -fsS -H "X-API-Key: $API_KEY" "$url/api/productos?especie=perro&terminos=alimento&presupuesto_max=25"; echo
