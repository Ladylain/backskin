# Créer un thème backend

Un thème BackSkin **habille** le back-office d'October : il change la mise en page, les couleurs et les styles, mais les menus, formulaires, listes, permissions et réglages restent ceux d'October. Un thème ne recopie jamais un widget d'October, il le restyle.

## Deux sortes de thèmes

| Sorte | `kind` | Contenu autorisé | Usage |
| --- | --- | --- | --- |
| Habillage | `declarative` | YAML, CSS, images matricielles, polices. **Ni PHP, ni JS, ni SVG, ni HTML.** | Changer les couleurs et les styles du back-office standard. |
| Mise en page complète | `full` | Tout, y compris des layouts PHP et du JavaScript. | Changer la structure de la page (barre latérale, en-tête…). |

Un thème `full` contient du code exécuté avec la session de l'administrateur : il ne s'installe que par un plugin de confiance.

## Où placer un thème

Un thème vit dans un plugin October qui le déclare. BackSkin est une bibliothèque Composer, pas un plugin : le plugin la requiert dans son `composer.json` (pas de `$require` dans `Plugin.php`).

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

Le thème apparaît ensuite dans **Paramètres → Thèmes backend**. `php artisan backskin:list` liste les thèmes trouvés et les erreurs de chargement.

### Partir d'un squelette

```bash
php artisan create:plugin Acme.Nordskin            # si le plugin fournisseur n'existe pas encore
php artisan backskin:create nord --plugin=Acme.Nordskin --name="Nord"
```

La commande écrit `plugins/acme/nordskin/themes/nord/` puis affiche les lignes à ajouter au `Plugin.php` du fournisseur (elle ne modifie aucun fichier existant). Sans `--plugin`, le thème est créé dans `themes/` de BackSkin.

| Option | Squelette |
| --- | --- |
| *(aucune)* | thème `full` : manifeste, `layouts/default.php` qui respecte le contrat, un partiel `_<code>_bar.php` (barre du haut construite depuis `$backskinLayout->menu()`), CSS et JS scopés. |
| `--declarative` | habillage : manifeste et CSS seulement. |
| `--parent=azur` | habillage qui reprend les layouts d'un autre thème : manifeste (avec `parent`) et CSS seulement. |

## Structure d'un dossier de thème

```text
nord/
├── theme.yaml               manifeste (obligatoire)
├── layouts/                 thèmes « full » seulement
│   ├── default.php          remplace le layout principal d'October
│   ├── _nd_bar.php          partiels propres au thème (préfixés)
│   └── _mainmenu.php        tout partiel _x.php d'October peut être remplacé
└── assets/
    ├── css/theme.css
    ├── js/theme.js          thèmes « full » seulement
    └── images/preview.png   vignette de l'écran des thèmes
```

Les fichiers servis au navigateur (CSS, JS, images, polices) doivent être sous `assets/` : c'est le seul dossier de plugin que la configuration web d'October rend public.

## Le manifeste `theme.yaml`

```yaml
code: nord                     # obligatoire, [a-z0-9-], identique à la clé de registerBackendThemes() (ou au nom du dossier)
name: Nord                     # obligatoire
version: 1.0.0                 # obligatoire
description: Thème sombre à navigation compacte
author: Acme
manifest: 1                    # version du format de manifeste
kind: full                     # full | declarative (full par défaut)
parent: azur                   # facultatif : hérite d'un autre thème
requires:
  october: ">=4.0 <5.0"        # facultatif : versions d'October supportées
preview: assets/images/preview.png
assets:
  css: [assets/css/theme.css]
  js: [assets/js/theme.js]     # ignoré pour un thème declarative
variables:
  accent: { type: color, default: "#5e81ac", label: Accent }
  link: { type: color, default: "#3b5b80", label: Liens, contrast: "#ffffff" }   # contrast : facultatif
```

### `name` et `description`

Un texte simple s'affiche tel quel. Pour un thème traduit, donnez une clé de langue de votre plugin (`acme.nordskin::lang.theme.name`) : BackSkin l'affiche dans la langue de l'administrateur. Les thèmes livrés avec BackSkin sont en anglais par défaut et traduits en français.

### `requires.october`

