---
id: "01M987F4R38NBSNW34J05S7MT7"
title: "How to get the current URL path in PHP"
slug: "php-current-url-path"
author: "benjamincrozat"
description: "Get the current request path in PHP without the query string, keep the leading slash, and see the Laravel equivalent."
categories:
  - "php"
published_at: 2023-09-02T22:00:00Z
modified_at: 2026-12-07T12:25:43Z
serp_title: null
serp_description: null
canonical_url: null
is_commercial: false
image_disk: "cloudflare-images"
image_path: "images/posts/pQGjDTu26ZnnLEj.jpg"
sponsored_at: null
---
Take `$_SERVER['REQUEST_URI']` and split it at the first `?`. On `/docs/install?tab=mac`, that gives you `/docs/install`, including the leading slash.

```php
$uri = $_SERVER['REQUEST_URI'] ?? '/';
$path = explode('?', $uri, 2)[0];
```

That's what I'd reach for to highlight an active navigation item or build breadcrumbs in plain PHP. If you want the query string too, keep `$uri`. The [PHP manual lists what the web server puts in `$_SERVER`](https://www.php.net/manual/en/reserved.variables.server.php).

## What PHP gives you on a real request

I ran the snippet through PHP's local web server. The first `?` separates the query string. An encoded question mark (`%3F`) stays in the path.

| Requested URL on the demo host | `$path` |
| --- | --- |
| `/?tab=mac` | `/` |
| `/docs/install?tab=mac` | `/docs/install` |
| `/docs/what%3F?tab=mac` | `/docs/what%3F` |

A browser keeps the fragment (`#requirements`, for example) to itself, so PHP never sees it in the request URI. If you write the path into HTML, escape it like any other value from the request.

## Get the same path in Laravel

Laravel already has the request object. In a controller that receives an `Illuminate\Http\Request`, use `$request->getPathInfo()` for the leading slash, or `$request->path()` when you want Laravel's trimmed form.

```php
$request->getPathInfo(); // /docs/install
$request->path();        // docs/install
```

Both calls give you `/` on the homepage. The [Laravel request documentation](https://laravel.com/docs/13.x/requests#retrieving-the-request-path) describes `path()` and the related URL methods.

If you're starting with a full URL from a database, config file, or API, use [`parse_url()` to pull out its path](/php-parse-url). Here, the web server already gave you the current request URI.
