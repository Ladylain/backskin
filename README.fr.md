# BackSkin — thèmes backend pour October CMS

*[English version](README.md)*

BackSkin apporte au back-office d'October CMS ce que les thèmes CMS apportent au site : des **thèmes backend installables et interchangeables**. Chaque site d'une installation multisite peut porter son propre thème, et chaque thème peut donner un affichage complètement différent du back-office standard.

Un thème BackSkin **habille** October ; il ne le remplace pas. Navigation, formulaires, listes, widgets, barre d'outils, permissions et réglages restent ceux d'October : tous vos plugins continuent de fonctionner sous chaque thème.

## Fonctionnalités

* **26 thèmes**, en clair et en sombre, chacun dans son plugin : Azure et Ink sont gratuits, les 24 autres sont payants, sur la Marketplace October. Essayez-les tous dans la [démo en ligne](https://demo.backskin.digitalsky.fr/).
* **Un thème par site** : chaque site du back-office porte son thème, choisi dans *Paramètres → Thèmes backend* ou dans *Paramètres → Sites*.
* **Couleurs personnalisables par site** : modifier les couleurs qu'expose un thème (accent, barre latérale, texte…) sans toucher au code, avec un aperçu immédiat.
* **Modes clair, sombre et automatique**, selon les réglages *Image de marque et apparence* d'October et le choix de chaque utilisateur.
* **Recherche de pages (Ctrl K)** partagée par les thèmes, que les autres plugins peuvent enrichir.
* **Jamais bloqué** : un thème qui provoque une erreur est mis de côté automatiquement et le back-office standard s'affiche ; `BACKSKIN_SAFE_MODE=true` dans le `.env` force le back-office standard.
* **Outils pour les auteurs de thèmes** : `backskin:create`, `backskin:validate`, `backskin:list` et un guide complet.
* Interface en **français et en anglais**.

## Prérequis

* October CMS 4.x
* PHP 8.1 ou plus

## Installation

BackSkin est une bibliothèque Composer (`lucaspalomba/backskin`), pas un plugin : chaque plugin de thème la requiert, donc installer un thème installe BackSkin. Commencez par un des thèmes gratuits, depuis la marketplace d'October ou avec Composer :

```bash
composer require lucaspalomba/azureskin-plugin
php artisan october:migrate
```

Les choix de thème et les couleurs sont gardés dans l'enregistrement de réglages de BackSkin : la bibliothèque n'ajoute ni table ni colonne.

## Choisir un thème

1. Ouvrir **Paramètres → Thèmes backend**.
2. Choisir un thème pour chaque site, puis enregistrer. Le thème s'applique lorsque ce site est en cours d'édition dans le back-office.
3. Au besoin, ouvrir **Paramètres → Personnaliser les couleurs** pour ajuster les couleurs du thème sur le site courant.

Un champ de recherche au-dessus de la liste filtre les thèmes au fil de la saisie, par nom, description ou auteur (sans tenir compte des majuscules ni des accents ; Échap le vide).

La gestion des thèmes demande la permission **BackSkin → Thème du back-office**.

Le même choix existe dans le formulaire de chaque site, **Paramètres → Sites**, onglet *Thème backend*.

## D'autres thèmes

Chaque thème est un plugin à part : Azure et Ink sont gratuits, les 24 autres sont payants, sur la Marketplace October. Vous pouvez tous les essayer dans la [démo en ligne](https://demo.backskin.digitalsky.fr/), dans un back-office temporaire rien qu'à vous. Une fois installé, un thème apparaît dans *Paramètres → Thèmes backend*. D'ici là, la même page le présente sous *Plus de thèmes BackSkin*, avec un lien vers sa page de la Marketplace October (ou *Bientôt* tant que le plugin n'est pas en ligne).

Cette liste vient de `catalog.yaml`, à la racine de la bibliothèque : une entrée par code de thème, avec son nom, le code du plugin, la couleur d'accent, l'URL Marketplace (`marketplace`) et une description en anglais et en français. Les thèmes installés n'y figurent pas.

| Thème | Plugin | |
| --- | --- | --- |
| Azure | `LucasPalomba.AzureSkin` | Gratuit. Barre latérale claire, contenu en cartes bordées |
| Ink | `LucasPalomba.InkSkin` | Gratuit. Barre latérale presque noire et un seul vert émeraude |
| Amethyst | `LucasPalomba.AmethystSkin` | Style fintech violet doux, rail d'icônes flottant |
| Canopy | `LucasPalomba.CanopySkin` | En-tête en dégradé vert, cartes blanches qui le chevauchent |
| Cobalt | `LucasPalomba.CobaltSkin` | Bleu roi affirmé sur une page quadrillée |
| Frost | `LucasPalomba.FrostSkin` | Verre dépoli chaleureux sur une page crème |
| Glacier | `LucasPalomba.GlacierSkin` | Verre dépoli bleuté sur un ciel pastel |
| Graphite | `LucasPalomba.GraphiteSkin` | Anthracite et un seul rose vif |
| Lavender | `LucasPalomba.LavenderSkin` | Relief doux lavande, un panneau flottant par rubrique |
| Magenta | `LucasPalomba.MagentaSkin` | Sombre et haut de gamme, accent rose vif |
| Marshmallow | `LucasPalomba.MarshmallowSkin` | Formes rebondies couleur bonbon, comme de la pâte à modeler |
| Mint | `LucasPalomba.MintSkin` | Vert profond, touches de menthe et de citron vert, navigation en haut |
| Mono | `LucasPalomba.MonoSkin` | Minimal, presque monochrome, très aéré |
| Mosaic | `LucasPalomba.MosaicSkin` | Tuiles en dégradé doux et chiffres en points |
| Notebook | `LucasPalomba.NotebookSkin` | Chaleureux et aéré, votre profil dans la barre latérale, vert sapin |
| Onyx | `LucasPalomba.OnyxSkin` | Noir profond et filets d'un pixel |
| Orchid | `LucasPalomba.OrchidSkin` | Relief doux et coloré, icônes de rubrique en pastilles |
| Paper | `LucasPalomba.PaperSkin` | Monochrome éditorial, manchette de journal |
| Pastel | `LucasPalomba.PastelSkin` | Lavande et pêche, cartes très arrondies |
| Peach | `LucasPalomba.PeachSkin` | Chaleureux et aéré, touches d'orange doux |
| Pebble | `LucasPalomba.PebbleSkin` | Relief gris monochrome, élément actif enfoncé |
| Pitaya | `LucasPalomba.PitayaSkin` | Espace de travail fruité, prune profonde |
| Sky | `LucasPalomba.SkySkin` | Deux panneaux flottants sur un gris bleuté |
| Sonar | `LucasPalomba.SonarSkin` | Écran de contrôle bleu nuit et citron vert |
| Studio | `LucasPalomba.StudioSkin` | Espace CRM calme et dense, indigo |
| Terracotta | `LucasPalomba.TerracottaSkin` | Barre latérale blanche, pastille terre cuite |

## En cas de problème

* **Repli automatique** : si une erreur naît dans un fichier du thème, BackSkin met ce thème de côté et affiche le back-office standard. Le thème revient dès que l'un de ses fichiers est modifié, ou au plus tard après 24 heures. L'erreur est inscrite dans le journal des événements.
* **Mode secours** : `BACKSKIN_SAFE_MODE=true` dans le fichier `.env` force le back-office standard d'October sur tous les sites, sans passer par l'interface.

```bash
php artisan backskin:list        # thèmes trouvés, erreurs de chargement, thème de chaque site
php artisan backskin:validate    # contrôle tous les thèmes (ou un seul : backskin:validate azur)
```

## Créer un thème

Un thème est un dossier avec un manifeste `theme.yaml`, des layouts et des assets, livré dans un petit plugin October qui le déclare. Le plugin requiert la bibliothèque BackSkin dans son `composer.json` :

```json
"require": {
    "lucaspalomba/backskin": "^1.0"
}
```

```php
public function registerBackendThemes()
{
    return [
        'nord' => '$/acme/nordskin/themes/nord',
    ];
}
```

```bash
php artisan create:plugin Acme.Nordskin
php artisan backskin:create nord --plugin=Acme.Nordskin --name="Nord"
```

Le guide complet — manifeste, contrat de layout, couleurs partagées avec les plugins, recherche de pages, contrôles — est dans [docs/fr/themes.md](docs/fr/themes.md), et dans le back-office sous *Paramètres → Thèmes backend → Guide des thèmes*.

## Sécurité

Un thème avec des layouts PHP ou du JavaScript s'exécute avec la session de l'administrateur : n'installez des thèmes que depuis des plugins de confiance. Les thèmes déclaratifs (`kind: declarative`) ne peuvent contenir que du YAML, du CSS, des images matricielles et des polices ; BackSkin les refuse s'ils contiennent du PHP, du JavaScript, du SVG ou du HTML.

## Licence

Gratuit, y compris sur des sites commerciaux, mais pas libre : BackSkin reste la propriété de DigitalSky.fr et ne peut pas être redistribué, revendus ni présentés comme l'œuvre de quelqu'un d'autre. Voir [LICENSE.fr.md](LICENSE.fr.md). Les plugins gratuits Azure et Ink suivent cette même licence ; les thèmes payants ont la leur.
