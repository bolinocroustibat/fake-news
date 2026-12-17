# le générateur de fake news d'extrême-droite

## Dépendances

- php >= 8
- SQlite3

## Bases de données

- `db/content.sqlite3` : le contenu (personnes, structures de phrases, listes de mots). Versionnée dans git : on la modifie en local (par exemple avec [DB Browser for SQLite](https://sqlitebrowser.org/)), on commite, et le déploiement la met en ligne. En production, elle est seulement lue.
- `db/generated.sqlite3` : les rumeurs générées. Elle n'existe que sur le serveur (ignorée par git), et elle est créée automatiquement si elle n'existe pas.

### Ajouter une personne

1. Ajouter la photo (470×314) dans `photos/`, et son crédit dans `photos/CREDITS.md`
2. Ajouter une ligne dans la table `PERSONNE` de `db/content.sqlite3` : `name`, `picture` (nom du fichier photo), `hashtag`, `gender` (`m` ou `f`)
3. Commiter les deux ensemble

### Ajouter une liste de mots

Créer la table (mêmes colonnes que les autres listes : `id`, `col0`…) et ajouter son nom dans la table `table_names` : son nom peut alors être utilisé comme code dans les structures de la table `phrases`.

### Accords au féminin

Les mots qui se rapportent à la personne visée (`SELF`) portent leur accord, dans les structures de phrases comme dans les listes de mots :

- `·e` quand le féminin ajoute simplement un « e » : `aperçu·e sur la plage`, `atteint·e du SIDA`
- `{masculin|féminin}` pour toutes les autres formes : `comment {il|elle} profite de`, `{un ancien nazi|une ancienne nazie}`

Ils s'accordent toujours avec `SELF`, jamais avec un autre personnage (« Le fils de `SELF` amateur de… » reste au masculin). La CI vérifie que les marqueurs sont bien formés.

### Accords avec les mots des listes

Une liste de mots peut avoir une colonne `agreement` (`m`, `f`, `mp` ou `fp`, `m` par défaut), comme `CORRUPTEUR`. Dans les structures de phrases, les marqueurs entre crochets s'accordent avec le dernier mot tiré d'une liste avant eux (jamais avec `SELF`) :

- `[singulier|pluriel]` : `CORRUPTEUR [balance|balancent]`
- `[m|f|mp|fp]` : `CORRUPTEUR peu [convaincu|convaincue|convaincus|convaincues]`

Le mot qui s'accorde doit donc venir après le mot de la liste.

## Tester une structure de phrase

Naviguer sur `/test.php` (ou `/test.php?sentence_id=12` pour une ligne précise de la table `phrases`).

## Importer l'ancien fichier JSON des projets générés dans la base de données SQLite

```sh
php utils/import_generated.php
```
