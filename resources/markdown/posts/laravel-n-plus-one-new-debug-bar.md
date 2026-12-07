---
id: "01M987F4R38NBSNW34J05S7MT8"
title: "How I found and fixed an N+1 query in Laravel"
slug: "laravel-n-plus-one-new-debug-bar"
author: "benjamincrozat"
description: "I used the New Debug Bar and its MCP tools to trace 20 repeated Laravel queries. See the one-line fix and run the same demo."
categories:
  - "laravel"
  - "tools"
published_at: 2026-12-07T12:25:43Z
modified_at: null
serp_title: null
serp_description: null
canonical_url: null
is_commercial: false
image_disk: "cloudflare-images"
image_path: "images/posts/01M1PMB4Z33385RH944ATY1RSN.png"
sponsored_at: null
---
I loaded a page with 20 books and their authors. The page looked fine. The New Debug Bar showed **21 SQL queries**. Adding `with('author')` took it down to **2**, with the same 20 books on screen.

I wanted a small example I could run twice and show two ways. I opened the query inspector in the browser, then read the same saved request with the tools a coding agent gets. [Run the example yourself](https://github.com/newdebugbar/newdebugbar/tree/main/examples/n-plus-one)

## What I saw in the browser

The route loads the books with `Book::query()->orderBy('id')->get()`. The Blade view prints each title and reads `$book->author->name`.

```blade
@foreach ($books as $book)
    <li>{{ $book->title }} by {{ $book->author->name }}</li>
@endforeach
```

In the New Debug Bar, I clicked **Queries** and opened the repeated author query. It ran 20 times with different IDs. One query loads the books, then Laravel fetches a related author for every book in the loop. That's the N+1.

[Open the original screenshot of the 21 queries and 20 repeated runs](https://github.com/newdebugbar/newdebugbar/blob/main/examples/n-plus-one/before.jpg).

## What the coding agent saw

I took the profile ID from the request's `X-NewDebugBar-Profile` response header and asked the New Debug Bar's local MCP server for its findings. That connection lets an agent read a saved request directly. The finding pointed at `resources/views/books.blade.php` and said 20 similar queries ran with different values. [New Debug Bar MCP setup](https://newdebugbar.com/docs/mcp)

I checked `inspect-debug-queries` with the same profile ID and the `repeated` filter. Its summary said **21 total queries**, **1 repeated pattern**, and **19 extra executions**. The first author IDs were `1` and `2`. The SQL was the same in both runs.

```sql
select * from "authors" where "authors"."id" = ? limit 1
```

That was enough to open the view and see which expression caused the extra work. A repeated query is a hint. In this case the loop and the changing IDs both pointed to the same thing.

## Load the authors with the books

I changed the route's query and left the Blade loop alone.

```php
$books = Book::query()->with('author')->orderBy('id')->get();
```

Laravel now fetches all the authors in one query with an `IN` clause. It attaches them to the books before the view reaches `$book->author`. That's what Laravel calls eager loading. [Laravel eager loading documentation](https://laravel.com/docs/13.x/eloquent-relationships#eager-loading)

| Same book list | Books query | Author queries | Total SQL queries |
| --- | ---: | ---: | ---: |
| Load each author in the loop | 1 | 20 | 21 |
| Eager load the authors | 1 | 1 | 2 |

Both routes returned HTTP 200 and rendered the same 20 book and author pairs. I ran them on Laravel 13.45.0, PHP 8.5.12, SQLite, and New Debug Bar commit `929d0c8`. The result I care about here is the query count. Timing from a little SQLite app on my Mac won't tell me what your production database will do.

[Open the query inspector screenshot after the fix](https://github.com/newdebugbar/newdebugbar/blob/main/examples/n-plus-one/after.jpg).

If you're looking at this in your own app, load a page with enough real rows for the pattern to show up. Check that the view still renders the same data after the change, then open a fresh query profile. [Read about the New Debug Bar](/new-debug-bar-for-laravel)
