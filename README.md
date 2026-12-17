# Le Mur Escalade, thème WordPress

Thème du site de l'association d'escalade FSGT Le Mur.

## Stack

| Élément | Choix |
|---------|-------|
| PHP | 8.4+, modules PSR-4 (namespace `Lemur\`) |
| Build | Vite + PostCSS |
| JavaScript | Vanilla JS + Alpine.js 3 |
| Champs | Carbon Fields (Composer) |
| Éditeur | Gutenberg désactivé |

## Installation

Prérequis : PHP 8.4+, Node.js 22.12+, Composer 2, WordPress 6.

```bash
cd wp-content/themes/lemur
composer install
npm ci
npm run build
```

| Commande | Rôle |
|----------|------|
| `npm run dev` | serveur Vite avec rechargement à chaud |
| `npm run build` | tokens de design puis build de production dans `dist/` |
| `npm run preview` | prévisualisation du build |

## Structure

```
lemur/
├── modules/      Modules PHP : Core, Fields, CustomPostTypes, MemberArea (OAuth2 Galette),
│                 Club (créneaux), SEO, Security, Admin…
├── includes/     Helpers
├── templates/    Gabarits : pages, singles, archives, auth, parts
├── src/          Sources CSS, JS et tokens de design
├── assets/       Fichiers statiques servis tels quels
├── public/       Copié dans dist/ au build
├── dist/         Build Vite (non versionné)
├── functions.php Point d'entrée du thème
└── style.css     Métadonnées WordPress
```

## Conventions

- PHP : préfixe `lemur_` pour les fonctions, classes en PSR-4.
- CSS : BEM, custom properties, mobile-first.

## Licence

Thème développé pour l'association Le Mur Escalade (FSGT).
