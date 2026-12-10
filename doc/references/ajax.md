# Fonctions Ajax

## Sécurité

> **_SÉCURITÉ:_** Ne jamais autoriser les attributs `data-*` (au minimum `data-ec-crud-*`) dans du HTML provenant d'un
> utilisateur (commentaire, éditeur WYSIWYG...), même assaini. Ces attributs permettent d'exécuter une requête avec la
> session de l'utilisateur qui clique, puis d'injecter la réponse dans la page (faille XSS).

Par défaut, les requêtes vers une autre origine (autre domaine, port ou protocole, URL `data:`), y compris après une
redirection, sont refusées : les callbacks `onError` et `onComplete` sont exécutés et la promesse est rejetée.

Cette protection ne remplace pas la règle ci-dessus : une réponse de la même origine peut aussi être dangereuse (exemple :
fichier envoyé par un utilisateur).

Pour autoriser une autre origine, utiliser l'option `allowCrossOrigin` en JavaScript, uniquement si cette origine est de
confiance :

```js
ajax.sendRequest({
    url: 'https://api.example.com/test',
    allowCrossOrigin: true,
});
```

L'option est ignorée dans les attributs `data-` (`data-ec-crud-ajax-*` et `data-ec-crud-modal-ajax-options`). Pour les
éléments qui utilisent ces attributs, l'origine peut être autorisée avec l'événement `ec-crud-ajax` :

```js
document.addEventListener('ec-crud-ajax', (event) => {
    const url = new URL(event.detail.options.url, document.baseURI);
    if (url.origin === 'https://api.example.com') {
        event.detail.options.allowCrossOrigin = true;
    }
});
```

## En-têtes HTTP

Les requêtes Ajax n'ajoutent aucun en-tête HTTP. En particulier, contrairement à jQuery, l'en-tête
`X-Requested-With: XMLHttpRequest` n'est pas envoyé : `$request->isXmlHttpRequest()` renvoie `false`.

Pour une requête, utiliser l'option `options` (options de `fetch`) :

```js
ajax.sendRequest({
    url: '/test',
    options: {
        headers: {'X-Requested-With': 'XMLHttpRequest'},
    },
});
```

Pour toutes les requêtes (y compris celles des fenêtres modales Ajax), utiliser l'événement `ec-crud-ajax-before-send` :

```js
document.addEventListener('ec-crud-ajax-before-send', (event) => {
    const options = event.detail.options;
    if (new URL(options.urlResolved).origin !== window.location.origin) {
        return;
    }
    options.options = options.options || {};
    const headers = new Headers(options.options.headers);
    headers.set('X-Requested-With', 'XMLHttpRequest');
    options.options.headers = headers;
});
```

* Les en-têtes déjà définis (option `options`, ou attribut `data-ec-crud-ajax-options`) sont conservés.
* L'en-tête n'est ajouté que vers la même origine : vers une autre origine, il déclencherait une requête CORS préalable
  (preflight).

## Fonctions

### sendRequest

Fonction permettant de faire une requête AJAX.

```js
import * as ajax from '@ecommit/crud-bundle/js/ajax.js';

ajax.sendRequest({
    url: '/test',
    //Options
});
```

**Options :**

