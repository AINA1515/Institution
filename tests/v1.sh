#!/usr/bin/env bash
set -eu

BASE_URL="${BASE_URL:-http://localhost:8000/api/v1}"
OUTPUT_DIR="${V1_REFERENCE_DIR:-/tmp/v1_reference}"
mkdir -p "$OUTPUT_DIR"

# Les fichiers incluent les en-têtes HTTP et les corps des réponses.
# Les identifiants 1 et 999999 sont des exemples ; le premier peut ne pas exister.
curl -sS -i "$BASE_URL/commandes" \
    > "$OUTPUT_DIR/01_liste.txt"

curl -sS -i "$BASE_URL/commandes/1" \
    > "$OUTPUT_DIR/02_detail_exemple.txt"

curl -sS -i "$BASE_URL/commandes/999999" \
    > "$OUTPUT_DIR/03_detail_introuvable.txt"

# Personne invalide : l'API doit répondre 400 sans créer de réservation.
curl -sS -i -X POST "$BASE_URL/commandes" \
    -H 'Content-Type: application/json' \
    -d '{"personId":-1,"quantities":{"1":1}}' \
    > "$OUTPUT_DIR/04_post_validation.txt"

# Personne invalide : l'API doit répondre 400 sans modifier la réservation.
curl -sS -i -X PUT "$BASE_URL/commandes/1" \
    -H 'Content-Type: application/json' \
    -d '{"personId":-1,"quantities":{"1":1}}' \
    > "$OUTPUT_DIR/05_put_validation.txt"

# Identifiant absent : cette capture permet de vérifier le comportement DELETE.
curl -sS -i -X DELETE "$BASE_URL/commandes/999999" \
    > "$OUTPUT_DIR/06_delete_introuvable.txt"

curl -sS -i "$BASE_URL/inconnu" \
    > "$OUTPUT_DIR/07_route_inconnue.txt"

printf 'Réponses enregistrées dans %s\n' "$OUTPUT_DIR"
