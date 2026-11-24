# PHP MVC Framework Core

[![CI](https://github.com/okarabudka/php-mvc-framework-core/actions/workflows/ci.yml/badge.svg)](https://github.com/okarabudka/php-mvc-framework-core/actions/workflows/ci.yml)

A small MVC framework core written from scratch: router, request and response, models with validation, views with
layouts, form helpers, migrations, sessions and middleware. It is a Composer library with no runtime dependencies
besides PDO. [php-mvc-framework](https://github.com/okarabudka/php-mvc-framework) is a complete application built
on it.

## Why it exists

Frameworks such as Laravel and Symfony hide a lot of machinery behind a few lines of configuration. This project
builds that machinery by hand to show how it fits together: how a front controller turns a URL into a controller
call, how a model validates input and writes itself to the database, how a template ends up inside a layout, and
where middleware and sessions hook in.

It is also a refactoring case study. I wrote the first version in May 2023 as a learning project, together with the
demo application, and refactored it in 2026, step by step and in small commits, to the way I would build it today.
The 2023 code is kept as the tag
[`2023-original`](https://github.com/okarabudka/php-mvc-framework-core/tree/2023-original); the full change is one
click away:
[compare `2023-original` with `main`](https://github.com/okarabudka/php-mvc-framework-core/compare/2023-original...main).
The table under [Refactoring steps](#refactoring-steps) links each problem in the 2023 code to the commit that solved
it and says why.

## What you get

**A complete request cycle in a few hundred lines.** `Application` wires the services together, `Router` maps
`GET`/`POST` paths to views, controller actions or closures, and errors become a rendered error page with the right
status code: 404 and 403 for the framework's HTTP exceptions, a logged 500 for everything else.

**Models with validation.** Rules `required`, `email`, `min`, `max`, `match` and `unique`, labels and per-field error
messages. `loadData()` fills only the model's declared public properties and converts values to their types, so
request data cannot cause a `TypeError`.

**Active-record persistence.** `DbModel::save()` and `findOne()` on PDO with bound parameters, and a migration
runner that records applied migrations. MySQL and SQLite are supported.

**Views and forms that escape output.** Templates are plain PHP, rendered inside a layout chosen per controller.
Form fields print Bootstrap markup with the value and the first error, HTML-escaped; password fields never print the
submitted value.

**CSRF protection that cannot be forgotten.** `Application::run()` rejects every POST request without the session's
token with 403, before any controller runs. `Form::begin()` adds the token to every form that does not use GET.

**Sessions, flash messages and middleware.** The session cookie is `HttpOnly` and `SameSite=Lax`, and the session id
changes on login and logout. Flash messages live for exactly one following request. `AuthMiddleware` limits controller
actions to logged-in users.

**Quality checks.** PHPUnit tests for every component on in-memory SQLite, PHPStan at level
max including the tests, PHP CS Fixer (PER-CS) and a secret scan run in GitHub Actions on PHP 8.5.

## How to use it

```bash
composer require okarabudka/php-mvc-framework-core
```

A minimal application needs a front controller, a layout and a view:

```php
<?php // public/index.php

declare(strict_types=1);

use App\Models\User;
use Okarabudka\PhpMvcCore\Application;

require __DIR__ . '/../vendor/autoload.php';

$app = new Application(dirname(__DIR__), [
    'userClass' => User::class, // extends Okarabudka\PhpMvcCore\UserModel
    'db' => ['dsn' => 'sqlite:' . dirname(__DIR__) . '/app.sqlite'],
]);

$app->router->get('/', 'home');                                    // views/home.php
$app->router->get('/hello', fn () => 'Hello');                     // a closure
$app->router->post('/contacts', [ContactController::class, 'store']); // a controller action

$app->run();
```

```php
<!-- views/layouts/main.php -->
<html><head><title><?= htmlspecialchars($this->title) ?></title></head>
<body><?= $content ?></body></html>
```

```php
<!-- views/home.php -->
<?php $this->title = 'Home'; ?>
<h1>Welcome</h1>
```

Errors are rendered with `views/_error.php`, which receives the `$exception`.

Forms opened with `Form::begin()` carry the CSRF token; a form written by hand prints `Form::csrfField()`:

```php
<?php $form = Form::begin('/contacts', 'post'); ?>
<?= $form->field($model, 'email') ?>
<?= $form->textareaField($model, 'body') ?>
<button type="submit">Send</button>
<?= Form::end() ?>
```

Controllers extend `Controller`, return the rendered view and can register middleware:

```php
final class ProfileController extends Controller
{
    public function __construct()
    {
        $this->registerMiddleware(new AuthMiddleware(['show']));
    }

    public function show(Request $request, Response $response): string
    {
        return $this->render('profile', ['user' => Application::$app->user]);
    }
}
```

Migrations are classes `Migrations\<file name>` in `migrations/` that implement `Db\Migration`. Apply them with
`$app->db->applyMigrations()`, for example from a small `migrations.php` script.

### Upgrading

Version 3 requires a CSRF token on every POST and prints the page in layouts from `$content`; see
[upgrading from 2.x](CHANGELOG.md#upgrading-from-2x). Version 2 is published under a new name and namespace; see
[upgrading from 1.x](CHANGELOG.md#upgrading-from-1x).

### Development

You need Docker and make; PHP runs in a container.

| Target          | What it does                                      |
|-----------------|---------------------------------------------------|
| `make install`  | Build the PHP 8.5 image and install dependencies  |
| `make test`     | Run the PHPUnit tests                             |
| `make coverage` | Run the tests with a coverage report              |
| `make stan`     | Run PHPStan (level max, sources and tests)        |
| `make cs`       | Check code style                                  |
| `make fix`      | Fix code style                                    |
| `make check`    | Code style, PHPStan and tests                     |
| `make help`     | List all targets                                  |

## Refactoring steps

In order of the commits. Versions 1.x are the 2023 code, 2.0.0 the modernised library, 3.0.0 the security release.

| # | Problem in the 2023 code | What was done | Why | Commit |
|---|--------------------------|---------------|-----|--------|
| 1 | Duplicate classes: `Database` and `DbModel` in the root and in `db/`, plus an unused `Form\Field` | Removed the copies | Two versions of one class invite fixes in the wrong one | [5ce3dc5](https://github.com/okarabudka/php-mvc-framework-core/commit/5ce3dc5887afb6c850ab4340020abd353c989057) |
| 2 | Directories `db/`, `form/` while the namespaces are `Db`, `Form`: autoloading only worked on case-insensitive file systems | Sources moved to `src/` with directories cased like the namespaces | The library could not be used on Linux | [6e81db2](https://github.com/okarabudka/php-mvc-framework-core/commit/6e81db2d27549beb5a5041ab775c7a61eb555436) |
| 3 | No tests, no static analysis, no code style | PHPUnit, PHPStan, PHP CS Fixer (PER-CS) and a Makefile that runs them in a PHP 8.5 container | A safety net before behaviour is changed | [2eaedec](https://github.com/okarabudka/php-mvc-framework-core/commit/2eaedecb49e1a375c2709500f14ef9cdfce87199) |
| 4 | No types; input "sanitised" with `FILTER_SANITIZE_SPECIAL_CHARS` while form fields printed values unescaped | `strict_types` and native types everywhere; raw input, escaping on output; `loadData()` fills only declared properties | Escaping belongs to the output context: encoding the input changed passwords and still left the fields open to XSS | [5541b1f](https://github.com/okarabudka/php-mvc-framework-core/commit/5541b1f9ae6b08361419862aee73192e222a4de0) |
| 5 | `findOne()` with two conditions built `a = :aAND b = :b` | Conditions joined with `' AND '` | Every query with more than one condition was invalid SQL | [67ff344](https://github.com/okarabudka/php-mvc-framework-core/commit/67ff3447a24d9ccfc943708239c2d3665a7497f0) |
| 6 | The migration log printed the month (`m`) where the minutes (`i`) were meant | Fixed the format | A log with wrong times is worse than none | [6ab8099](https://github.com/okarabudka/php-mvc-framework-core/commit/6ab80993729e77a4ad1816e52393db7f38109389) |
| 7 | Migration names concatenated into SQL | Bound as parameters | No value is ever part of SQL text | [f8a41e3](https://github.com/okarabudka/php-mvc-framework-core/commit/f8a41e3f05711305af9e6776c778a31dc0d12a78) |
| 8 | `findOne()` returned `false`; the session of a deleted user crashed every request with a `TypeError` | Returns `null`; such a user is a guest | One stale session must not take the site down | [13a6e3d](https://github.com/okarabudka/php-mvc-framework-core/commit/13a6e3da4bfd3e8a8764c60310bb4cdca2fd808c) |
| 9 | The exception code was sent as HTTP status: `0`, or `'42S02'` for a `PDOException` | 404/403 for HTTP exceptions, a logged 500 for everything else | Unexpected errors must be logged, not turned into broken responses | [a564396](https://github.com/okarabudka/php-mvc-framework-core/commit/a564396e953163deb936782f3a5ae1afb78afd88) |
| 10 | Templates loaded with `include_once`: rendering one twice returned an empty string | `include` | A partial or layout must render as often as needed | [07e028f](https://github.com/okarabudka/php-mvc-framework-core/commit/07e028fa275a210976749b39212306b2ed2557d3) |
| 11 | The textarea lost its value after a validation error | Keeps the value | Users must not retype their message | [b3bb078](https://github.com/okarabudka/php-mvc-framework-core/commit/b3bb0788a6e70fe5f071ec35685edd1049494e6a) |
| 12 | The `unique` rule called the instance method `tableName()` statically | Called on an instance | An `Error` since PHP 8: registration crashed | [13f36b8](https://github.com/okarabudka/php-mvc-framework-core/commit/13f36b8df39137e1a5abe0675f43f17f5aa3cbaa) |
| 13 | `save()` did not fill the primary key | `lastInsertId()` is written back | A new user can be logged in directly | [0807342](https://github.com/okarabudka/php-mvc-framework-core/commit/0807342470b2b6267763b52eb81580fa55eae97e) |
| 14 | `mixed` and unknown types everywhere | PHPStan at level max with strict rules | Machines check what reviewers should not have to | [ad55f0d](https://github.com/okarabudka/php-mvc-framework-core/commit/ad55f0d1acaaac0fdc236ceeb2fb40aac54a6aca) |
| 15 | No tests | Tests for router, request, response, models, forms, views, database and middleware on SQLite | Every later fix starts with a failing test | [4549cd2](https://github.com/okarabudka/php-mvc-framework-core/commit/4549cd29889bc1e0e2773807e3dfef1a1fb0254c) |
| 16 | Nothing ran the checks automatically | GitHub Actions: code style, PHPStan, tests with coverage, gitleaks; Dependabot | Every push is verified the same way | [26befb3](https://github.com/okarabudka/php-mvc-framework-core/commit/26befb39370afce84f43bb37c868621efe51c9b1) |
| 17 | The layout was rendered first and every `{{content}}` in it replaced, also one typed by a user | Layouts print `$content` | User input must never be interpreted as template syntax | [409dda1](https://github.com/okarabudka/php-mvc-framework-core/commit/409dda1bf1f650372a7d8faf4391afb7406588ee) |
| 18 | Password fields printed the submitted password back into the HTML | Password fields stay empty | Passwords must not end up in page sources, caches or the history | [608cdad](https://github.com/okarabudka/php-mvc-framework-core/commit/608cdad6e6eb30a5b6284a3740e300d3eced9aed) |
| 19 | A template that threw left its output in an open buffer, in front of the error page | `try`/`finally` around the include | Half a page must not leak into an error response | [198fc59](https://github.com/okarabudka/php-mvc-framework-core/commit/198fc594ac8c2d2c03c8e0dd84bbe79a6f8a61ba) |
| 20 | `min`/`max` counted bytes: `Ö` passed a minimum of 2 | `mb_strlen()` | Users count characters, not UTF-8 bytes | [a352af9](https://github.com/okarabudka/php-mvc-framework-core/commit/a352af990710d86fa091b2086fe723724713282e) |
| 21 | `findOne()` wrote the keys of its conditions into SQL unchecked | Only plain identifiers are accepted | Column names cannot be bound, so they must be validated | [e69f791](https://github.com/okarabudka/php-mvc-framework-core/commit/e69f791fc6fed17a6670a7756f4d6e39e8bc099d) |
| 22 | **Session fixation:** the session id did not change on login; the cookie was readable by JavaScript | New id on login and logout; `HttpOnly`, `SameSite=Lax`, strict mode | A planted session id must not become a logged-in session | [2e1f4c9](https://github.com/okarabudka/php-mvc-framework-core/commit/2e1f4c978a8420b06aa5592fc7cb16b55c2bcc79) |
| 23 | **No CSRF protection:** any site could submit forms in a logged-in user's name | Synchronizer token per session, checked centrally for every POST with `hash_equals()`; `Form::begin()` adds it | A central check cannot be forgotten by a single action | [4219a1e](https://github.com/okarabudka/php-mvc-framework-core/commit/4219a1edbf96d1508230f9d0362e31407f269df3) |

Kept on purpose: the Yii-like API (`Application::$app`, active-record models, `Form::begin()`), so applications
written against 1.x need the documented upgrade steps and not a rewrite.

## Architecture

```
Application ── Request, Response, Session, View, Router, Database, current user
     │
     └─ run() ─▶ Router::resolve()
                    ├─ 'view'                 ─▶ View::renderView()
                    ├─ [Controller, 'action'] ─▶ middlewares ─▶ action(Request, Response)
                    └─ callable               ─▶ callable(Request, Response)
                 exception ─▶ status code + views/_error.php
```

| Path              | Contents                                                                      |
|-------------------|-------------------------------------------------------------------------------|
| `src/`            | `Application`, `Router`, `Request`, `Response`, `Controller`, `Model`, `UserModel`, `View`, `Session` |
| `src/Db/`         | `Database` (PDO and migration runner), `DbModel` (active record), `Migration` |
| `src/Form/`       | `Form`, `InputField`, `TextareaField`                                         |
| `src/Middlewares/`| `BaseMiddleware`, `AuthMiddleware`                                            |
| `src/Exception/`  | `HttpException`, `NotFoundException`, `ForbiddenException`                    |
| `tests/`          | PHPUnit tests with fixture views and migrations                              |

Services are reachable through the static `Application::$app`, as in Yii 2. It keeps the code short and is the main
trade-off of the design: tests create a fresh `Application` for each case.

## Versioning

Semantic versioning. Released tags are never moved or rewritten. 1.x was published as `akrbdk/php-mvc-framework-core`
with the namespace `Akrbdk\PhpMvcCore`; those versions stay installable but receive no changes.

## Status

Maintained as a refactoring case study. It is a teaching framework, not one for production: there is no dependency
injection container, no rate limiting and no password reset.

## License

MIT, see [LICENSE](LICENSE).
