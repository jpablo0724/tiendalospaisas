#!/usr/bin/env bash
# Despliega academia-php a Hostinger por SSH (host "lospaisas" de ~/.ssh/config).
# Uso: tools/deploy.sh archivo1 archivo2 ...   (rutas relativas a academia-php/, p. ej. public_html/editor.php app/views/editor.php)
# Antes de reemplazar guarda copia en ~/backup-deploy/<fecha>/. Nunca toca app/config.php ni app/storage.
set -euo pipefail
cd "$(dirname "$0")/.."
R=domains/academialospaisas.com; D=$(date +%Y%m%d-%H%M%S)
[ $# -gt 0 ] || { echo "Indica los archivos a subir"; exit 1; }
for f in "$@"; do
  case "$f" in app/config.php|app/storage/*) echo "Prohibido: $f"; exit 1;; esac
  [ -f "$f" ] || { echo "No existe: $f"; exit 1; }
  ssh -o BatchMode=yes lospaisas "mkdir -p ~/backup-deploy/$D/\$(dirname $f); [ -f $R/$f ] && cp -p $R/$f ~/backup-deploy/$D/$f || true"
  scp -q -o BatchMode=yes "$f" "lospaisas:$R/$f" && echo "subido: $f"
done
