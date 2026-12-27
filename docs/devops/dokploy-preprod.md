# Préproduction avec Dokploy : https://bruce.cf2m.tech

> Pour un serveur géré par Dokploy. Pour un VPS nu (Caddy, SSH), voir [`vps-preprod.md`](vps-preprod.md) : ne pas mélanger les deux, Caddy et Traefik se disputeraient les ports 80 et 443.

## 1. Ce qui est déployé

```
Internet ──443──> Traefik de Dokploy (TLS) ──dokploy-network──> bruce-web (nginx) ──> php (php-fpm)
                                                                                       ├── worker
                                                    réseau privé « back »              ├── database (MariaDB)
                                                                                       └── mailer (Mailpit)
```

| Fichier | Rôle |
|---|---|
| `dokploy/compose.yaml` | la stack ; domaine fixé à `bruce.cf2m.tech` (`DEFAULT_URI`, `TRUSTED_HOSTS`) |
| `dokploy/env.example` | liste des variables à saisir dans Dokploy |
| `docker/Dockerfile.prod` | images ; la cible `nginx-dokploy` est propre à cette stack |

**Ne pas déplacer `compose.yaml` à la racine.** Dokploy écrit les variables dans un `.env` à côté de ce fichier : à la racine, il remplacerait le `.env` de Symfony et les secrets finiraient dans les images.

## 2. Avant de commencer

- **DNS** : l'enregistrement A est bon et Traefik répond en 80 et 443 (vérifié le 2026-12-27). **Supprimer l'enregistrement AAAA de `bruce.cf2m.tech`** avant d'ouvrir le site, sauf si l'essai du §5 montre la vraie adresse IPv6 des visiteurs. Sinon ils risquent de partager tous la même adresse interne, donc les mêmes limites : 5 inscriptions en une heure bloqueraient toutes les suivantes.
- **CI verte** sur le commit déployé (activer GitHub Actions sur le dépôt `mikhawa/Instrument_TI_bruce` : aucune exécution au 2026-12-27).
- **Journaux d'accès de Traefik** (fonction « Requests » de Dokploy) : les laisser désactivés. Ils contiendraient les liens de réinitialisation de mot de passe, valables 1 h.
- Dokploy : une adresse email Let's Encrypt doit être renseignée dans les réglages du serveur web, et le dépôt GitHub accessible (application GitHub ou clé de déploiement).
- Le code à déployer est poussé sur la branche `preprod`.

## 3. Créer le service

1. Dans un projet Dokploy : **Create Service → Compose**, type **Docker Compose** (pas Stack).
2. Source : dépôt `mikhawa/Instrument_TI_bruce`, branche `preprod`, **Compose Path** `./dokploy/compose.yaml`.
3. Onglet **Environment** : coller les variables, avec des valeurs générées sur votre poste :

   ```bash
   echo "APP_SECRET=$(openssl rand -hex 32)"
   echo "MARIADB_PASSWORD=$(openssl rand -hex 24)"
   echo "MARIADB_ROOT_PASSWORD=$(openssl rand -hex 24)"
   echo "DEMO_PASSWORD=$(openssl rand -hex 12)"
   ```

   Les garder dans un gestionnaire de mots de passe. Les deux mots de passe MariaDB sont fixés à la création de la base : les modifier ensuite dans Dokploy ne change rien dans MariaDB et coupe l'accès de l'application.
4. Laisser **vides** les « Mounts » et la commande personnalisée : un montage Dokploy change le dossier de référence de Compose, et la construction échouerait.
5. Onglet **Domains** : hôte `bruce.cf2m.tech`, service `bruce-web`, port `80`, chemin `/`, **HTTPS activé**, certificat **Let's Encrypt**.
6. **Deploy**. Le service `migrate` applique les migrations puis s'arrête : son état « Exited (0) » est normal.

Tout changement de domaine ou de variable demande un nouveau déploiement.

## 4. Données : démo ou base vide

Les commandes se lancent sur le serveur (SSH, en root). `<app>` est le nom technique du service, visible dans Dokploy (« App Name ») :

```bash
cd /etc/dokploy/compose/<app>/code
alias dc='docker compose -p <app> --env-file dokploy/.env -f dokploy/compose.yaml'
```

**Avec les données de démo** (VIDE toute la base : seulement s'il n'y a rien à garder) :

```bash
dc --profile demo run --rm --build demo php bin/console doctrine:fixtures:load -n
docker image rm bruce-cf2m-preprod-demo
```

