# Journal des modifications

*[English version](CHANGELOG.md)*

## 1.0.2

* Le menu *Contenu* de Tailor ouvre sa première section : sa propre adresse (`tailor/entries`) répond 404 sans section, et les menus des thèmes la suivent.
* Les fenêtres des filtres de liste (Auteur, Catégories, dates…) prennent les couleurs de menu du thème dans tous les thèmes : boîte arrondie, champ de recherche en retrait, lignes surlignées dans la couleur d'accent, plus de bande vide au-dessus d'Appliquer et Effacer (`assets/css/filter.css`).

## 1.0.1

* *Plus de thèmes BackSkin* présente désormais les 24 thèmes payants : les 12 nouveaux (Glacier, Lavender, Pebble, Orchid, Mint, Pastel, Notebook, Canopy, Mosaic, Cobalt, Sonar et Marshmallow) sont ajoutés au catalogue, avec leur aperçu.

## 1.0.0 — première version en bibliothèque Composer

* **BackSkin devient une bibliothèque Composer** (`lucaspalomba/backskin`) au lieu d'un plugin October. Laravel découvre son fournisseur de services ; les plugins de thème la requièrent dans leur `composer.json` et ne déclarent plus `$require = ['LucasPalomba.Backskin']`. `backskin:create` exige désormais `--plugin` et rappelle cette ligne.
* **Azure et Ink quittent la bibliothèque** et deviennent deux plugins gratuits, `LucasPalomba.AzureSkin` et `LucasPalomba.InkSkin`. Comme les thèmes payants, ils figurent sous *Plus de thèmes BackSkin* tant qu'ils ne sont pas installés.
* Le thème et les couleurs de chaque site sont gardés dans l'enregistrement de réglages de BackSkin au lieu de deux colonnes de la table des sites : la bibliothèque n'a aucune migration.
* Les styles et scripts propres à la bibliothèque sont servis par une route versionnée (`/backskin-assets/…`, en cache un an), car `vendor/` n'est pas public.
* Les entrées de réglages et la permission sont enregistrées par les événements `system.settings.extendItems` et `backend.roles.extendPermissions` d'October.
* Scoreboard à droite de la liste : les autres enfants du conteneur sont repérés par leur voisin scoreboard (`.scoreboard ~ …`) et non plus par un `:has()` sur leur parent, qui faisait recalculer les styles de tous les voisins à chaque insertion dans le DOM (environ 85 % du coût de style d’une grande page de l’Editor PageTree, dans tous les thèmes ; avec la règle des drapeaux de neuf thèmes, environ 700 éléments restylés à chaque changement de classe sur une page de liste). Mêmes éléments, même spécificité, rendu inchangé.
* Ink : les drapeaux des sites dans les sous-menus sont reconnus par la classe `nav-icon-flag` que pose October, et non plus par `:not(:has([class^="flag-"]))`, coûteux à chaque changement de classe. Rendu inchangé.

## Avant la bibliothèque : le plugin BackSkin

Les entrées ci-dessous décrivent BackSkin quand c'était un plugin October (`LucasPalomba.Backskin`, version 1.0.3 du plugin dans `updates/version.yaml`).

* Thèmes backend pour October CMS 4.x, choisis par site dans *Paramètres → Thèmes backend* ou *Paramètres → Sites*.
* Deux thèmes inclus : **Azure** et **Ink**, en clair et en sombre.
* Couleurs personnalisées par site et par thème, avec aperçu immédiat.
* Recherche de pages (Ctrl K) partagée par les thèmes, enrichissable par les plugins (`registerBackskinPalette()`, `backskin.palette.extendItems`).
* Couleurs partagées avec les plugins par des variables CSS.
* Repli automatique sur le back-office standard quand un thème échoue, et `BACKSKIN_SAFE_MODE`.
* Commandes artisan `backskin:list`, `backskin:validate` et `backskin:create`.
* Guide des thèmes pour les auteurs, en français et en anglais.
* Les douze autres thèmes (Amethyst, Frost, Graphite, Magenta, Mono, Onyx, Paper, Peach, Pitaya, Sky, Studio, Terracotta) sont des plugins séparés, `LucasPalomba.<Nom>Skin`. Un site qui utilisait l'un d'eux affiche le back-office standard jusqu'à l'installation de son plugin ; le code du thème ne change pas, le choix du site revient donc de lui-même.
* *Paramètres → Thèmes backend* : un champ de recherche filtre les thèmes au fil de la saisie, par nom, description ou auteur, sans tenir compte des majuscules ni des accents.
* *Paramètres → Thèmes backend* : une section *Plus de thèmes BackSkin* présente les thèmes officiels non installés, avec un lien vers leur page de la Marketplace October (*Bientôt* tant qu'elle n'est pas en ligne). La liste se trouve dans `catalog.yaml`.
