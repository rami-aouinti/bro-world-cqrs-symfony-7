# Configuration de la boutique

Le service est propriétaire de l’identité, des coordonnées, des palettes et
des logos présentés dans le shop. Blog fournit les pages éditoriales et
leurs liens. Les logos configurés ici sont visuels. Les moyens réellement
disponibles relèvent des services de paiement et de livraison.

## Démarrage

Depuis la racine du dépôt, après le démarrage de la plateforme et avec
`.env.microservices` déjà créé :

```bash
./scripts/platform-configuration-up.sh
```

Ouvrir `http://localhost:5173/admin/configuration` avec un compte Keycloak
doté du rôle `platform.admin`. Enregistrer un brouillon, contrôler son
aperçu, puis publier. Le shop consulte la configuration publiée au démarrage
et la rafraîchit périodiquement. Son cache HTTP est de 30 secondes.

La migration importe les réglages et la version de la ligne MySQL existante.
Si des coordonnées sont encore renseignées uniquement dans l’ancien footer
Blog, les reporter une fois dans Configuration avant publication. Les pages
et les liens Blog restent disponibles.

## Contrat HTTP

| Méthode et route derrière Kong | Effet |
| --- | --- |
| `GET /api/configuration/public/shop` | Projection publiée. `If-None-Match` permet une réponse `304`. |
| `GET /api/configuration/admin/shop` | Dernière révision, avec `publishedVersion`. |
| `PUT /api/configuration/admin/shop/draft` | Enregistre `{version, settings}` comme brouillon. |
| `POST /api/configuration/admin/shop/publish` | Publie le dernier brouillon avec `{version}`. |
| `GET /api/configuration/admin/shop/history?before=42` | Jusqu’à 30 événements précédant la version indiquée. Omettre le paramètre pour commencer par le plus récent. |
| `POST /api/configuration/admin/shop/history/42/restore` | Publie le contenu de la révision 42 en enregistrant une nouvelle révision. Le corps `{version}` contient la dernière version connue par l’admin. |
| `PUT /api/configuration/admin/shop` | Contrat historique. Publie directement `{version, settings}`. |

Les mutations renvoient `409` si la version fournie a changé. Recharger
l’état admin et vérifier les modifications avant de recommencer.

## Modèle de données

`ShopConfiguration` reconstruit l’état à partir de
`shop_configuration_events`. Chaque événement conserve son type, sa version,
son auteur, son horodatage et le document de réglages correspondant.
La restauration référence en plus la révision d’origine.

La commande prend un verrou sur la ligne de projection et vérifie la version.
L’ajout de l’événement et l’actualisation de la projection publiée partagent
la même transaction MySQL. Un brouillon ajoute seulement un événement.
Les lectures publiques interrogent uniquement la projection
`shop_configuration`. La CI valide la séparation du brouillon, la détection
des conflits et la reconstruction de l’état publié par rejeu.

```bash
php services/configuration-service/tests/configuration-domain.php
```
