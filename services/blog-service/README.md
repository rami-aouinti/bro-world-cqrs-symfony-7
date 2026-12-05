# Blog & CMS

Blog gère les pages éditoriales et les liens publics affichés dans le footer.
Les réglages de marque et de contact appartiennent au service Configuration.
Les routes historiques de réglage du footer restent disponibles pour les clients existants.

## Lancer le service

Depuis la racine du dépôt, avec la plateforme déjà démarrée et
`.env.microservices` créé :

```bash
./scripts/platform-blog-up.sh
```

Puis ouvrir [Admin → Blog & CMS](http://localhost:5173/admin/blog) avec un
compte Keycloak disposant de `platform.admin`.

## Cycle éditorial

1. Créer une page ou ouvrir une page existante.
2. Enregistrer et prévisualiser le brouillon. Une page déjà en ligne continue
   d’afficher le contenu de sa dernière publication.
3. Publier le brouillon après validation. Le slug est verrouillé dès la première
   publication pour éviter de casser les liens publics.
4. Dépublier pour retirer temporairement une page. Archiver pour la mettre de côté.
5. Restaurer une révision depuis l’historique. Elle devient un nouveau
   brouillon et passe par la publication normale.

La migration conserve les identifiants, slugs, versions, contenus et statuts
existants. Elle initialise le journal à partir de leur état actuel.
L’historique des modifications antérieures ne peut pas être reconstitué.

## API via Kong

| Route | Usage |
| --- | --- |
| `GET /api/blog/public/pages` | Liste des pages publiées. |
| `GET /api/blog/public/pages/{slug}` | Contenu public avec ETag et cache de 30 secondes. |
| `GET /api/blog/public/footer` | Liens publics et données historiques du footer. |
| `GET /api/blog/admin/pages?page=1&q=contact&status=published` | Recherche et pagination. Statuts possibles : `published`, `draft`, `archived`. |
| `POST /api/blog/admin/pages` | Crée une page. Le champ historique `published: true` permet la publication directe. |
| `PUT /api/blog/admin/pages/{id}` | Contrat historique. Remplace le contenu et applique le statut indiqué. |
| `PUT /api/blog/admin/pages/{id}/draft` | Enregistre le contenu et la version attendue sans modifier la publication courante. |
| `PUT /api/blog/admin/pages/{id}/publish` | Publie le brouillon. Corps : `{version}`. |
| `PUT /api/blog/admin/pages/{id}/unpublish` | Retire la page de la boutique. Corps : `{version}`. |
| `DELETE /api/blog/admin/pages/{id}?version=3` | Archive la page. |
| `GET /api/blog/admin/pages/{id}/history?before=15` | Historique paginé, versions les plus récentes en premier. |
| `POST /api/blog/admin/pages/{id}/history/{revision}/restore` | Crée un brouillon à partir d’une ancienne révision. Corps : `{version}`. |

Les mutations renvoient `409` en cas de conflit de version ou de slug déjà
pris. Les slugs des pages archivées restent réservés.

## Persistance et vérification

Le journal `blog_page_events` contient des événements versionnés avec
l’auteur, l’horodatage et le document éditorial. L’agrégat `EditorialPage`
rejoue les événements pendant l’écriture. L’ajout de l’événement et la mise
à jour de `blog_pages` sont atomiques. La lecture publique interroge la
projection seulement.

```bash
php services/blog-service/tests/editorial-page.php
```

## Editorial review API

Optional review transitions use PUT /api/blog/admin/pages/{id}/review, /approve and /reject with a JSON body containing the current integer version. A pending or rejected review cannot be directly published. Saving a new draft resets the review; legacy direct publication remains supported for compatibility. All routes currently require platform.admin; distinct reviewer roles and mandatory review are not enabled. GET /api/blog/admin/pages/{id}/history/{revision} returns an individual snapshot for comparison. Admin list exposes editorial_state and supports review, approved and rejected filters. No migration is required because the existing event type column is VARCHAR(32).

## SEO and editorial UI

Drafts now carry seo_title (180 characters), seo_description (320 characters) and seo_noindex (boolean). Metadata is versioned in the event snapshot and projected from the live revision only. Run blog migrations before deploying the new service. The admin provides metadata editing, review actions and snapshot comparison. The shop updates metadata and canonical URL on client-side navigation; server-rendered SEO is not provided.

## Scheduled publication

PUT /api/blog/admin/pages/{id}/schedule accepts version and publish_at (ISO 8601 with offset); GET reads the job and DELETE ?version=N cancels it. Jobs are bound to an exact revision, stored in UTC, and marked stale instead of publishing a later draft. The command app:cms:publish-due processes up to 100 due jobs; run it every minute from a production scheduler or cron. The command does not run automatically without that deployment step. A row lock and transactional publication prevent duplicate events. Failed jobs remain pending for retry.

## AI Content Assistant

Disabled by default. Configure CMS_AI_PROVIDER=openai, CMS_AI_API_KEY and CMS_AI_MODEL in the deployment environment. Never commit the key. The server calls the Responses API with store=false and a maximum 1200 output tokens. Admin only; a best-effort per-user cache quota permits 10 requests/hour (not a distributed atomic spending cap). Content sent to a provider may be processed externally; do not send confidential or personal data. Output is plain text, reviewed and applied to a draft manually, never published automatically. Provider interface permits future Gemini/Ollama implementations; these are not currently supported. Image alt text uses a textual image description, not vision. Run php tests/content-assistant.php with PHP 8.4 and mbstring.
