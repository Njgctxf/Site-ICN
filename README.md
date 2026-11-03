# Site ICN – Instrument de Christ pour les Nations

Site de l'église ICN (Bingerville), en ligne sur https://instrumentdechrist.org, avec un tableau de bord pour modifier le contenu sans toucher au code.

## Organisation

| Dossier / fichier | Rôle |
| --- | --- |
| `data/content.json` | Tout le contenu du site : textes, slides, événements, vidéos, images utilisées |
| `lib/render.php` | Génère les pages `.html` à partir de `content.json` |
| `build.php` | Régénère les pages en ligne de commande : `php build.php` |
| `admin/` | Tableau de bord (`/admin`) : connexion, formulaires, images, historique |
| `lib/admin.php` | Outils du tableau de bord (stockage, sécurité, formulaires) |
| `css/`, `js/` | Styles et animations du site |
| `img/p/` | Images du site (ajoutées aussi depuis le tableau de bord) |
| `router.php` | Uniquement pour tester en local avec le serveur PHP intégré |

Les pages `*.html` sont générées : ne les modifiez pas à la main, elles sont réécrites à chaque enregistrement depuis le tableau de bord.

## Tester en local

PHP 8.1 ou plus récent :

```bash
php -S localhost:5220 router.php
```

Puis ouvrir http://localhost:5220 (site) et http://localhost:5220/admin/ (tableau de bord).

## Première connexion au tableau de bord

`data/config.php` (identifiant + mot de passe chiffré) n'est pas dans le dépôt. Sans lui, le tableau de bord demande de créer les identifiants avec le code écrit dans `data/setup-code.txt`, généré à la première visite.

## Mise en ligne

Le site tourne sur un hébergement PHP classique (Hostinger). Envoyer tous les fichiers sauf `router.php`, et vérifier que les dossiers `data/` et `img/p/` sont modifiables par PHP. Les `.htaccess` bloquent l'accès aux données et redirigent les anciennes adresses WordPress.

Attention : le contenu en ligne peut avoir été modifié depuis le tableau de bord. Ne pas écraser `data/content.json` sur le serveur avec une version plus ancienne.