Contrainte au format Composer (`>=4.0 <5.0`, `^4.4`…). October n'expose que sa version majeure et mineure (par exemple `4.4`) : n'écrivez pas de numéro de correctif dans la contrainte.

Un thème incompatible reste listé avec un avertissement, mais il ne peut pas être choisi. Si un site l'utilisait déjà, ce site repasse au back-office standard. Une contrainte mal écrite rend le manifeste invalide.

### `parent`

Un thème peut hériter d'un autre. Pour chaque layout, partiel ou fichier, BackSkin cherche dans cet ordre :

```text
thème actif → thème parent → … → layouts d'October
```

Un fichier absent du thème retombe donc toujours sur celui du parent, puis sur celui d'October. Les CSS sont chargés du parent vers l'enfant : l'enfant a le dernier mot.

### `variables`

Chaque variable devient une propriété CSS `--backskin-<nom>` posée sur la page :

```css
html.backskin-theme-nord .az-link.is-active { color: var(--backskin-accent); }
```

Les valeurs ne peuvent contenir que des caractères inoffensifs (lettres, chiffres, `#`, espaces, `. , % ( ) ' " -`) ; une autre valeur est ignorée. Le préfixe `color-` est réservé aux couleurs partagées (voir [Couleurs partagées avec les plugins](#couleurs-partagées-avec-les-plugins)) : une variable `color-…` serait masquée par elles.

#### Personnalisation par site

Les variables `type: color` dont la valeur par défaut est une couleur hexadécimale (`#rgb` ou `#rrggbb`) apparaissent dans l'écran **Thèmes backend → Personnaliser les couleurs**. L'administrateur peut y changer chaque couleur, **pour un site et un thème donnés** ; BackSkin stocke seulement les valeurs différentes de celles du manifeste, et les pose ensuite à la place des valeurs par défaut quand ce site est en cours d'édition. Une variable d'un autre type, ou dont la valeur n'est pas hexadécimale (`rgb()`, nom de couleur…), reste injectée mais n'est pas personnalisable.

* `label` : texte simple ou clé de langue (`acme.nordskin::lang.vars.link`), traduit comme `name`.
* `contrast` (facultatif) : la couleur de fond sur laquelle la variable doit rester lisible, en hexadécimal. Si le contraste tombe sous 4,5:1 (WCAG AA), l'écran de personnalisation affiche un avertissement et propose une couleur plus foncée ou plus claire qui l'atteint. C'est un conseil : l'enregistrement n'est jamais bloqué. Réservez-la aux couleurs de texte (liens, libellés actifs) ; une couleur de fond ou de remplissage n'en a pas besoin. Une valeur mal écrite est ignorée (`backskin:validate` le signale).

Le thème doit donc lire ses couleurs dans les `var(--backskin-<nom>, <repli>)` plutôt que les recopier en dur : c'est ce qui rend la personnalisation et l'aperçu en direct possibles.

#### Ordre d'application des couleurs

```text
palette de Branding & Appearance (repli d'October) → valeurs par défaut du thème (et de ses parents) → personnalisation du site → CSS personnalisé de Branding (onglet Styles)
```

Chaque étape l'emporte sur la précédente. Logo, nom du site, écran de connexion et mode clair/sombre restent réglés dans Branding & Appearance, pour tous les thèmes : l'écran de personnalisation ne les reprend pas.

La palette choisie dans **Paramètres → Branding & Appearance → Colors** ne remplace jamais les couleurs d'un thème : elles font partie de son identité. Elle reste seulement la valeur de repli d'October pour ce que le thème ne style pas. La classe `backskin-brand-colors` n'est plus posée (depuis cette version) : les règles écrites sous `.backskin-brand-colors` ne s'appliquent plus, celles sous `:not(.backskin-brand-colors)` s'appliquent toujours.

## Écrire le CSS

* **Scopez tout** sous la classe du thème, posée sur `<html>` : `html.backskin-theme-<code>`. `<html>` porte aussi la classe `backskin`.
* Le mode clair/sombre d'October est sur `<html data-bs-theme="light|dark">` : déclarez vos couleurs sombres sous `html.backskin-theme-<code>[data-bs-theme="dark"]`.
* Passez par des variables CSS plutôt que des valeurs en dur.
* Restylez les classes d'October (`.btn`, `.form-control`, `.control-list`…), sans recopier leur HTML.
* Scoreboard des listes : un développeur peut le placer à droite de la liste avec `scoreboardPosition: right` dans le `config_list.yaml` de son contrôleur (BackSkin pose alors `backskin-scoreboard-right` sur `<body>`), ou avec `class="scoreboard backskin-side"` dans sa vue. La mise en colonne (à partir de 992 px, en dessous il revient au-dessus de la liste) est fournie par BackSkin ; le thème ne style que l'apparence du scoreboard dans les deux positions.
* Les pages de connexion (`body.outer`) utilisent le layout `auth.php` d'October : restylez-le en CSS plutôt que de le remplacer, il évolue avec October.

## Couleurs partagées avec les plugins

Les noms de variables changent d'un thème à l'autre. Pour qu'un plugin puisse habiller sa propre interface aux couleurs du thème, quel qu'il soit, BackSkin pose sur `<html>` un jeu fixe de dix couleurs :

| Propriété CSS | Rôle |
| --- | --- |
| `--backskin-color-accent` | couleur d'action, celle des boutons principaux |
| `--backskin-color-on-accent` | texte posé sur l'accent |
| `--backskin-color-page` | fond de la page |
| `--backskin-color-surface` | fond des cartes et panneaux |
| `--backskin-color-text` | texte courant |
| `--backskin-color-muted` | texte secondaire |
| `--backskin-color-border` | traits et bordures |
| `--backskin-color-success` | succès |
| `--backskin-color-warning` | alerte |
| `--backskin-color-danger` | erreur, suppression |

### Côté thème : déclarer ses couleurs

Associez chaque couleur à vos propres variables, une seule fois, à la fin de votre CSS. Si vos variables changent en mode sombre sur `<html>`, les couleurs partagées suivent d'elles-mêmes :

```css
html.backskin-theme-nord {
    --backskin-color-accent: var(--nd-accent);
    --backskin-color-on-accent: #ffffff;
    --backskin-color-page: var(--nd-page);
    --backskin-color-surface: var(--nd-card);
    /* … */
}
```

Une couleur que le thème ne déclare pas reprend la variable Bootstrap correspondante (`--bs-primary`, `--bs-body-bg`, `--bs-danger`…, voir `assets/css/colors.css` du plugin). Un thème enfant hérite de la déclaration de son parent. `backskin:validate` signale un thème qui n'en déclare aucune.

### Côté plugin : lire les couleurs

En CSS, donnez **toujours** une valeur de repli : sous le skin standard d'October et en mode secours, ces propriétés n'existent pas. Les variables Bootstrap sont le meilleur repli, car elles suivent aussi le mode sombre du skin standard :

```css
.acme-badge {
    background: var(--backskin-color-accent, var(--bs-primary));
    color: var(--backskin-color-on-accent, #fff);
    border: 1px solid var(--backskin-color-border, var(--bs-border-color));
}
```

En JavaScript (graphiques, canvas), lisez la valeur calculée sur `<html>` :

```js
const accent = getComputedStyle(document.documentElement).getPropertyValue('--backskin-color-accent').trim() || '#3b6cf6';
```

Certaines valeurs sont des expressions CSS (`color-mix(…)`) : pour obtenir une couleur `rgb()`, appliquez-la à un élément et lisez son `color` calculé. Relisez-la quand `data-bs-theme` change sur `<html>` si votre rendu ne se met pas à jour seul.

En PHP, `LucasPalomba\Backskin\Classes\ThemeColors::active()` renvoie les variables du thème porté par le site en cours d'édition, telles que la page les reçoit : valeurs du manifeste (parents compris), puis personnalisation du site. Les clés sont les noms propres au thème (`accent`, `sidebar`…), et le tableau est vide sous le skin standard et en mode secours. Ces valeurs ne suivent pas le mode clair/sombre : pour une interface, préférez le CSS.

### Côté plugin : déclarer ses propres couleurs

Un plugin peut aussi déclarer des couleurs à lui (statuts, catégories, étiquettes…). Elles apparaissent dans **Thèmes backend → Personnaliser les couleurs**, sous le nom du plugin, et se personnalisent comme celles du thème, pour un site et un thème donnés :

```php
// plugins/acme/shop/Plugin.php
public function registerBackskinColors()
{
    return [
        'status_new' => ['label' => 'acme.shop::lang.colors.new', 'default' => '#2563eb', 'contrast' => '#ffffff'],
        'status_late' => ['label' => 'acme.shop::lang.colors.late', 'default' => '#e11d48'],
    ];
}
```

* Le nom n'utilise que `a-z`, `0-9`, `_` et `-` ; `default` est obligatoire, en hexadécimal. Une déclaration invalide est ignorée.
* `label` et `contrast` fonctionnent comme pour les variables d'un manifeste.
* Chaque couleur devient la propriété `--backskin-plugin-<auteur>-<plugin>-<nom>` (ici `--backskin-plugin-acme-shop-status_new`). Lisez-la avec un repli, elle n'existe pas sous le skin standard :

```css
.acme-order.is-new { background: var(--backskin-plugin-acme-shop-status_new, #2563eb); }
```

Un thème peut donner sa propre valeur par défaut à la couleur d'un plugin, pour l'accorder à sa palette : il déclare dans son manifeste une variable `type: color` du même nom (`plugin-acme-shop-status_new`). L'administrateur peut toujours la personnaliser ensuite. En PHP, `ThemeColors::active()` renvoie aussi ces couleurs, sous les mêmes noms `plugin-…`.

## Ajouter des entrées à la palette (Ctrl K)

La palette liste d'office les pages du menu, les réglages et le compte. Un plugin peut y ajouter ses propres entrées, avec un raccourci clavier facultatif. Les entrées apparaissent dans tous les thèmes qui utilisent la palette commune ; les raccourcis marchent dans tous les thèmes. Le skin standard d'October a lui aussi la palette (bouton loupe dans la barre du haut, Ctrl K), sauf si l'administrateur la désactive sur l'écran **Thèmes backend**. En mode secours, ou palette désactivée, rien n'est appelé : un plugin qui déclare des entrées fonctionne quand même, sans elles.

### Entrées fixes : `registerBackskinPalette()`

```php
// plugins/acme/blog/Plugin.php
public function registerBackskinPalette()
{
    return [
        'acme.blog.new_post' => [
            'label'       => 'acme.blog::lang.palette.new_post',
            'url'         => Backend::url('acme/blog/posts/create'),
            'icon'        => 'icon-plus',
            'keywords'    => ['article', 'écrire'],
            'shortcut'    => 'alt+n',
            'permissions' => ['acme.blog.access_posts'],
        ],
    ];
}
```

| Clé | | Rôle |
|---|---|---|
| `label` | obligatoire | Texte ou clé de langue. |
| `url` | obligatoire | Adresse `http(s)://` ou chemin commençant par `/`. Tout autre schéma (`javascript:`, `data:`…) est refusé. |
| `icon` | | Classe d'icône d'October (`icon-plus`). |
| `group` | | Texte ou clé de langue affiché à droite ; par défaut, le nom du plugin. |
| `keywords` | | Mots trouvés par la recherche sans être affichés. |
| `shortcut` | | Raccourci clavier, voir plus bas. |
| `permissions` | | L'entrée n'est envoyée qu'aux utilisateurs qui ont **au moins une** de ces permissions. |

Le code de l'entrée (`acme.blog.new_post`) n'utilise que lettres, chiffres, `.`, `_` et `-`. Préfixez-le par votre plugin pour éviter les collisions.

### Entrées selon le contexte : l'événement `backskin.palette.extendItems`

Pour des entrées qui dépendent du site, de l'utilisateur ou des données :

```php
Event::listen('backskin.palette.extendItems', function ($palette) {
    $palette->addItem('acme.reports.today', [
        'label' => 'acme.reports::lang.palette.today',
        'url'   => Backend::url('acme/reports/daily'),
    ]);
});
```

* `addItem($code, $entrée)` accepte les mêmes clés ; un code existant est remplacé, ce qui permet d'ajuster l'entrée d'un autre plugin.
* `removeItem($code)` et `hasItem($code)` sont aussi disponibles.
* Le groupe par défaut d'une entrée ajoutée par l'événement est vide : donnez un `group` si vous en voulez un.

### Raccourcis

* Forme : **Alt + une lettre ou un chiffre**, éventuellement avec Maj : `alt+n`, `alt+shift+2`. Sur Mac, Alt est la touche Option (`option+n` est aussi accepté). L'ordre et la casse n'importent pas.
* Refusés : Ctrl ou ⌘ (réservés au navigateur et à October), Ctrl + Alt (c'est AltGr sur les claviers Windows), et Alt + D, E, F (menus du navigateur).
* Un raccourci est ignoré tant que le curseur est dans un champ de saisie.
* Deux entrées avec le même raccourci : la première enregistrée le garde, l'autre reste dans la palette sans raccourci.
* La palette affiche le raccourci à droite de l'entrée (⌥N sur Mac).

### Contrôles faits par BackSkin

Tout est vérifié côté serveur avant d'arriver dans la page : permissions, adresse, raccourci. Une entrée invalide est ignorée et le problème est noté une fois par jour dans le journal (`BackSkin palette: …`), avec le code de l'entrée. Une erreur dans un plugin ne lui coûte que ses entrées : la page s'affiche toujours. Libellés et adresses sont échappés à l'affichage.

En PHP, `$backskinLayout->paletteItems()` renvoie les entrées retenues pour l'utilisateur connecté (objets `code`, `label`, `url`, `icon`, `group`, `keywords`, `shortcut`).

## Contrat de layout (`layouts/default.php`)

Un layout de thème doit conserver :

* les partiels `head`, `footer` et `sidenav` (ou leur équivalent appelé de la même façon) ;
* les événements `backend.layout.extendHead` et `backend.layout.extendFooter` ;
* `#layout-canvas` et `#layout-body.layout-container` ;
* le placeholder `sidepanel` ;
* une navigation construite à partir de `BackendMenu` (NavigationManager), jamais un menu écrit en dur : les menus et permissions des autres plugins doivent apparaître.

### Découper le layout

Comme ceux d'October, le `default.php` d'un thème doit rester court : il porte le contrat ci-dessus et appelle des partiels pour le reste (`$this->makeLayoutPartial('nd_bar')` rend `layouts/_nd_bar.php`).

* **Préfixez les partiels propres au thème** (`_nd_*` pour un thème `nord`). Un partiel qui porte le nom d'un partiel d'October (`_mainmenu`, `_sidenav`, `_submenu_items`…) le remplace aussi pour tous les écrans d'October qui l'appellent.
* Un partiel ne voit pas les variables locales de `default.php` : passez-les en paramètre (`makeLayoutPartial('nd_header', ['breadcrumbContent' => Block::placeholder('breadcrumb')])`). Lisez chaque `Block::placeholder()` une seule fois.
* Les données à afficher viennent de `$backskinLayout`, que BackSkin fournit à chaque page et à chaque partiel. Ses valeurs sont calculées une seule fois par requête :

| Méthode | Renvoie |
| --- | --- |
| `appName()`, `navLogo()` | nom et logo des réglages de marque |
| `editSite()`, `siteUrl()`, `siteSwitcher()` | site édité, son adresse publique, le sélecteur de site d'October (ou `null` s'il n'y a qu'un site) |
| `menu()` | les sections du menu : `item`, `active`, `dropdown`, `subs` (sous-menus visibles, titres et séparateurs compris), `links` (sans titres ni séparateurs) |
| `isSubActive($entry, $sub)` | le sous-menu est la page courante |
| `activeMain()`, `tabs()`, `activeSub()` | section courante, ses sous-menus à afficher en onglets (vide si le contrôleur a sa propre navigation latérale), l'onglet courant |
| `hasContextSidenav()` | le contrôleur apporte sa navigation latérale (Éditeur, CMS, Paramètres…) |
| `mySettings()`, `accountLinks()`, `isAccountItemActive($item)` | menu du compte, ses liens vers une page, l'entrée courante |
| `isScripted($entry)` | la section est pilotée par son propre script (Builder) : ses liens ne mènent nulle part hors de sa page |
| `icon($item, 'nd-icon', $extra = '')` | l'icône d'un élément de menu dans un `<span>` de la classe donnée |

Pièges connus :

* `.layout-container` a une largeur nulle par défaut : dans une colonne flex (mobile), forcez `width: 100%`, sinon l'écran reste vide ;
* les messages flash utilisent `.jax-flash-message`, pas `.oc-flash-message`.

### Palette de pages (Ctrl K)

BackSkin fournit une palette de recherche de pages commune à tous les thèmes : le partiel `_backskin_palette.php` du plugin et son script `assets/js/palette.js`, injecté par BackSkin. Le thème n'apporte que le CSS :

```php
<?= $this->makeLayoutPartial('backskin_palette', ['prefix' => 'nd']) ?>
```

* `prefix` (lettres minuscules et chiffres) préfixe les classes émises : `nd-palette` (racine, attribut `hidden` quand elle est fermée), `nd-palette-box`, `nd-palette-field` (icône loupe, `input`, `<kbd>Esc</kbd>`), `nd-palette-list` (`li` › `a` › `nd-icon`, `nd-entry-label`, `nd-entry-group`, et `nd-entry-kbd` pour le raccourci d'une entrée ajoutée par un plugin), `nd-palette-empty`, `nd-palette-foot`. Le raccourci a un style neutre partagé (`backskin-entry-kbd`, couleur de l'entrée) que le thème peut affiner.
* États posés par le script : `nd-palette-open` sur `<html>` pendant l'ouverture, `is-cursor` sur l'entrée surlignée, `hidden` sur les entrées filtrées.
* Un bouton porteur de `data-nd-palette-open` (ou `data-backskin-palette-open`) ouvre la palette ; un `<kbd data-nd-kbd>` (ou `data-backskin-kbd`) affiche ⌘K sur Mac.
* Les entrées : chaque section qui a sa propre page, chaque sous-menu (avec le nom de sa section), les pages de Paramètres que l'utilisateur peut ouvrir (avec leur catégorie), les liens du compte. Les sous-menus d'une section pilotée par script (Builder) sont omis.

Pour une palette différente, livrez votre propre `layouts/_backskin_palette.php` (il passe avant celui du plugin) en gardant les attributs `data-backskin-palette`, `data-backskin-palette-input`, `data-backskin-palette-empty` et `data-backskin-entry` si vous voulez garder le script commun. Une palette entièrement maison (autre partiel, sans `data-backskin-palette`) garde son propre script : celui de BackSkin ne fait alors rien. Elle doit alors afficher elle-même les entrées ajoutées par les plugins, lues dans `$backskinLayout->paletteItems()` (voir plus haut). Les raccourcis, eux, marchent sans la palette.

## Vérifier un thème

```bash
php artisan backskin:validate nord     # un thème ; sans code : tous les thèmes
```

La commande contrôle le manifeste, les fichiers CSS et JS déclarés, les variables, le parent, la vignette, le scope CSS et, pour un thème `full`, la présence de chaque élément du contrat de layout dans `default.php`. Elle signale aussi un `auth.php` ou un partiel qui porte le nom d'un partiel d'October. Elle renvoie le code 1 s'il y a une erreur : on peut la lancer dans une CI. Elle lit les fichiers comme du texte : elle ne remplace pas le test des pages.

Testez au minimum : connexion et mot de passe oublié, tableau de bord, une liste avec filtres et recherche, un formulaire avec onglets et téléversement, Paramètres, compte utilisateur, médiathèque, éditeur CMS, popups et messages flash, affichage mobile, en clair et en sombre.

Le script `tests/visual/reference-pages.js` du plugin capture une partie de ces pages (connexion, tableau de bord, Paramètres, compte, médiathèque, éditeur, écran des thèmes ; vos listes et formulaires via `BACKSKIN_EXTRA`) en clair, en sombre et sur mobile, et signale les erreurs HTTP et JavaScript. Il ne remplace pas un coup d'œil aux captures ni le test à la main des popups, messages flash et erreurs de validation. Lancez-le aussi après chaque mise à jour d'October.

## Quand un thème plante

* **Repli automatique** : si une erreur naît dans un fichier du thème, BackSkin met ce thème de côté et affiche le back-office standard. Le thème revient dès que l'un de ses fichiers est modifié, ou au plus tard après 24 heures. L'erreur est inscrite dans le journal des événements.
* **Mode secours** : `BACKSKIN_SAFE_MODE=true` dans le fichier `.env` force le back-office standard sur tous les sites, sans passer par l'interface.
