# API REST — Commandes (réservations de livres)

Base URL locale : `http://localhost:8000`.

Les commandes de l’API correspondent aux réservations de livres de l’application. Pour créer ou modifier une réservation, le corps JSON utilise `personId` et `quantities`, une map d’identifiants de livres vers leurs quantités. Les montants et prix sont calculés à partir des données en base.

## 1. Liste des routes par version

### Version 1

| Verbe | Adresse | Description | Succès | Erreurs |
|---|---|---|---|---|
| GET | `/api/v1/commandes` | Lister les commandes | `200` | `500` |
| GET | `/api/v1/commandes/{id}` | Consulter une commande et ses lignes | `200` | `404` |
| POST | `/api/v1/commandes` | Créer une commande | `201` + en-tête `Location` | `400`, `500` |
| PUT | `/api/v1/commandes/{id}` | Remplacer les lignes d’une commande confirmée | `200` | `400`, `500` |
| DELETE | `/api/v1/commandes/{id}` | Supprimer une commande non livrée | `200` | `400`, `500` |

Les réponses v1 portent aussi les en-têtes `Deprecation: true`, `Sunset: Wed, 30 Jun 2027 23:59:59 GMT` et `Link: </api/v2>; rel="successor-version"`.

**Limites connues de la v1 :** la modification d’une commande inexistante est actuellement renvoyée comme `400`. La suppression d’un identifiant inexistant renvoie actuellement `200`, car le modèle ne signale pas l’absence de la réservation. Le `PUT` réussi renvoie actuellement `null` comme corps JSON.

### Version 2

| Verbe | Adresse | Description | Succès | Erreurs |
|---|---|---|---|---|
| GET | `/api/v2/commandes?page=1&limite=10&statut=confirmee` | Lister les commandes avec pagination et filtre facultatif par statut | `200` | `400`, `500` |
| GET | `/api/v2/commandes/{id}` | Consulter une commande et ses lignes | `200` | `404`, `500` |
| POST | `/api/v2/commandes` | Créer une commande | `201` + en-tête `Location` | `400`, `500` |
| PUT | `/api/v2/commandes/{id}` | Remplacer les lignes d’une commande confirmée | `200` | `400`, `404`, `500` |
| DELETE | `/api/v2/commandes/{id}` | Supprimer une commande non livrée | `204` sans corps | `400`, `404`, `500` |

Paramètres de liste : `page` (défaut `1`), `limite` (défaut `10`, maximum `100`) et `statut` (`brouillon`, `confirmee`, `retiree` ou `annulee`). La liste v2 renvoie une enveloppe `data` et des métadonnées `page`, `limite` et `total`. Le présentateur renomme la date en `date_commande` et représente le total sous la forme `{ "valeur": ..., "devise": "MGA" }`.

Les erreurs v2 incluent le détail champ par champ dans `champs`, par exemple :

```json
{
  "erreur": {
    "code": "VALIDATION",
    "message": "Les données de la commande sont invalides.",
    "champs": { "personne": "introuvable" }
  }
}
```

## 2. Exemples curl et réponses

Les réponses ci-dessous sont illustratives : les identifiants et les données dépendent de la base. Utilisez des identifiants existants. Les exemples de suppression ciblent une commande non livrée.

### Version 1

#### GET `/api/v1/commandes` — liste

```bash
curl -i http://localhost:8000/api/v1/commandes
```

```http
HTTP/1.1 200 OK
Content-Type: application/json

[{"id_reservation":12,"id_personne":1,"statut":"confirmee","total":30000,"date_reservation":"2026-12-15 10:00:00","date_limite_retrait":"2026-12-22","date_retrait":null,"motif_annulation":null,"nom":"Rabe","prenom":"Soa","email":"soa@example.test","nb_lignes":1}]
```

#### GET `/api/v1/commandes/{id}` — détail

```bash
curl -i http://localhost:8000/api/v1/commandes/12
```

```http
HTTP/1.1 200 OK
Content-Type: application/json

{"reservation":{"id_reservation":12,"id_personne":1,"statut":"confirmee","total":30000,"date_reservation":"2026-12-15 10:00:00","date_limite_retrait":"2026-12-22","date_retrait":null,"motif_annulation":null},"lines":[{"id_produit":1,"titre":"Livre exemple","auteur":"Auteur exemple","quantite":2,"prix_unitaire":15000}]}
```

#### POST `/api/v1/commandes` — création

```bash
curl -i -X POST http://localhost:8000/api/v1/commandes \
  -H 'Content-Type: application/json' \
  -d '{"personId":1,"quantities":{"1":2}}'
```

```http
HTTP/1.1 201 Created
Location: /api/v1/commandes/13
Content-Type: application/json

13
```

#### PUT `/api/v1/commandes/{id}` — modification

```bash
curl -i -X PUT http://localhost:8000/api/v1/commandes/12 \
  -H 'Content-Type: application/json' \
  -d '{"personId":1,"quantities":{"1":3}}'
```

```http
HTTP/1.1 200 OK
Content-Type: application/json

null
```

#### DELETE `/api/v1/commandes/{id}` — suppression

```bash
curl -i -X DELETE http://localhost:8000/api/v1/commandes/12
```

