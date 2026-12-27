# Installation de la base locale et des fixtures

- **Date** : 2026-12-27 20:14
- **Branche** : preprod

## Agents intervenus

| Agent | Niveau | Rôle / résultat |
|-------|--------|-----------------|
| session principale | opus | migrations, fixtures, création de `.env.local`, vérification, rédaction de la fiche |

**Échecs et reprises** : pages publiques en erreur 500 après les fixtures (`APP_SECRET` vide, `.env.local` absent sur ce poste) ; corrigé.

## Fichier(s) modifié(s)

- `.env.local` — créé (non versionné, `APP_SECRET` aléatoire propre au poste)
- `.claude/MEMORY.md` — modifié
- `documentation-dev/2026-12-27_20-14_Installation-base-locale-et-fixtures.md` — créé

## Résumé des changements

- Base de dev `app` (vide au départ) : 6 migrations appliquées, schéma synchronisé avec les entités.
- Fixtures chargées : 16 catégories, 52 produits, 91 images, 7 commandes, 7 comptes.
- Worker redémarré : il plantait en boucle, faute de tables.

## Raison

Installation du projet sur un nouveau poste, à la demande de l'utilisateur.

## Vérification

Sans objet pour `verificateur` (aucun code modifié). Contrôles faits : `doctrine:schema:validate` OK, pages publiques, image produit, connexion admin et `/admin` en 200, worker actif. Suite PHPUnit non lancée ; base `app_test` non migrée.

## Mémoire

`.claude/MEMORY.md` mis à jour (« Point de reprise »).

## Message de commit proposé

```
docs: fiche d'installation de la base locale et des fixtures
```
