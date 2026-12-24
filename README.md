# Training Sessions

Bloc Gutenberg qui affiche les prochaines sessions de formation et permet de s'y inscrire en ligne. Un menu « Sessions » gère les sessions et les inscriptions dans l'administration.

- Deux variantes : liste et cartes
- Réglages dans l'éditeur : format, nombre de sessions, durée, inscription, niveau de titre, message d'absence
- Formulaire d'inscription dans une fenêtre, places limitées, e-mails de confirmation et de notification
- Lien externe possible à la place du formulaire
- Liste des inscriptions par session, données incluses dans les outils de confidentialité de WordPress
- Couleurs et arrondis repris du `theme.json`
- Responsive, utilisable au clavier, un seul petit script sans dépendance
- Textes en anglais dans le code, traduction française incluse

Il s'agit d'une démonstration : les sessions d'exemple sont fictives.

## Installation

Copier `plugin` dans `wp-content/plugins/training-sessions`, puis activer l'extension. Le dossier `theme` est facultatif : il fournit seulement des design tokens.

WordPress 6.7 et PHP 8.1 au minimum.

## Structure

| Dossier | Rôle |
| --- | --- |
| `plugin/inc` | Sessions, inscriptions, formulaire et administration |
| `plugin/src/session-list` | Source du bloc |
| `plugin/build` | Bloc compilé, versionné pour installer l'extension sans étape de build |
| `theme` | Thème minimal avec les design tokens |
| `tests` | Tests PHPUnit |
| `playground` | Démo WordPress Playground |

`render.php` produit le HTML du site et de l'aperçu dans l'éditeur : un seul gabarit à maintenir. `view.js` ouvre le formulaire et l'envoie à une route REST, qui vérifie chaque donnée côté serveur.

Mettre une inscription à la corbeille libère la place. Les e-mails passent par `wp_mail()` : prévoir un envoi SMTP en production.

## Développement

Node.js 24.18 ou plus, Composer, PHP 8.3 et Docker sont nécessaires.

```bash
npm ci && composer install
npm run env start   # http://localhost:8888
npm start           # recompile à chaque modification
npm run build       # version de production
```

## Contrôles

```bash
npm run lint:js && npm run lint:css
composer lint       # standards de code WordPress
composer analyse    # PHPStan
composer test       # PHPUnit
```

Les tests demandent une base MySQL ou MariaDB vide nommée `wordpress_test`, effacée à chaque lancement. Les variables `DB_HOST`, `DB_USER` et `DB_PASSWORD` permettent d'adapter la connexion. GitHub Actions lance tous les contrôles à chaque envoi sur `main` et sur chaque pull request.

## Licence

GPL-2.0-or-later. Développé par [Amine Boukdeir](https://aminebk.com).
