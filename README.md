# site_vitrine — refonte Symfony de Voyage POC

Reprise complète du projet PHP procédural en Symfony 7, à fonctionnalités et
mise en forme identiques. Seules les 7 pages demandées existent :
Accueil, Simulateur rapide, Simulateur complet, Login, Logout,
Dashboard admin, Dashboard user (+ la page d'inscription, indispensable
au parcours "je m'inscris pour finaliser ma simulation" déjà présent
dans le projet d'origine).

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

## Point d'attention

Le fichier **`simulateur-complet.php` (le formulaire de l'étape 2) ne
m'a pas été transmis** dans les fichiers envoyés — seul son
traitement (`process-final.php`) l'était. J'ai donc reconstruit
`templates/simulateur/complet.html.twig` à partir des champs attendus
par `process-final.php` et des classes CSS déjà prévues pour ce
formulaire dans `style.css` (`groupe-section`, `groupe-checkbox`,
`groupe-section-sensible`, etc.). Si votre formulaire d'origine avait
une disposition différente, envoyez-le-moi et je réaligne le template
à l'identique.

Les fichiers vides du projet d'origine (`header.php`, `footer.php`,
`auth-required.php`, `contact.php`, `edit-propos.php`, `edit-accueil.php`,
`membres.php`, `process-contact.php`) n'ont pas été repris : ils
n'étaient pas utilisés et ne font pas partie des 7 pages demandées.
`mail.php` (envoi de confirmation) était déjà commenté/désactivé dans
le code d'origine ; il reste absent ici pour la même raison — dites-moi
si vous voulez que je le réactive.
