# le générateur de fake news d'extrême-droite

## Dépendances

- php >= 8
- SQlite3

## Mettre à jour la base de données SQLite depuis le Google Sheet

```sh
php utils/import_data.php
```

## Tester une structure de phrase

Naviguer sur `/test.php` (ou `/test.php?sentence_id=12` pour une ligne précise du Google Sheet).

## Importer l'ancien fichier JSON des projets générés dans la base de données SQLite

```sh
php utils/import_generated.php
```