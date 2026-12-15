# Suivi — TP Webservices REST avec versions

**Binôme** : ………………………………………………
**Classe / promotion** : ………………………………………………
**Dépôt Git** : ………………………………………………

> Remplissez ce fichier au fil du TP, après chaque partie. Il sera récupéré en fin de séance.
> Statuts possibles : `À faire` · `En cours` · `Fait` · `Bloqué`

---

## 1. Avancement

| Partie | Intitulé | Statut | Temps passé (min) | Commit (hash court) |
|--------|----------|--------|-------------------|---------------------|
| 0 | Préparation | À faire | | |
| 1 | Isoler le modèle | À faire | | |
| 2 | Première route API v1 | À faire | | |
| 3 | Codes HTTP et erreurs JSON | À faire | | |
| 4 | POST, PUT, DELETE | À faire | | |
| 5 | Validation et format d'erreur v1 | À faire | | |
| 6 | Pourquoi versionner (exercice) | À faire | | |
| 7 | Version 2 | À faire | | |
| 8 | Dépréciation de la v1 | À faire | | |
| 9 | Documentation | À faire | | |
| 10 | Facultatif | À faire | | |

---

## 2. Preuves de fonctionnement

Collez, pour chaque partie terminée, la commande `curl` utilisée et les premières lignes de la réponse (code de statut compris).

### Partie 2 — `GET /api/v1/commandes`

```
(commande + réponse)
```

### Partie 3 — 404 JSON

```
(commande + réponse)
```

### Partie 4 — POST / PUT / DELETE

```
(commandes + codes de statut obtenus)
```

### Partie 5 — Validation (400)

```
(commande + réponse)
```

### Partie 7 — Liste v2 avec pagination et filtre

```
(commande + réponse)
```

### Partie 8 — En-têtes de dépréciation sur la v1

```
(commande + en-têtes reçus)
```

---

## 3. Exercice de la partie 6 : classement des changements

| # | Changement | Compatible ou cassant | Justification (1 phrase) |
|---|------------|-----------------------|--------------------------|
| 1 | Ajouter le champ `email` | Compatible | Les anciens clients peuvent ignorer le nouveau champ et continuer à lire ceux qu'ils utilisent déjà. |
| 2 | Renommer `date_cmd` en `date_commande` | Cassant | Les clients qui lisent `date_cmd` doivent modifier leur code pour utiliser `date_commande`. |
| 3 | Passer `montant` à un objet `{valeur, devise}` | Cassant | Les clients qui traitent `montant` comme une valeur numérique doivent adapter leur code pour lire `montant.valeur` et `montant.devise`. |
| 4 | Ajouter le paramètre facultatif `?statut=` | Compatible | Les anciens clients peuvent continuer à utiliser l'URL sans filtre, puisque le paramètre reste facultatif. |
| 5 | Entourer la liste d'un objet `{ "data": [...] }` | Cassant | Les anciens clients qui attendent directement une liste doivent modifier leur code pour lire le tableau dans `data`. |
| 6 | Renvoyer 404 au lieu d'une liste vide | Cassant | Les clients qui traitent `404` comme une ressource inexistante peuvent afficher une erreur alors que l'URL est valide et que la liste est simplement vide. |

---

## 4. Questions de réflexion

**Partie 2 — Que renvoie l'API quand la table est vide ? Est-ce du JSON valide ?**

Elle renvoie une liste vide `[]` avec le statut HTTP `200`. Oui, c'est du JSON valide : une liste sans élément est représentée par un tableau JSON vide.

**Partie 7 — Pourquoi n'est-il pas nécessaire de dupliquer le SQL entre la v1 et la v2 ?**

La v1 et la v2 utilisent toutes les deux `ReservationModel` pour lire et modifier les réservations. Le SQL et les règles d'accès aux données restent donc dans le modèle ; chaque version adapte seulement les paramètres et la présentation JSON.

**Partie 7 — Où modifier le code si une nouvelle règle de validation apparaît ? Combien de fichiers sont concernés ?**

Il faut modifier `ReservationModel::valider()` dans `app/Models/School/ReservationModel.php`. Comme les chemins de création et de modification du formulaire web et des API réutilisent ce modèle, la règle commune est à changer dans un seul fichier.

**Partie 7 — Quel changement du cahier aurait pu être ajouté à la v1 sans la casser ? Pourquoi ne l'a-t-on pas fait ?**

Le filtre facultatif `?statut=` aurait pu être ajouté à la v1 sans casser les anciens clients, car l'URL sans filtre aurait continué à fonctionner. Nous l'avons réservé à la v2 pour garder le contrat de la v1 stable et regrouper les nouvelles évolutions dans la nouvelle version.

---

## 5. Test de non-régression de la v1

| Appel testé | Réponse identique avant/après la v2 ? (oui/non) | Si non, correction apportée |
|-------------|-----------------------------------------------|-----------------------------|
| Liste | | |
| Un élément | | |
| Élément inexistant (404) | | |
| Création | | |
| Validation (400) | | |
| Suppression | | |

---

## 6. Difficultés rencontrées

| Partie | Difficulté | Solution trouvée (ou question restée ouverte) |
|--------|------------|-----------------------------------------------|
| | | |
| | | |
| | | |

---

## 7. Usage de l'IA

L'IA est autorisée. Notez chaque usage significatif.

| Partie | Outil utilisé | Demande formulée (résumé) | Réponse utilisée telle quelle, adaptée ou rejetée ? | Vérification faite (test, lecture, curl) |
|--------|---------------|---------------------------|------------------------------------------------------|-------------------------------------------|
| | | | | |
| | | | | |
| | | | | |

Question : citez une proposition de l'IA que vous avez dû corriger, et expliquez l'erreur.

…

---

## 8. Répartition du travail dans le binôme

| Membre | Parties principalement réalisées | Parties relues ou testées pour l'autre |
|--------|----------------------------------|----------------------------------------|
| | | |
| | | |

---

## 9. Bilan

**Trois notions retenues :**

1. …
2. …
3. …

**Une chose à améliorer dans votre API si vous aviez deux heures de plus :**

…


