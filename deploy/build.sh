#!/usr/bin/env bash
# ==============================================================================
# build.sh — Empaqueta el proyecto en un ZIP listo para subir a hosting
#            compartido (InfinityFree, Hostinger, etc.) vía "Upload & Unzip".
#
# Uso:   bash deploy/build.sh
# Salida: ./dist/domotica-electricidad.zip  (excluye .git, .env, *.log, deploy/)
# ==============================================================================
set -euo pipefail

# Ir a la raíz del proyecto (la carpeta que contiene este script/..)
SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
PROJECT_DIR="$(cd "$SCRIPT_DIR/.." && pwd)"
cd "$PROJECT_DIR"

DIST_DIR="$PROJECT_DIR/dist"
ZIP_NAME="domotica-electricidad.zip"
ZIP_PATH="$DIST_DIR/$ZIP_NAME"

mkdir -p "$DIST_DIR"
rm -f "$ZIP_PATH"

echo "[+] Empaquetando proyecto en $ZIP_PATH ..."
# zip -r recursivo, -x excluye archivos/carpetas (rutas relativas al dir actual)
zip -r "$ZIP_PATH" . \
    -x '.git/*' \
       '.git/*' \
       '.env' \
       '*.log' \
       '*.tmp' \
       '*.bak' \
       '*.swp' \
       '.DS_Store' \
       'deploy/build.sh' \
       'dist/*' \
    > /dev/null

echo "[+] Listo."
echo "    ZIP: $ZIP_PATH"
echo "    Tamaño: $(du -h "$ZIP_PATH" | cut -f1)"
echo ""
echo "Próximo paso: sube este ZIP al File Manager de InfinityFree y usa"
echo "             'Upload & Unzip' (en la barra lateral izquierda)."