Comptes : `admin@instruments.test` et `client@instruments.test`, avec le mot de passe `DEMO_PASSWORD`.

**Sans données de démo** : s'inscrire sur le site, puis donner le rôle administrateur :

```bash
dc exec php php bin/console app:user:promote <email>
```

## 5. Vérifier

```bash
curl -sI http://bruce.cf2m.tech/ | head -3      # redirection vers https
curl -sI https://bruce.cf2m.tech/fr             # 200 et Strict-Transport-Security
dc ps -a                                        # bruce-web, php et database « healthy », worker « Up »
dc logs --tail 50 worker
```

Dans le navigateur : connexion, page produit avec images, panier, commande, paiement factice, puis `/admin`.

**Adresse IP des visiteurs** : `dc logs bruce-web` doit montrer en début de ligne l'IP publique du visiteur, en IPv4 **et en IPv6**. Si c'est une adresse privée (`172.x`, `10.x`), tous ces visiteurs partagent les mêmes limites de tentatives (connexion, inscription). Dans ce cas, garder l'enregistrement AAAA supprimé (§2).

## 6. Emails

Aucun email ne sort du serveur. Pour lire ceux que Mailpit a capturés :

```bash
ssh -L 8025:127.0.0.1:18025 <utilisateur>@bruce.cf2m.tech    # puis http://localhost:8025
```

Si le port 18025 est déjà pris sur le serveur, définir `MAILPIT_PORT`.

## 7. Stripe en mode test (facultatif)

Dans Stripe (mode test), déclarer `https://bruce.cf2m.tech/webhook/stripe` pour `checkout.session.completed` et `checkout.session.expired`. Dans Dokploy, ajouter `APP_PAYMENT_GATEWAY=stripe`, `STRIPE_SECRET_KEY` (`sk_test_…`) et `STRIPE_WEBHOOK_SECRET` (`whsec_…`), puis redéployer.

## 8. Mises à jour et sauvegardes

- Pousser sur `preprod`, attendre la CI, puis **Deploy**. Garder le déploiement **manuel** : le fichier Compose vient du dépôt, donc un push automatique donnerait l'équivalent d'un accès root au serveur partagé. Pour l'automatiser, protéger d'abord la branche `preprod` (PR et CI obligatoires, pas de force-push). Les migrations passent toutes seules et **ne sont pas précédées d'une sauvegarde**.
- Sauvegarder avant toute mise à jour qui contient une migration :

  ```bash
  dc exec -T database sh -c 'MYSQL_PWD="$MARIADB_PASSWORD" exec mariadb-dump -uapp --single-transaction app' | gzip > ~/bruce-$(date +%F_%H%M).sql.gz
  ```

- Les images envoyées sont dans le volume `uploads`, à sauvegarder à part.
- Ne pas cocher la suppression des volumes en supprimant le service dans Dokploy : elle efface la base et les images.
- Journal d'audit du back-office : `dc exec php cat var/log/admin_prod.log` (volume `logs`, conservé entre les déploiements).
- Mémoire, processeur et journaux de chaque conteneur sont limités dans `dokploy/compose.yaml`. Un conteneur « OOMKilled » a dépassé sa limite.
- Les sessions sont perdues à chaque déploiement : les visiteurs doivent se reconnecter.

## 9. Réserves acceptées

- Les autres conteneurs de `dokploy-network` peuvent joindre `bruce-web` et falsifier l'adresse IP du visiteur : acceptable tant que les projets voisins sont de confiance.
- Le site est public, sans mot de passe HTTP ; il demande seulement à ne pas être indexé (`X-Robots-Tag`).
- Le paiement factice est actif par défaut : c'est voulu pour la démonstration.

## 10. Dépannage

| Symptôme | Cause probable |
|---|---|
| `404 page not found` en texte brut | Traefik ne connaît pas le domaine : onglet Domains (service `bruce-web`, port 80), puis redéployer |
| Erreur 400 | hôte différent de `bruce.cf2m.tech` (`TRUSTED_HOSTS`) |
| Certificat invalide | email Let's Encrypt absent, ou port 80 fermé ; voir les journaux de Traefik |
| Connexion impossible, sans message | site ouvert en `http://` : le cookie de session n'est émis qu'en HTTPS |
| `migrate` en échec, `Access denied` | mot de passe MariaDB modifié après la création du volume |
| `… manquant dans les variables Dokploy` | variable absente de l'onglet Environment |
