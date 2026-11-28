#!/usr/bin/env bash
# Gera o zip do plugin para instalar no WordPress.
set -euo pipefail

AQUI="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
SAIDA="$AQUI/../../artifacts"
NOME="savitri-seo"
ZIP="$SAIDA/$NOME.zip"

VERSAO=$(grep -m1 "^ \* Version:" "$AQUI/savitri-seo.php" | sed 's/.*Version:[[:space:]]*//' | tr -d '[:space:]')
echo "Empacotando $NOME $VERSAO"

mkdir -p "$SAIDA"
rm -f "$ZIP"

TMP=$(mktemp -d)
trap 'rm -rf "$TMP"' EXIT

mkdir -p "$TMP/$NOME"

# O que vai no zip: só o que roda no site.
cp "$AQUI/savitri-seo.php" "$TMP/$NOME/"
cp "$AQUI/readme.txt" "$TMP/$NOME/" 2>/dev/null || true
cp -r "$AQUI/includes" "$TMP/$NOME/"
cp -r "$AQUI/assets" "$TMP/$NOME/"

cd "$TMP"
zip -qr "$ZIP" "$NOME"

echo "Pronto: $ZIP"
unzip -l "$ZIP" | tail -1