```http
HTTP/1.1 200 OK
Content-Type: application/json

{"message":"Commande supprimée"}
```

### Version 2

#### GET `/api/v2/commandes` — liste filtrée et paginée

```bash
curl -i 'http://localhost:8000/api/v2/commandes?page=1&limite=5&statut=confirmee'
```

```http
HTTP/1.1 200 OK
Content-Type: application/json

{"data":[{"id":12,"personne":{"id":1,"nom":"Rabe","prenom":"Soa","email":"soa@example.test"},"total":{"valeur":30000,"devise":"MGA"},"statut":"confirmee","date_commande":"2026-12-15 10:00:00","date_limite_retrait":"2026-12-22","date_retrait":null,"motif_annulation":null,"nb_lignes":1}],"meta":{"page":1,"limite":5,"total":1}}
```

#### GET `/api/v2/commandes/{id}` — détail

```bash
curl -i http://localhost:8000/api/v2/commandes/12
```

```http
HTTP/1.1 200 OK
Content-Type: application/json

{"data":{"id":12,"personne":{"id":1},"total":{"valeur":30000,"devise":"MGA"},"statut":"confirmee","date_commande":"2026-12-15 10:00:00","date_limite_retrait":"2026-12-22","date_retrait":null,"motif_annulation":null,"lignes":[{"id_produit":1,"titre":"Livre exemple","auteur":"Auteur exemple","quantite":2,"prix_unitaire":{"valeur":15000,"devise":"MGA"}}]}}
```

#### POST `/api/v2/commandes` — création

```bash
curl -i -X POST http://localhost:8000/api/v2/commandes \
  -H 'Content-Type: application/json' \
  -d '{"personId":1,"quantities":{"1":2}}'
```

```http
HTTP/1.1 201 Created
Location: /api/v2/commandes/13
Content-Type: application/json

{"data":{"id":13,"personne":{"id":1},"total":{"valeur":30000,"devise":"MGA"},"statut":"confirmee","date_commande":"2026-12-15 10:00:00","date_limite_retrait":"2026-12-22","date_retrait":null,"motif_annulation":null,"lignes":[{"id_produit":1,"titre":"Livre exemple","auteur":"Auteur exemple","quantite":2,"prix_unitaire":{"valeur":15000,"devise":"MGA"}}]}}
```

#### PUT `/api/v2/commandes/{id}` — modification

```bash
curl -i -X PUT http://localhost:8000/api/v2/commandes/12 \
  -H 'Content-Type: application/json' \
  -d '{"personId":1,"quantities":{"1":3}}'
```

```http
HTTP/1.1 200 OK
Content-Type: application/json

{"data":{"id":12,"personne":{"id":1},"total":{"valeur":45000,"devise":"MGA"},"statut":"confirmee","date_commande":"2026-12-15 10:00:00","date_limite_retrait":"2026-12-22","date_retrait":null,"motif_annulation":null,"lignes":[{"id_produit":1,"titre":"Livre exemple","auteur":"Auteur exemple","quantite":3,"prix_unitaire":{"valeur":15000,"devise":"MGA"}}]}}
```

#### DELETE `/api/v2/commandes/{id}` — suppression

```bash
curl -i -X DELETE http://localhost:8000/api/v2/commandes/12
```

```http
HTTP/1.1 204 No Content
```

## 3. Différences entre v1 et v2

| Élément | v1 | v2 | Impact pour le client |
|---|---|---|---|
| Enveloppe de la liste | Tableau JSON directement | Objet `{ "data": [...], "meta": {...} }` | Lire la liste dans `data` et les informations de pagination dans `meta`. |
| Date de réservation | `date_reservation` | `date_commande` | Adapter le nom de propriété utilisé. |
| Total | Nombre, par exemple `30000` | Objet `{ "valeur": 30000, "devise": "MGA" }` | Lire le montant dans `total.valeur` et la monnaie dans `total.devise`. |
| Pagination | Aucune | Paramètres `page` et `limite`, avec métadonnées | Demander une page à la fois et lire `meta`. |
| Filtre de statut | Aucun | Paramètre facultatif `statut` | Ajouter `statut=confirmee` ou un autre statut autorisé si nécessaire. |
| Format d’erreur | `{ "erreur": "message" }` | `{ "erreur": { "code": ..., "message": ..., "champs": {...} } }` | Lire le code, le message et les détails champ par champ. |

## 4. Calendrier de dépréciation

- **15 décembre 2026** : la v1 est marquée comme dépréciée (`Deprecation: true`).
- **30 juin 2027 à 23:59:59 UTC** : date de retrait annoncée dans l’en-tête `Sunset`.
- L’en-tête `Link: </api/v2>; rel="successor-version"` indique la version de remplacement.

## 5. Conseil de migration v1 vers v2

1. Remplacez `/api/v1` par `/api/v2` dans les adresses.
2. Adaptez le code pour lire `data`, `meta`, `date_commande` et le total sous `total.valeur` / `total.devise`.
3. Traitez les erreurs à partir de `erreur.code`, `erreur.message` et `erreur.champs`.
4. Testez le client avec les réponses v2 avant la date de retrait de la v1.
