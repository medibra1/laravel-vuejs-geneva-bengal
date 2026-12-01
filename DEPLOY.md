# Déploiement en production (hébergement Infomaniak)

Ce document couvre le passage de ce repo (Laravel 13 + Inertia/Vue SSR,
dockerisé en dev uniquement) vers un hébergement Infomaniak classique
PHP/Apache — sans Docker côté serveur. Écrit pour l'offre **Hébergement
Web (mutualisé)**, avec les différences notées quand l'offre **Cloud
Server** (VPS avec accès root) change la réponse.

Le `docker-compose.yml` et les workflows `backend.yml`/`frontend.yml`
restent inchangés par ce document : ils décrivent l'environnement de
dev/CI, pas la prod. Seul `.github/workflows/deploy.yml` (§6) touche
réellement au déploiement.

## 1. Variables d'environnement (`.env` en prod)

`.env.example` documente déjà toutes les clés ; voici la checklist de ce
qui **doit** être redéfini en prod (aucune valeur sensible listée ici,
juste les noms de clé et ce qu'elles doivent contenir) :

| Variable | À faire en prod |
|---|---|
| `APP_ENV` | `production` |
| `APP_DEBUG` | `false` — jamais `true`, fuite de stack traces/valeurs d'env aux visiteurs |
| `APP_KEY` | générée sur le serveur (`php artisan key:generate --force`), jamais copiée d'un autre environnement |
| `APP_URL` | domaine réel, schéma `https://` inclus — pilote toute URL générée (assets, media, sitemap, mails) |
| `DB_CONNECTION` / `DB_HOST` / `DB_PORT` / `DB_DATABASE` / `DB_USERNAME` / `DB_PASSWORD` | base MySQL fournie par Infomaniak (pas `sqlite`, valeur de dev) |
| `SESSION_DOMAIN` | host nu du domaine (ex. `genevabengals.ch`, sans schéma) — voir §5 |
| `SESSION_SECURE_COOKIE` | `true` (site servi en HTTPS) |
| `MAIL_MAILER` / `MAIL_HOST` / `MAIL_PORT` / `MAIL_USERNAME` / `MAIL_PASSWORD` / `MAIL_FROM_ADDRESS` | SMTP réel (Infomaniak Mail Hosting ou autre) — `MAIL_MAILER=log` (défaut dev) n'envoie jamais rien |
| `STRIPE_KEY` / `STRIPE_SECRET` / `STRIPE_WEBHOOK_SECRET` | clés **live** du compte Stripe réel du client, pas les clés de test — voir CLAUDE.md, un vrai compte Stripe vérifié est un prérequis produit distinct de ce déploiement technique |
| `SUPER_ADMIN_EMAIL` / `SUPER_ADMIN_PASSWORD` | lues une seule fois par `SuperAdminSeeder` au premier `migrate --seed` — changer le mot de passe ensuite depuis l'admin, ne pas garder cette valeur en tête |
| `INERTIA_SSR_ENABLED` / `INERTIA_SSR_URL` | voir §2 — dépend de comment le process SSR est exposé en prod |
| `CRON_SECRET` | voir §4 — protège l'endpoint qui remplace le cron classique sur l'hébergement mutualisé |
| `QUEUE_CONNECTION` | **`sync`** sur mutualisé (voir §2 — décision ferme, pas une option parmi d'autres) ; `database` seulement si un vrai worker tourne (Cloud Server) |

Point vérifié et **volontairement absent** de cette liste : **Sanctum**
(`laravel/sanctum` est une dépendance Composer héritée de Breeze, mais
n'est ni configuré — pas de `config/sanctum.php` publié, pas de
`config/cors.php` — ni utilisé nulle part dans `app/`/`bootstrap/app.php`,
voir grep fait pendant cet audit). L'app n'a que de l'auth par session
classique, aucune API stateful consommée en cross-domain. `SANCTUM_STATEFUL_DOMAINS`
n'a donc pas lieu d'être définie ; si un jour une vraie API SPA-token
apparaît, il faudra d'abord publier/câbler Sanctum avant que cette
variable ait un effet.

## 2. Process persistants (SSR, queue worker)

**Constat de l'audit** : rien n'était prévu pour la prod. `php artisan
inertia:start-ssr` (qui lance `node bootstrap/ssr/ssr.js`) n'est utilisé
qu'en dev via `docker-compose.yml` (service `ssr`, redémarré par Docker si
besoin) ; en prod classique PHP/Apache, rien ne garderait ce process actif
ni ne le relancerait après un crash ou un redémarrage serveur. Même
problème pour la queue : **les classes `app/Notifications/*` et le job
`ReconcileCheckouts` implémentent toutes `ShouldQueue`** — sans un
worker qui tourne, aucune notification (confirmation d'acompte, contact,
newsletter...) n'est jamais réellement envoyée, les jobs restent en base
dans la table `jobs` indéfiniment.

La bonne réponse dépend du palier d'hébergement, très différent d'un
Infomaniak à l'autre :

### Sur Hébergement Web mutualisé (le plus probable ici, pas d'accès root)

Confirmé par la documentation Infomaniak (aucun Supervisor/systemd
disponible sur ce palier) :

- **SSR** : Infomaniak propose un vrai support Node.js sur l'hébergement
  mutualisé — un "site Node.js" configurable depuis le Manager
  (méthode de déploiement "Custom" : point d'entrée, port, commande de
  build définis à la main), avec un dashboard démarrer/arrêter/redémarrer
  qui gère lui-même la persistance du process (pas du Supervisor, mais le
  même besoin couvert par l'outil du panel). Pointer ce site Node.js sur
  `bootstrap/ssr/ssr.js`, port = celui mis dans `INERTIA_SSR_URL`. Si ce
  n'est pas configuré, mettre `INERTIA_SSR_ENABLED=false` : la passerelle
  Inertia retombe alors sur du rendu client seul (voir le commentaire déjà
  présent dans `docker-compose.yml` sur ce comportement de fallback) — le
  site reste fonctionnel, juste sans le bénéfice SEO du SSR (voir Phase 8
  du projet, CLAUDE.md).
- **Queue** : pas de process daemon possible du tout sur ce palier.
  **Décision ferme (pas une option parmi d'autres)** : `QUEUE_CONNECTION=sync`
  en prod — chaque notification part immédiatement, dans la requête HTTP
  qui la déclenche (formulaire de contact, webhook Stripe...), sans
  worker à maintenir. `database` sans worker empilerait les jobs dans la
  table `jobs` sans jamais les traiter. Coût réel : la requête attend
  l'envoi SMTP avant de répondre — acceptable pour le volume d'un site
  vitrine d'élevage, pas un problème de débit. Le dev Docker garde
  `QUEUE_CONNECTION=database` (voir `docker-compose.yml`) : le container
  `queue` y fait réellement tourner un worker, donc rien à changer côté
  dev.
  - Conséquence directe sur `DepositPaymentProcessor::createFromPayment()`
    (voir CLAUDE.md) : en `sync`, l'envoi de
    `DepositConfirmedNotification`/`DepositPaidNotification` est
    synchrone dans la requête webhook Stripe — un échec SMTP n'est donc
    **pas** rejoué automatiquement par un worker. `deposits.confirmation_sent_at`/
    `confirmation_attempts` existent précisément pour ça : un `Deposit`
    payé dont la confirmation n'est jamais partie reste détectable et
    rattrapable (voir le job de rattrapage prévu séparément), plutôt que
    silencieusement perdu.
  - ⚠️ Piège à vérifier au premier test réel : `MAIL_FROM_ADDRESS` doit
    correspondre exactement au compte SMTP authentifié Infomaniak — sinon
    l'anti-spoofing rejette l'envoi, et sans le `Log::error` explicite de
    `createFromPayment()`, l'erreur disparaîtrait silencieusement dans le
    try/catch.

### Sur Cloud Server (VPS, accès root/SSH)

Là, Supervisor s'installe normalement. Config fournie :
[`deploy/supervisor/geneva-bengal.conf`](deploy/supervisor/geneva-bengal.conf)
— deux programmes, `geneva-bengal-ssr` (`node bootstrap/ssr/ssr.js`
directement, pas le wrapper `artisan inertia:start-ssr`) et
`geneva-bengal-queue` (`php artisan queue:work`, `--tries=3` plutôt que le
`--tries=1` du `docker-compose.yml` de dev — un blip SMTP/Stripe
transitoire ne doit pas faire perdre une notification en prod). Ajuster
les chemins/utilisateur système en tête de fichier avant `supervisorctl
reread && supervisorctl update`. Dans ce cas `QUEUE_CONNECTION=database`
peut être gardé tel quel (pas besoin de `sync`).

## 3. Certificat SSL (validation ACME)

**Constat de l'audit** : pas de `.htaccess` à la racine du repo (normal —
Laravel n'en a jamais eu besoin, le document root pointe directement sur
`public/`, comme le confirme le guide officiel d'installation Laravel
d'Infomaniak : "pointer le dossier cible vers le sous-dossier `public`").
Le seul `.htaccess` pertinent est `public/.htaccess`, celui généré par
défaut par Laravel — ses règles de réécriture ont déjà chacune une
condition `RewriteCond %{REQUEST_FILENAME} !-f` : un fichier qui existe
réellement sur disque (donc un vrai fichier de challenge ACME déposé par
Infomaniak sous `public/.well-known/acme-challenge/`) n'était donc déjà
**pas** intercepté en pratique.

Corrigé quand même par une règle explicite (`^\.well-known/acme-challenge/
- [L]`, tout en haut, avant les autres) plutôt que de compter sur cette
condition implicite : plus robuste si une règle future (redirection HTTPS
forcée, etc.) est ajoutée dans ce fichier sans y repenser, et lisible
immédiatement pour qui relit ce `.htaccess` sans avoir à dérouler la
logique `!-f` de chaque règle en dessous.


## 4. Tâche planifiée (job de réconciliation Stripe)

`routes/console.php` : `Schedule::job(new ReconcileCheckouts)->everyFifteenMinutes();`
— syntaxe Laravel 11+ (pas de `app/Console/Kernel.php` dans ce repo, ce
projet est en Laravel 13). Le déclenchement lui-même est déjà correct,
rien à changer côté code — mais **rien n'exécute jamais ce planificateur**
sans une tâche externe qui appelle `schedule:run` régulièrement, et
comment faire ça diffère radicalement entre les deux paliers Infomaniak :

### Sur Cloud Server (VPS, crontab réel)

Le classique :
```
* * * * * cd /var/www/geneva-bengal && php artisan schedule:run >> /dev/null 2>&1
```

### Sur Hébergement Web mutualisé — pas de vrai crontab

Vérifié précisément (documentation Infomaniak) : le "Planificateur de
tâches" de ce palier n'exécute **pas** une commande shell, il appelle une
**URL en HTTP** à intervalle choisi, avec un minimum de **15 minutes**
(contre 1 minute sur Cloud Server). Impossible donc d'y coller directement
`php artisan schedule:run` en ligne de commande.

Solution retenue : une route dédiée qui déclenche `schedule:run` **et**
`queue:work --stop-when-empty --max-time=50` en interne (le mutualisé ne
permet pas non plus de laisser un worker de queue tourner en démon, voir
§2 — cette route sert donc aussi de traitement de queue périodique),
protégée par un jeton (sinon n'importe qui trouvant l'URL pourrait forcer
l'exécution des tâches planifiées ou vider la queue à volonté) —
[`routes/web.php`](routes/web.php), `GET /cron/run?token=...`,
comparaison en `hash_equals()` contre `config('app.cron_secret')` (lu
depuis `CRON_SECRET` en `.env`, voir §1). À configurer dans le
Planificateur de tâches Infomaniak :
```
https://<domaine>/cron/run?token=<CRON_SECRET>
```
Intervalle 15 minutes, aligné sur la grille de l'heure (`:00`, `:15`,
`:30`, `:45` — pas un décalage arbitraire type `:05`/`:20`) : `daily()`
s'exécute par défaut à minuit pile, qui tombe justement sur cette grille —
un décalage la manquerait le jour même (elle ne rattrape pas, la
prochaine fenêtre due est le lendemain).

Si l'offre Infomaniak permet en plus de protéger l'URL par mot de passe
au niveau du Planificateur lui-même (vu dans leur documentation), l'activer
en plus du jeton applicatif — défense en profondeur, pas une redondance
inutile : le mot de passe Infomaniak protège contre la découverte de
l'URL, le jeton applicatif reste valable même si ce mot de passe fuit
autrement.

### Ce que fait chaque appel à `/cron/run`

| Tâche | Fréquence réelle | Rôle |
|---|---|---|
| `schedule:run` + `queue:work --stop-when-empty` | chaque appel | tâches planifiées dues + emails en attente |
| `ReconcileCheckouts` | chaque appel | rattrape un webhook Stripe manqué |
| `activitylog:clean --force` | 1×/30 jours (`Cache::add()`) | purge du journal d'activité > 365 jours |
| `disposable:update` | 1×/7 jours (`Cache::add()`) | met à jour la liste des domaines email jetables (écrite dans `storage/framework/disposable_domains.json`, doit rester accessible en écriture) ; une source injoignable est journalisée sans faire échouer l'appel, la liste précédente (ou celle fournie avec le package) reste utilisée |
| `model:prune` (`NewsletterSubscriber`) | 1×/jour (`Cache::add()`) | supprime les inscriptions newsletter jamais confirmées après 30 jours (double opt-in) |

Les tâches à fréquence réduite sont gardées par `Cache::add()` parce que le
Planificateur Infomaniak ne garantit pas de tomber sur le créneau exact de
`schedule:run` (voir plus haut) ; elles restent aussi déclarées dans
`routes/console.php` pour un environnement avec un vrai crontab.

## 5. Domaine : de `dev.genevabengals.ch` au domaine final

**Vérifié par grep sur tout `app/`, `config/`, `routes/`,
`resources/js/`** : aucun domaine n'est codé en dur dans le code applicatif
(le seul résultat est un commentaire dans `resources/js/Pages/Public/Page.vue`
qui *mentionne* `genevabengals.ch` à titre d'exemple, pas une valeur
utilisée). Tout ce qui génère une URL — assets Vite, medialibrary
(`config/filesystems.php`, disque `public`), sitemap (`SitemapController`
utilise la façade `URL`), liens de partage sociaux — dérive de `APP_URL`
au runtime, pas d'une constante. Seule exception, hors périmètre de ce
document : `docker-compose.yml` a `MAIL_FROM_ADDRESS: no-reply@genevabengals.ch`
en dur, mais c'est un fichier de dev, explicitement non touché ici.

Donc : passer de `dev.genevabengals.ch` au domaine final ne demande **que**
des changements de `.env`, aucun changement de code :

- `APP_URL` → `https://<domaine final>`
- `SESSION_DOMAIN` → host nu du domaine final (ex. `genevabengals.ch`, sans
  `https://` ni chemin) — doit correspondre exactement au domaine servi,
  sinon le navigateur refuse silencieusement le cookie de session (symptôme
  classique : login admin qui semble réussir puis relogue aussitôt).
- `SANCTUM_STATEFUL_DOMAINS` : **non applicable**, voir §1 — Sanctum n'est
  pas câblé dans cette app, rien à définir ici tant que ça reste vrai.

### Anciennes URLs du site Angular (redirections 301)

Le site précédent (SPA Angular) avait d'autres URLs. Elles sont redirigées
en 301 vers leur équivalent `/fr/...` par
`App\Http\Controllers\Public\LegacyRedirectController` (routes dans
`routes/web.php`, tests dans `tests/Feature/Public/LegacyRedirectsTest.php`).
Liste relevée dans la table de routes du bundle Angular de production :

| Ancienne URL | Nouvelle URL |
|---|---|
| `/chaton-bengal-a-vendre` | `/fr/chatons-disponibles` |
| `/chaton-bengal-a-vendre/chaton-bengal-{couleur}` | `/fr/chatons-disponibles/couleur/{couleur}` (liste complète si couleur inconnue) |
| `/chaton/{ancien-slug}/{nom}` | `/fr/chatons-disponibles/{slug}`, trouvé par l'ancien slug puis par le nom (liste si le chat n'existe plus) |
| `/galleries` | `/fr/galerie` |
| `/paiement` | `/fr/chatons-disponibles` |
| `/newsletter/(dés)abonnement-newsletter` | `/fr` |

`www.` → domaine nu est géré dans `public/.htaccess`. Côté Manager
Infomaniak : ajouter `www.genevabengals.ch` comme alias du site (avec
certificat SSL), et activer la redirection HTTP → HTTPS.

Après la bascule, dans Google Search Console : soumettre
`https://genevabengals.ch/sitemap.xml` et surveiller les erreurs 404
pendant quelques semaines.

Après changement, invalider les caches de config sur le serveur
(`php artisan config:clear` puis `config:cache`, voir §6) — `APP_URL`/
`SESSION_DOMAIN` sont lus depuis un cache compilé une fois
`config:cache` exécuté, un `.env` modifié seul ne suffit pas à les faire
prendre effet immédiatement.

## 6. Script de déploiement

### Déploiement continu (`.github/workflows/deploy.yml`)

Un push sur `main` déclenche toujours `Backend`/`Frontend` (voir
[`backend.yml`](.github/workflows/backend.yml)/
[`frontend.yml`](.github/workflows/frontend.yml)) — feedback rapide sur
chaque commit — mais ne déploie plus rien en prod. Le déploiement ne se
déclenche que sur le **push d'un tag de version** (`push: tags: ["v*"]`),
ou manuellement depuis l'onglet Actions (`workflow_dispatch`). Pour
publier une release :

```
git tag v1.4.0
git push origin v1.4.0
```

`workflow_dispatch` reste disponible comme filet manuel depuis l'onglet
Actions de GitHub (choisir le workflow "Deploy" → "Run workflow") si un
déploiement est nécessaire sans passer par un tag.

Une fois déclenché, le workflow build le projet côté CI (`composer install
--no-dev`, `npm ci && npm run build`) puis synchronise le résultat vers le
serveur par `rsync` en SSH, avant de lancer `migrate --force` + `db:seed
--force` + `storage:link` + les caches config/routes/vues directement sur
le serveur par SSH. `db:seed --force` est sans danger à rejouer à chaque
déploiement : chaque seeder de `DatabaseSeeder::run()` (rôles, super_admin,
couleurs, pages CMS/FAQ, réglages du site, galerie hero/tuiles sociales de
la home) est idempotent (`firstOrCreate`/upsert par une clé stable) —
c'est ce qui évite d'avoir à se connecter en SSH à la main à chaque fois
qu'un seeder change ou qu'un nouveau est ajouté.

⚠️ **Ne passe pas par `deploy.sh` ci-dessous** — logique dupliquée, pas
`deploy.sh` appelé à distance. Différences assumées à connaître : pas de
mode maintenance (`artisan down`/`up`) autour de `migrate --force`, et pas
de redémarrage du process SSR après déploiement (§2 — à refaire à la main
depuis le Manager Infomaniak, ou via `supervisorctl` sur Cloud Server,
après chaque déploiement CI tant que ce workflow n'y touche pas). Si
`deploy.sh` change, penser à reporter tout changement pertinent ici aussi
(les deux mécanismes coexistent, pas un remplacement de l'un par l'autre).

Secrets GitHub Actions requis (Settings → Secrets and variables →
Actions), aucun documenté avant l'ajout de ce workflow :

| Secret | Contenu |
|---|---|
| `INFOMANIAK_SSH_KEY` | clé privée SSH (format `id_ed25519`, sans passphrase — un `workflow_run` ne peut pas la saisir de façon interactive) autorisée sur le compte SSH du Manager Infomaniak |
| `INFOMANIAK_HOST` | hôte SSH (ex. fourni par le Manager Infomaniak à la création de l'accès SSH) |
| `INFOMANIAK_USER` | utilisateur SSH |
| `INFOMANIAK_PATH` | chemin absolu du projet sur le serveur (celui pointé par le document root `public/`, voir §3) |

### Script manuel (`deploy.sh`)

[`deploy.sh`](deploy.sh) — à exécuter **sur le serveur**, en SSH, depuis
la racine du projet (l'accès SSH est disponible sur l'offre Hébergement
Web mutualisé d'Infomaniak, créé depuis la section FTP/SSH du Manager ;
c'est ce qui permet de lancer `composer`/`npm`/`artisan` du tout).
Mécanisme de déploiement alternatif — plus complet que le workflow CD
ci-dessus (mode maintenance, tentative de redémarrage SSR), à préférer
pour un déploiement surveillé à la main :

```
ssh <user>@<host>
cd /chemin/vers/le/projet
./deploy.sh
```

Étapes, dans l'ordre : `git pull --ff-only`, `composer install --no-dev
--optimize-autoloader`, `npm ci && npm run build` (le script `build` de
`package.json` fait déjà `vue-tsc && vite build && vite build --ssr` — un
seul appel construit le bundle client **et** le bundle SSR), mode
maintenance (`artisan down`/`up` autour de la migration, pour ne jamais
servir de requête au milieu d'un schéma à moitié migré), `migrate
--force`, `db:seed --force` (idempotent, voir §6 ci-dessus),
`storage:link` (idempotent), cache config/routes/vues, puis
redémarrage du process SSR — `supervisorctl restart` si disponible (Cloud
Server), sinon message rappelant de redémarrer le site Node.js depuis le
Manager Infomaniak (mutualisé, voir §2).

Prérequis explicitement **hors du script** (jamais générés/écrits par
lui) : `.env` déjà présent sur le serveur avec les vraies valeurs de prod
(§1) — le script s'arrête tout de suite s'il ne le trouve pas, plutôt que
de continuer avec un `.env.example` copié par erreur.

Non couvert par ce script, à faire une seule fois lors du tout premier
déploiement (pas à chaque déploiement suivant) : création de la base
MySQL et de son utilisateur dans le Manager Infomaniak,
`php artisan key:generate --force`, configuration du site Node.js pour le
SSR (§2) et du Planificateur de tâches pour `/cron/run` (§4).
