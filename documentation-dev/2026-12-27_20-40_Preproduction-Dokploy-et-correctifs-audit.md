# Préproduction Dokploy (bruce.cf2m.tech) et correctifs d'audit

- **Date** : 2026-12-27 20:40
- **Branche** : preprod

## Agents intervenus

| Agent | Niveau | Rôle / résultat |
|-------|--------|-----------------|
| session principale | opus | configuration Dokploy, documentation, correctifs, tests et répétition du déploiement (à la place de `devops` et `verificateur`) |
| auditeur-securite | opus | audit avant préproduction : 0 critique, 0 élevée, 3 moyennes (M1 à M3), 6 basses (B1 à B6) |

**Échecs et reprises** : premier volume de journaux non inscriptible (`var/log` absent de l'image), corrigé ; suite PHPUnit relancée sur une base en mémoire, le disque étant saturé.

## Fichier(s) modifié(s)

Déjà committés par l'utilisateur (`9337dd0`, `bc3b98b`), sauf la mémoire et cette fiche.

- `.dockerignore` — modifié
- `.github/workflows/ci.yml` — modifié
- `.gitignore` — modifié
- `config/packages/framework.yaml` — modifié
- `docker/Dockerfile.prod` — modifié
- `docker/nginx/prod.conf` — modifié
- `docker/php/prod-fpm.conf` — modifié
- `docs/architecture/decisions/0010-paiement-stripe-mode-test.md` — modifié
- `docs/devops/dokploy-preprod.md` — créé
- `docs/devops/vps-preprod.md` — modifié
- `dokploy/compose.yaml` — créé
- `dokploy/env.example` — créé
- `src/Payment/Stripe/StripeApi.php` — modifié
- `src/Payment/Stripe/StripePhpApi.php` — modifié
- `tests/Payment/Stripe/StripePhpApiHttpTest.php` — modifié
- `documentation-dev/2026-12-27_20-40_Preproduction-Dokploy-et-correctifs-audit.md` — créé
- `.claude/MEMORY.md` — modifié

## Résumé des changements

- Stack `dokploy/compose.yaml` : Traefik à la place de Caddy, migrations automatiques, ressources et journaux bornés (M2), volume pour le journal d'audit (B5).
- Cible `nginx-dokploy` : amont `bruce-php`, HSTS, `X-Robots-Tag` (B2).
- Cookie de session `__Host-instruments_session` en prod (B4) ; PHP-FPM limité à 6 processus.
- Stripe : clé d'idempotence `refund-{pi}-{n}` après n remboursements échoués ou annulés (B6), avec un test.
- nginx de prod : le journal d'accès était écrit deux fois, dont une avec le jeton de réinitialisation en clair ; corrigé (trouvé pendant la répétition).
- M1, M3, B1 et B3 : consignes ou réserves dans `docs/devops/dokploy-preprod.md`.

## Raison

Mise en ligne de la préproduction sur un serveur partagé géré par Dokploy.

## Vérification

Suite complète OK (1428 tests, 9758 assertions, 10 parts isolées, 49 s), PHPStan 0, CS-Fixer 0, linters et `composer audit` OK. Répétition locale derrière Traefik OK : migrations, fixtures, pages, images, connexion admin, jeton masqué, volume conservé. Non vérifié : le serveur réel, le certificat et l'IP des visiteurs.

## Mémoire

`.claude/MEMORY.md` mis à jour (« Point de reprise », « À faire »).

## Message de commit proposé

```
docs: fiche et mémoire de la préproduction Dokploy
```