| Option                     | Description                                                                                                                                                                                                                                                                                                                                                                                                                                                                                         | Requis | Valeur par défaut |
|----------------------------|-----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------|--------|-------------------|
| url                        | Url de l'action Ajax. Une URL relative est résolue comme par le navigateur : depuis l'URL de la page, ou depuis `<base href>`                                                                                                                                                                                                                                                                                                                                                                       | Oui    |                   |
| update                     | Si défini, mise à jour du DOM avec le résultat. (voir doc de la fonction `updateDom` plus bas)                                                                                                                                                                                                                                                                                                                                                                                                      | Non    |                   |
| updateMode                 | Méthode à utiliser pour la mise à jour du DOM (voir doc de la fonction `updateDom` plus bas)                                                                                                                                                                                                                                                                                                                                                                                                        | Non    | update            |
| onValidate                 | [Callback(s)](js-callbacks.md#définition-des-callbacks) lancé(s) avant toute préparation de la requête: avant la résolution de l'URL, avant le dispatch de l'événement `ec-crud-ajax-before-send` et avant le callback `onBeforeSend`. `Function(options)`. Dans le callback peut passer `options.stop = true` pour annuler la requête. Voir *Différence entre `onValidate` et `onBeforeSend`* plus bas                                                                                             | Non    |                   |
| onBeforeSend               | [Callback(s)](js-callbacks.md#définition-des-callbacks) lancé(s) avant l'envoi de la requête, après le dispatch de l'événement `ec-crud-ajax-before-send`. `Function(options)`. Dans le callback peut passer `options.stop = true` pour annuler la requête. Voir *Différence entre `onValidate` et `onBeforeSend`* plus bas                                                                                                                                                                         | Non    |                   |
| onSuccess                  | [Callback(s)](js-callbacks.md#définition-des-callbacks) lancé(s) en cas de succès (code de réponse HTTP 200-299). `Function(data, response)`. <ul><li>`data`: Donnée de la réponse. Voir option `responseDataType` pour le format attendu</li><li>`response`: Objet de type [Response](https://developer.mozilla.org/en-US/docs/Web/API/Response)</li></ul>                                                                                                                                         | Non    |                   |
| onError                    | [Callback(s)](js-callbacks.md#définition-des-callbacks) lancé(s) en cas d'erreur (code de réponse HTTP ≠ 200-299 ou erreur avant la réponse). `Function(statusText, response)` <ul><li>`statusText`: [statusText](https://developer.mozilla.org/en-US/docs/Web/API/Response/statusText) de la réponse (si réponse). Sinon mesage d'erreur au format string</li><li>`response`: Objet de type [Response](https://developer.mozilla.org/en-US/docs/Web/API/Response) si réponse, nulm sinon</li></ul> | Non    |                   |
| onComplete                 | [Callback(s)](js-callbacks.md#définition-des-callbacks) lancé(s) après les callbacks `onSuccess` ou `onError`. `Function(statusText, response)`. Voir options `onSuccess` et `onError` pour détails sur `statusText` et `response`                                                                                                                                                                                                                                                                  | Non    |                   |
| successfulResponseRequired | En cas de code de réponse HTTP ≠ 200-299: <ul><li>Si cette option est vraie, la promesse est alors rejetée</li><li>Sinon elle est résolue</ul>                                                                                                                                                                                                                                                                                                                                                      | Non    | false             |
| responseDataType           | Format de donnée de réponse attendu dans le callback `OnSuccess`. Valeurs disponibles: <ul><li>`text`: Format string</li><li>`json`: Objet JavaScript converti depuis une réponse JSON</li><li>Autre valeur: NULL (donnée de réponse à récupérer manuellement dans l'objet Response)</li></ul>                                                                                                                                                                                                      | Non    | text              |
| method                     | Méthode HTTP                                                                                                                                                                                                                                                                                                                                                                                                                                                                                        | Non    | POST              |
| body                       | Données envoyées dans le corps de la requête. Types de données acceptés: <ul><li>String</li><li>[FormData](https://developer.mozilla.org/en-US/docs/Web/API/FormData)</li><li>Objet</li></ul>                                                                                                                                                                                                                                                                                                       | Non    |                   |
| query                      | Paramètres à rajouter dans l'URL                                                                                                                                                                                                                                                                                                                                                                                                                                                                    | Non    | { }               |
| cache                      | Utilise ou non le cache                                                                                                                                                                                                                                                                                                                                                                                                                                                                             | Non    | false             |
| allowCrossOrigin           | Autorise les requêtes vers une autre origine (autre domaine, port ou protocole). Utilisable uniquement en JavaScript : ignorée dans les attributs `data-`. Voir [Sécurité](#sécurité) | Non | false |
| options                    | Tableau d'options de la fonction [Fetch](https://developer.mozilla.org/en-US/docs/Web/API/fetch)                                                                                                                                                                                                                                                                                                                                                                                                    | Non    | { }               |

**Différence entre `onValidate` et `onBeforeSend` :**

Les deux callbacks reçoivent les options résolues et permettent d'annuler la requête avec `options.stop = true`,
mais ils ne sont pas lancés au même moment :

* `onValidate` est lancé avant toute préparation de la requête : avant la résolution de l'URL, avant la construction des
  options de [Fetch](https://developer.mozilla.org/en-US/docs/Web/API/fetch), avant le dispatch de l'événement
  `ec-crud-ajax-before-send` et avant le callback `onBeforeSend`. À utiliser pour décider **si** la requête doit avoir
  lieu (demande de confirmation à l'utilisateur, validation métier...), ou pour modifier les options `url` et `query`.
  Comme l'événement `ec-crud-ajax-before-send` n'est pas encore dispatché, une annulation à ce stade n'exécute aucun de
  ses listeners.
* `onBeforeSend` est lancé quand la requête est prête, juste avant son envoi et après le dispatch de l'événement
  `ec-crud-ajax-before-send`. À utiliser pour préparer l'envoi de la requête. À ce stade, l'URL est déjà résolue (voir
  `options.urlResolved`) : modifier l'option `url` n'a donc plus d'effet.

**Promesses :**

La fonction `sendRequest` retourne une promesse.
* En cas de code de réponse HTTP 200-299, la promesse résout l'objet [Response](https://developer.mozilla.org/en-US/docs/Web/API/Response) représentant la réponse à la requête.
* En cas de code de réponse HTTP autre 200-299:
  * Si l'option `successfulResponseRequired` est à `false`, alors la promesse résout l'objet [Response](https://developer.mozilla.org/en-US/docs/Web/API/Response) représentant la réponse à la requête.
  * Sinon la promesse est rejetée.
* En cas d'annulation de la requête (par les callbacks `onValidate` / `onBeforeSend` ou les événements `ec-crud-ajax` / `ec-crud-ajax-before-send`), la promesse résout une valeur nulle.
* En cas d'erreur lors de l'exécution de la requête, la promesse est rejetée.
* En cas d'erreur lors la lecture de la réponse, la promesse est rejetée.
* En cas d'erreur de configuration, la promesse est rejetée.


**Événements :**

| Événement                | Objet                                                                                    | Description                                                                                                                    | Propriétés disponibles                                                    |
|--------------------------|------------------------------------------------------------------------------------------|--------------------------------------------------------------------------------------------------------------------------------|---------------------------------------------------------------------------|
| ec-crud-ajax             | [CustomEvent](https://developer.mozilla.org/en-US/docs/Web/API/CustomEvent) (cancelable) | Appelé avant l'exécution de la requête, avant la résolution des options. Peut annuler la requête avec `event.preventDefault()` | <ul><li>event.detail.options</li></ul>                                   |
| ec-crud-ajax-before-send | [CustomEvent](https://developer.mozilla.org/en-US/docs/Web/API/CustomEvent) (cancelable) | Appelé avant l'exécution de la requête, après la résolution des options. Peut annuler la requête avec `event.preventDefault()` | <ul><li>event.detail.options</li></ul>                                   |
| ec-crud-ajax-on-success  | [CustomEvent](https://developer.mozilla.org/en-US/docs/Web/API/CustomEvent)              | Même fonctionnement que callback `onSuccess`                                                                                   | <ul><li>event.detail.data</li><li>event.detail.response</li></ul>       |
| ec-crud-ajax-on-error    | [CustomEvent](https://developer.mozilla.org/en-US/docs/Web/API/CustomEvent)              | Même fonctionnement que callback `onError`                                                                                     | <ul><li>event.detail.statusText</li><li>event.detail.response</li></ul> |
| ec-crud-ajax-on-complete | [CustomEvent](https://developer.mozilla.org/en-US/docs/Web/API/CustomEvent)              | Même fonctionnement que callback `onComplete`                                                                                  | <ul><li>event.detail.statusText</li><li>event.detail.response</li></ul> |



### click

Fonction permettant de faire une requête AJAX lors d'un clic sur élément du DOM.

L'élément du DOM doit avoir l'attribut HTML `data-ec-crud-toggle="ajax-click"`.

Toutes les options de la fonction `sendRequest` (sauf `allowCrossOrigin`) peuvent être utilisées en les passant par les attributs `data-`. Pour cela:
* Préfixer chaque option par `data-ec-crud-ajax-`
* Les options d'origine (en JavaScript) de `sendRequest` sont en camelCase. Pour leur écriture par des attributs HTML, remplacer chaque nouveau mot en majuscule par un tiret.
Exemple: L'équivalent de l'option `updateMode` est `data-ec-crud-ajax-update-mode` en attribut HTML.

Exemple :

```html
<button data-ec-crud-toggle="ajax-click" data-ec-crud-ajax-url="/goodRequest">Go !</button>
```

En JavaScript (`ajax.click(element, options)`), les attributs `data-ec-crud-ajax-*` (si présents) écrasent les options de
la fonction `click`, sauf les callbacks (`onValidate`, `onBeforeSend`, `onSuccess`, `onError`, `onComplete`) : les deux
sont exécutés, ceux de la fonction en premier (à priorité égale).

### link

Fonction permettant de faire une requête AJAX lors d'un clic sur lien.

Toutes les options de la fonction `sendRequest` (sauf `allowCrossOrigin`) peuvent être utilisées en les passant par les attributs `data-`. Pour cela:
* Préfixer chaque option par `data-ec-crud-ajax-`
* Les options d'origine (en JavaScript) de `sendRequest` sont en camelCase. Pour leur écriture par des attributs HTML, remplacer chaque nouveau mot en majuscule par un tiret.
  Exemple: L'équivalent de l'option `updateMode` est `data-ec-crud-ajax-update-mode` en attribut HTML.

#### Mode automatique

Le lien doit avoir l'attribut HTML `data-ec-crud-toggle="ajax-link"`.

Exemple :

```html
<a href="/goodRequest" data-ec-crud-toggle="ajax-link">Go !</a>
```

L'URL utilisée pour la requête Ajax est:
* La valeur de l'attribut `data-ec-crud-ajax-url` (si présent)
* Ou la valeur de `href`

#### Mode manuel

```html
<a href="/goodRequest" id="linkToTest">Go !</a>
```

```js
import * as ajax from '@ecommit/crud-bundle/js/ajax.js';

//Argument n°1: Lien
//Argument n°2: Options de sendRequest
ajax.link($('#linkToTest'), {
    //Options de sendRequest
    method: 'GET',
});
```

* L'URL utilisée pour la requête Ajax est:
    * La valeur de l'attribut `data-ec-crud-ajax-url` (si présent)
    * Ou la valeur de l'option `url` de la fonction `link` (si présent)
    * Ou la valeur de `href`
* Les attributs `data-ec-crud-ajax-*` (si présents) écrasent les options de la fonction `link` (si présent), sauf les callbacks
  (`onValidate`, `onBeforeSend`, `onSuccess`, `onError`, `onComplete`) : les deux sont exécutés, ceux de la fonction en
  premier (à priorité égale)
* La fonction retourne la promesse générée par `sendRequest`

### sendForm

Fonction permettant de faire une requête AJAX depuis l'envoi d'un formulaire.

Toutes les options de la fonction `sendRequest` (sauf `allowCrossOrigin`) peuvent être utilisées en les passant par les attributs `data-`. Pour cela:
* Préfixer chaque option par `data-ec-crud-ajax-`
* Les options d'origine (en JavaScript) de `sendRequest` sont en camelCase. Pour leur écriture par des attributs HTML, remplacer chaque nouveau mot en majuscule par un tiret.
  Exemple: L'équivalent de l'option `updateMode` est `data-ec-crud-ajax-update-mode` en attribut HTML.

#### Mode automatique

Le formulaire doit avoir l'attribut HTML `data-ec-crud-toggle="ajax-form"`.

Exemple :

```html
<form action="/goodRequest" method="POST" data-ec-crud-toggle="ajax-form">
```

* L'URL utilisée pour la requête Ajax est:
    * La valeur de l'attribut `data-ec-crud-ajax-url` (si présent)
    * Ou la valeur de `action`
* La méthode utilisée pour la requête Ajax est:
    * La valeur de l'attribut `data-ec-crud-ajax-method` (si présent)
    * Ou la valeur de `method` (`GET` si absent, comme le navigateur)
* Les données envoyées lors de la requête Ajax sont:
    * La valeur de l'attribut `data-ec-crud-ajax-body` (si présent)
    * Ou les données du formulaire. En `GET`, elles sont envoyées dans l'URL et remplacent ses paramètres, comme lors d'un envoi
      classique du formulaire

#### Mode manuel

```html
<form action="/goodRequest" method="POST" id="formToTest">
```

```js
import * as ajax from '@ecommit/crud-bundle/js/ajax.js';

//Argument n°1: Formulaire
//Argument n°2: Options de sendRequest
ajax.sendForm($('#formToTest'), {
    //Options de sendRequest
    cache: true,
});
```

* L'URL utilisée pour la requête Ajax est:
    * La valeur de l'attribut `data-ec-crud-ajax-url` (si présent)
    * Ou la valeur de l'option `url` de la fonction `sendForm` (si présent)
    * Ou la valeur de `action`
* La méthode utilisée pour la requête Ajax est:
    * La valeur de l'attribut `data-ec-crud-ajax-method` (si présent)
    * Ou la valeur de l'option `method` de la fonction `sendForm` (si présent)
    * Ou la valeur de `method` (`GET` si absent, comme le navigateur)
* Les données envoyées lors de la requête Ajax sont:
    * La valeur de l'attribut `data-ec-crud-ajax-body` (si présent)
    * Ou la valeur de l'option `body` de la fonction `sendForm` (si présent)
    * Ou les données du formulaire. En `GET`, elles sont envoyées dans l'URL et remplacent ses paramètres, comme lors d'un envoi
      classique du formulaire
* Les attributs `data-ec-crud-ajax-*` (si présents) écrasent les options de la fonction `sendForm` (si présent), sauf les callbacks
  (`onValidate`, `onBeforeSend`, `onSuccess`, `onError`, `onComplete`) : les deux sont exécutés, ceux de la fonction en
  premier (à priorité égale)
* La fonction retourne la promesse générée par `sendRequest`

#### Événements

Les événements de `sendRequest` sont également dispatchés.

| Événement                     | Objet                                                                                    | Description                                                                                                                                                     | Propriétés disponibles                                                                                                         |
|-------------------------------|------------------------------------------------------------------------------------------|-----------------------------------------------------------------------------------------------------------------------------------------------------------------|--------------------------------------------------------------------------------------------------------------------------------|
| ec-crud-ajax-form-auto-before | [CustomEvent](https://developer.mozilla.org/en-US/docs/Web/API/CustomEvent) (cancelable) | Mode automatique uniquement. Dispatché sur le formulaire lors de sa soumission, avant l'appel de `sendForm`. Peut annuler l'envoi avec `event.preventDefault()` |                                                                                                                                |
| ec-crud-ajax-form-before      | [CustomEvent](https://developer.mozilla.org/en-US/docs/Web/API/CustomEvent) (cancelable) | Dispatché sur `document` au début de `sendForm`. Peut annuler la requête avec `event.preventDefault()`                                                          | <ul><li>event.detail.form (élément HTML du formulaire, `null` si introuvable)</li><li>event.detail.options</li></ul>           |
| ec-crud-ajax-form-complete    | [CustomEvent](https://developer.mozilla.org/en-US/docs/Web/API/CustomEvent)              | Dispatché sur `document` quand la requête a été exécutée et s'est terminée (succès ou erreur). Même fonctionnement que callback `onComplete`                    | <ul><li>event.detail.form (élément HTML du formulaire)</li><li>event.detail.statusText</li><li>event.detail.response</li></ul> |
| ec-crud-ajax-form-cancel      | [CustomEvent](https://developer.mozilla.org/en-US/docs/Web/API/CustomEvent)              | Dispatché sur `document` quand la requête est annulée. Dispatché avant la résolution (valeur nulle) de la promesse retournée par `sendForm`                     | <ul><li>event.detail.form (élément HTML du formulaire, `null` si introuvable)</li></ul>                                        |

Sauf erreur de programmation (voir *Limites* ci-dessous), chaque événement `ec-crud-ajax-form-before` dispatché par
`sendForm` est suivi d'**exactement un** des événements suivants :
* `ec-crud-ajax-form-complete` si la requête a été exécutée (appel à `fetch`), qu'elle aboutisse ou échoue (code HTTP
  d'erreur, erreur réseau, erreur de lecture de la réponse, requête refusée par `fetch` ou vers une autre origine)
* `ec-crud-ajax-form-cancel` si la requête a été annulée (voir les causes ci-dessous)

Une application peut ainsi préparer quelque chose sur `ec-crud-ajax-form-before` (exemple : poser un cookie CSRF de
double-soumission) et le défaire de façon fiable sur `ec-crud-ajax-form-complete` **et** `ec-crud-ajax-form-cancel`.

Causes d'annulation déclenchant `ec-crud-ajax-form-cancel` :
* `event.preventDefault()` sur l'événement `ec-crud-ajax-form-before`
* `event.preventDefault()` sur l'événement `ec-crud-ajax`
* `options.stop = true` dans le callback `onValidate` (exemple : `confirm()` refusé)
* `event.preventDefault()` sur l'événement `ec-crud-ajax-before-send`
* `options.stop = true` dans le callback `onBeforeSend`

Limites (erreurs de programmation) : en cas d'erreur **avant** l'exécution de la requête, ni
`ec-crud-ajax-form-complete` ni `ec-crud-ajax-form-cancel` ne sont dispatchés :
* La promesse retournée par `sendForm` est rejetée :
    * URL vide (`TypeError: Value required: url`). Exemples : `<form>` sans attribut `action` ou avec `action=""`,
      attribut `data-ec-crud-ajax-url=""`, option `url: null`
    * Option `body` d'un type invalide (`TypeError: Bad type for option "body"`), passée à `sendForm` ou par l'attribut
      `data-ec-crud-ajax-body` (exemple : `data-ec-crud-ajax-body="123"`, converti en nombre)
* Une exception est levée de façon synchrone par `sendForm` (aucune promesse n'est retournée) :
    * Callback `onValidate` ou `onBeforeSend` qui lève une exception
    * URL invalide pour `new URL()` (exemple : `action="http://["`). Le callback `onValidate` a alors déjà été exécuté
    * Formulaire introuvable, ou élément qui n'est pas un `<form>`

Les exceptions levées par les écouteurs d'événements ne sont pas propagées et ne modifient pas ce comportement.

La règle suppose également que les callbacks `onError` et `onComplete` ne lèvent pas d'exception. Si c'est le cas
après l'exécution de la requête, `ec-crud-ajax-form-complete` peut être dispatché deux fois (exception dans
`onComplete`) ou jamais (exception dans `onError`), et la promesse retournée par `sendForm` n'est jamais résolue.


### updateDom

Permet la mise à jour du DOM.

```js
import * as ajax from '@ecommit/crud-bundle/js/ajax.js';

//Argument n°1: Element à mettre à jour (sélecteur CSS, élément HTML ou objet jQuery)
//Argument n°2: Méthode de mise à jour
//Argument n°3: Contenu
ajax.updateDom($('#myDiv'), 'update', 'Hello world');
```

Méthodes disponibles pour la mise à jour :

| Méthode | Description                                                             |
|---------|-------------------------------------------------------------------------|
| update  | Modifie le contenu de l'élément par le nouveau contenu                  |
| before  | Ajoute le nouveau contenu avant l'élément                               |
| after   | Ajoute le nouveau contenu après l'élément                               |
| prepend | Modifie le contenu de l'élément en ajoutant le nouveau contenu au début |
| append  | Modifie le contenu de l'élément en ajoutant le nouveau contenu à la fin |

La mise à jour du DOM utilise la fonction [innerHTML](https://developer.mozilla.org/en-US/docs/Web/API/Element/innerHTML)
(méthode `update`) ou [insertAdjacentHTML](https://developer.mozilla.org/en-US/docs/Web/API/Element/insertAdjacentHTML)
(autres méthodes : le contenu existant est conservé). Si le nouveau contenu contient des balises `<script>`, celles-ci ne seront
pas exécutées. Cependant, cela ne protège pas contre les failles XSS. [En savoir plus](https://developer.mozilla.org/en-US/docs/Web/API/Element/innerHTML#security_considerations)

**Événements :**

| Événement                      | Objet                                                                                    | Description                                                                                                                                                                                                            | Propriétés disponibles                                                                                                             |
|--------------------------------|------------------------------------------------------------------------------------------|------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------|------------------------------------------------------------------------------------------------------------------------------------|
| ec-crud-ajax-update-dom-before | [CustomEvent](https://developer.mozilla.org/en-US/docs/Web/API/CustomEvent) (cancelable) | Dispatché sur l'élément à mettre à jour (remonte jusqu'à `document`), avant la mise à jour. Peut annuler la mise à jour avec `event.preventDefault()`, ou modifier `event.detail.updateMode` et `event.detail.content` | <ul><li>event.detail.element (élément HTML à mettre à jour)</li><li>event.detail.updateMode</li><li>event.detail.content</li></ul> |
| ec-crud-ajax-update-dom-after  | [CustomEvent](https://developer.mozilla.org/en-US/docs/Web/API/CustomEvent)              | Dispatché sur l'élément mis à jour (remonte jusqu'à `document`), après la mise à jour                                                                                                                                  | <ul><li>event.detail.element (élément HTML mis à jour)</li><li>event.detail.updateMode</li><li>event.detail.content</li></ul>      |
