---
id: "01KKEW27JNW86X1D1J2A25AB7D"
title: "PHP 8.6 release date, features, and upgrade checks"
slug: "php-86"
author: "benjamincrozat"
description: "PHP 8.6 shipped November 19, 2026. See five examples tested on stable PHP 8.6.0, what changed in sessions, and what to check before upgrading."
categories:
  - "php"
published_at: 2025-12-07T17:33:00Z
modified_at: 2026-12-07T12:25:43Z
serp_title: null
serp_description: null
canonical_url: null
is_commercial: false
image_disk: "cloudflare-images"
image_path: "images/posts/01KBX0YY1ERYXHAV4T6YPFE21R.jpeg"
sponsored_at: null
---
**PHP 8.6 was released on November 19, 2026.** The feature I wanted to try first was partial function application. For an existing app, I'd check something less exciting first. Cookie defaults can break a login flow, and better JSON errors can break tests that match the old message exactly. [Official PHP 8.6 release](https://www.php.net/releases/8.6/en.php)

I built the stable PHP 8.6.0 archive on macOS and ran the examples below with `php -n`, which ignores my local `php.ini`. I ran the same checks on PHP 8.5.12. This covers the language examples and PHP's built-in session settings.

## What changed in PHP 8.6

### Partial function application removes tiny wrappers

[Partial function application](https://wiki.php.net/rfc/partial_function_application_v2) lets you leave one or more arguments open with `?`. PHP returns a closure that accepts the missing values later.

```php
function label(string $prefix, string $value): string
{
    return "$prefix$value";
}

$withVersion = label('PHP ', ?);

echo $withVersion('8.6'), PHP_EOL;
```

PHP 8.6.0 printed:

```text
PHP 8.6
```

The same file failed to parse on PHP 8.5.12 because `?` was not valid in that argument position. For more syntax and edge cases, see my [partial function application guide](/partial-function-application-php-86).

### Readonly properties can declare defaults

PHP 8.6 allows a readonly property to have a default value:

```php
final class RetryPolicy
{
    public readonly int $maxAttempts = 3;
}

echo (new RetryPolicy())->maxAttempts, PHP_EOL;
```

PHP 8.6.0 printed `3`. PHP 8.5.12 stopped with `Readonly property RetryPolicy::$maxAttempts cannot have default value`.

This is useful for immutable value objects whose default is part of the type itself. The [readonly property defaults RFC](https://wiki.php.net/rfc/readonly_property_defaults) keeps one important limit: a default object still has its own mutable state unless that object is designed to be immutable.

### `clamp()` keeps values inside a range

The new [`clamp()` function](https://wiki.php.net/rfc/clamp_v2) returns the value when it is within the bounds, or the nearest bound when it is outside them.

```php
echo clamp(120, 1, 100); // 100
```

I got `100` on PHP 8.6.0. Invalid bounds, where the minimum is greater than the maximum, throw a `ValueError`.

`clamp()` accepts `mixed`, so it follows PHP's normal comparison rules. Use clearly comparable values instead of treating it as an integer-only helper.

### Parameter doc comments are available through reflection

PHP 8.6 preserves a doc comment attached directly to a function parameter and exposes it through `ReflectionParameter::getDocComment()`.

```php
function acceptsPort(/** @var int<1, 65535> */ int $port): int
{
    return $port;
}

$parameter = (new ReflectionFunction('acceptsPort'))->getParameters()[0];

echo trim($parameter->getDocComment());
```

PHP 8.6.0 returned:

```text
/** @var int<1, 65535> */
```

The [parameter doc comments RFC](https://wiki.php.net/rfc/parameter-doccomments) is mainly useful to static analysis, dependency injection, serialization, and other tools that inspect signatures.

### JSON errors now point to the broken location

The official [PHP 8.6 upgrading notes](https://github.com/php/php-src/blob/php-8.6.0/UPGRADING) document better locations in JSON errors. This test uses invalid JSON with a trailing comma:

```php
try {
    json_decode("{\n  \"name\": \"PHP 8.6\",\n}", flags: JSON_THROW_ON_ERROR);
} catch (JsonException $exception) {
    echo $exception->getMessage();
}
```

PHP 8.6.0 reported:

```text
Syntax error near location 3:1
```

That is much more useful than a plain `Syntax error` when the payload spans many lines.

### Session defaults are safer and may change behavior

PHP 8.6 changes three built-in session defaults. I compared clean `php -n` runs so local `php.ini` files could not affect the result:

| Setting | PHP 8.5.12 | PHP 8.6.0 |
| --- | --- | --- |
| `session.use_strict_mode` | `0` | `1` |
| `session.cookie_httponly` | `0` | `1` |
| `session.cookie_samesite` | empty | `Lax` |

These defaults reject unknown session IDs when the session handler supports strict mode, hide the session cookie from JavaScript, and restrict when the browser sends it across sites. If your app relies on its session during an external login callback or a cross-site form submission, test that whole flow. [Secure session defaults RFC](https://wiki.php.net/rfc/session_security_defaults)

Framework configuration can override PHP's defaults. Check what your app actually sends in its `Set-Cookie` response header.

## How I'd upgrade an existing app

1. **Check the locked dependencies.** Run `composer prohibits php 8.6.0 --locked`. In the 8.6 environment, run `composer check-platform-reqs` to check the real PHP binary and extensions.
2. **Run the same suite on both versions.** Start with a passing run on PHP 8.5. Then run the suite on 8.6 with deprecations visible. If a JSON assertion now fails, check whether you were asserting the exact exception message.
3. **Try the flows that use a session.** Log in, complete the return trip from your sign-in provider, and try any embedded forms that depend on the session. Check both the framework's cookie settings and what the browser received.
4. **Read the migration notes for the extensions you ship.** PHP 8.6 also deprecates `spl_object_hash()` and other patterns the toy examples won't expose. [PHP 8.6 migration guide](https://www.php.net/manual/en/migration86.php)

I would move production after those checks pass on the same extensions and settings the server uses. If you need to stay on 8.5 while you update a dependency, it still gets active fixes through December 31, 2027. [Current PHP versions and support dates](/latest-php-version)
