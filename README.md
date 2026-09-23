# site_vitrine — refonte Symfony de Voyage POC

Reprise complète du projet PHP procédural en Symfony 7, à fonctionnalités et
mise en forme identiques. Seules les 7 pages demandées existent :
Accueil, Simulateur rapide, Simulateur complet, Login, Logout,
Dashboard admin, Dashboard user (+ la page d'inscription, indispensable
au parcours "je m'inscris pour finaliser ma simulation" déjà présent
dans le projet d'origine).

> 📄 Cahier des charges du projet : [`docs/cahier-des-charges.docx`](docs/cahier-des-charges.docx).

## Installation

```bash
composer install
cp .env .env.local   # puis adapter DATABASE_URL
php bin/console doctrine:migrations:migrate
symfony server:start   # ou pointer un vhost Apache/Nginx sur public/
```

Créez un premier compte admin depuis `/inscription` puis passez son
`role` à `admin` en base (aucune page d'admin des rôles n'existait dans
le projet d'origine, ce comportement est donc identique).

## Ce qui a changé (structurel, pas fonctionnel)

- **1 seul point d'entrée** `public/index.php`, routes déclarées dans
  `config/routes.yaml` (fini les fichiers `action/process-*.php` dupliqués).
- **Sécurité native Symfony** : authentification via `security.yaml`
  (`form_login`), hachage `password_hasher: auto`, contrôle d'accès par
  rôle (`access_control`) au lieu de vérifications `if` recopiées en
  haut de chaque fichier.
- **CSRF natif Symfony** (`csrf_token()` / `CsrfTokenManagerInterface`)
  à la place de `includes/csrf.php`.
- **Doctrine ORM** (`User`, `Simulation`) à la place de PDO + requêtes
  SQL à la main ; les mêmes colonnes que `install.sql` sont conservées.
- **Twig** avec un `base.html.twig` + composants `nav`/`footer` à la
  place des `include` PHP.
- **Échappement à l'affichage** (Twig auto-échappe) plutôt qu'à
  l'enregistrement (`htmlspecialchars` avant insertion en base) : plus
  sûr, et strictement équivalent côté utilisateur final.
- **Un CSS et un JS par page** (`public/css/*.css`, `public/js/*.js`),
  plus un `base.css` commun pour la nav/le footer/les boutons/les
  formulaires partagés par toutes les pages (évite de dupliquer 300
  lignes de reset/variables sur 7 pages).
- **Déconnexion après 15 min d'inactivité** reproduite à l'identique
  via `src/EventSubscriber/SessionIdleSubscriber.php` (équivalent de
  `includes/verif-session.php`).
- Le champ `role` (`user`/`admin`) est conservé tel quel et mappé vers
  les rôles Symfony (`ROLE_USER`/`ROLE_ADMIN`) par `User::getRoles()`.

## Sécurité

Vérifications de sécurité mises en œuvre dans le projet 

### Injection SQL
- Accès base de données **exclusivement via Doctrine ORM** (repositories +
  `QueryBuilder` avec `setParameter()`), aucune requête SQL manuelle
  concaténée nulle part dans le code.
- Les identifiants de route (`{id}` sur `/dashboard/simulation/{id}/supprimer`
  et `/dashboard-admin/simulation/{id}/statut`) sont contraints par une
  regex (`requirements: id: '\d+'`) dans `config/routes.yaml`.

### XSS (Cross-Site Scripting)
- Affichage exclusivement via **Twig, qui échappe par défaut** (`{{ }}`) :
  aucun `|raw` ni `{% autoescape false %}` dans les templates.
- Le filtre personnalisé `nl2br` (`src/Twig/AppExtension.php`) applique
  `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')` **avant** `nl2br()`, pour
  rester sûr même avec `is_safe: ['html']`.
- Les champs texte libres saisis par l'utilisateur (`attentes`,
  `besoins_specifiques`, `animaux`, `nom`) sont bornés en longueur côté
  serveur avant persistance (défense en profondeur, en plus de
  l'échappement à l'affichage).

### CSRF
- Token CSRF vérifié côté serveur sur **tous** les formulaires POST
  métier : inscription (`inscription`), simulateur rapide
  (`simulation_rapide`), simulateur complet (`simulation_complete`),
  suppression de simulation (`supprimer_simulation_{id}`), changement de
  statut admin (`changer_statut_{id}`). Les actions admin utilisent un
  `token_id` unique par ressource (incluant l'`id`), ce qui empêche de
  rejouer le token CSRF d'une simulation sur une autre.
- Le formulaire de connexion (`form_login`) utilise la protection CSRF
  native de Symfony Security (`enable_csrf: true`).

### Authentification / Autorisation
- Mots de passe hashés via `security.password_hashers: auto` (jamais de
  mot de passe en clair stocké — voir `User::eraseCredentials()`).
- Contrôle d'accès par rôle déclaré au niveau du firewall
  (`config/packages/security.yaml` → `access_control`), pas par des `if`
  recopiés dans chaque contrôleur : `/dashboard-admin` exige
  `ROLE_ADMIN`, `/dashboard` exige `ROLE_USER`.
- **Le rôle n'est jamais accepté depuis le formulaire d'inscription** :
  `RegistrationController` force `role = 'user'` en dur à la création du
  compte (protection contre l'auto-élévation de privilèges / mass
  assignment). Le passage en `admin` se fait uniquement en base.
- **Contrôle de propriété (anti-IDOR)** : `DashboardController::supprimer`
  vérifie que `$simulation->getUser() === $this->getUser()` avant toute
  suppression — un utilisateur ne peut pas agir sur les simulations d'un
  autre en modifiant l'`id` dans l'URL.
- Déconnexion automatique après 15 minutes d'inactivité
  (`src/EventSubscriber/SessionIdleSubscriber.php`), en plus du
  `gc_maxlifetime: 900` côté session Symfony.

### Upload de fichiers
Aucune fonctionnalité d'upload n'est implémentée à ce jour (seule une
image statique existe dans `public/images/`). Si une fonctionnalité
d'upload est ajoutée (ex : photo de profil), elle devra respecter : liste
blanche d'extensions, vérification du type MIME réel du contenu (pas de
l'en-tête envoyé par le client), renommage systématique du fichier, et
stockage isolé de sorte qu'un fichier uploadé ne puisse jamais être
exécuté comme script par le serveur.

### Points de durcissement identifiés (non corrigés à ce stade)
Ces points ne sont pas des failles actives mais des recommandations
complémentaires, à traiter selon les priorités du projet :
- Pas de limitation du nombre de tentatives de connexion (`login_throttling`
  non configuré dans `security.yaml`) → un compte peut être testé par force
  brute sans blocage.
- Aucun header de sécurité HTTP explicite (CSP, `X-Content-Type-Options`,
  `X-Frame-Options`, `Referrer-Policy`).
- Politique de mot de passe minimale (6 caractères, aucune exigence de
  complexité) dans `RegistrationController`.
- `APP_SECRET` du `.env` versionné est un placeholder
  (`change_me_generate_a_real_secret`) : à régénérer avec une vraie valeur
  aléatoire dans `.env.local` (non versionné) avant toute mise en
  production — cette clé signe notamment les tokens CSRF côté session.

### Fonctionnalités manquantes
- **Upload de documents/photos** par le membre dans la simulation
  détaillée (« Il peut envoyer des documents (photos, notes) à la
  gérante ») — non implémenté. **Point de vigilance sécurité** dès
  l'implémentation (cf. section Sécurité ci-dessus : extension + MIME +
  stockage hors webroot).
- **Case "Je veux être recontacté(e)" + email/téléphone** sur la
  simulation rapide anonyme, pour que la gérante puisse rappeler
  uniquement les personnes consentantes (exigence RGPD explicite du
  cahier des charges) — le formulaire actuel ne capte pas ces deux
  champs pour un visiteur anonyme.
- **Email de confirmation automatique** à la gérante et/ou à
  l'utilisateur — désactivé (code commenté dans
  `SimulateurController::traiterEtapeComplete`).

### Exigences légales/sécurité du cahier des charges non couvertes
- **Double authentification (2FA)** — exigée explicitement dans
  "Besoins légaux" du cahier des charges, non implémentée. C'est le
  point le plus structurant à statuer avec la cliente/le formateur (impact
  sur le parcours de connexion et sur `security.yaml`).
- Suppression de compte membre : à concevoir en cohérence RGPD (que
  deviennent ses simulations existantes ? anonymisation vs suppression en
  cascade).


