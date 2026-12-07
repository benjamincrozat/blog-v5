---
id: "01KKEW275Z8QCA298G8Z5CAEC5"
title: "Laravel 419 Page Expired: fixes that work"
slug: "419-page-expired-laravel"
author: "benjamincrozat"
description: "Reproduce and fix Laravel 419 Page Expired. Use the browser to check the CSRF token, session cookie, and Sanctum requests."
categories:
  - "laravel"
  - "security"
published_at: 2023-06-25T22:00:00Z
modified_at: 2026-12-07T12:25:43Z
serp_title: null
serp_description: null
canonical_url: null
is_commercial: false
image_disk: "cloudflare-images"
image_path: "images/posts/01K29KAP8DWT3PCD8NPJ5AYEPE.png"
sponsored_at: null
---
**Laravel's 419 Page Expired usually means the request reached the CSRF token check and Laravel couldn't match it to the session.** That token helps Laravel check that your form belongs to the session that sent it. Open your browser's Network tab before editing any config. You're looking for the failed request, what token it sent, and whether it carried the session cookie.

## Reproduce the 419 in a Laravel 13 form

I tried this on Laravel 13.45.0 over plain HTTP on a local `.test` hostname. I submitted a Blade form without `@csrf` and got **419 Page Expired**. I added `@csrf` and submitted the same form again. It returned **200** and saved the form.

```blade
<form method="POST" action="/csrf-demo">
    @csrf
    <button>Submit with a token</button>
</form>
```

`@csrf` renders a hidden input named `_token`. The browser sends it with the form. Laravel checks it against the token in the session.

Here's the Laravel 13 detail that can make this confusing. The `PreventRequestForgery` middleware checks the browser's `Sec-Fetch-Site` header first. If it sees a trusted same-origin request, it can accept it without checking the token. If origin verification doesn't pass, the default is to check the token. That's the path I hit on the local HTTP site. Keep `@csrf` in your Blade forms so they work on that path too. [Laravel 13 request forgery protection](https://laravel.com/docs/13.x/csrf)

## Find the part that failed

1. **Find the failed request.** Open DevTools → Network, leave it open, and submit again. Select the `POST` that returned 419.
2. **Look for the token.** A Blade form should have `_token` in the request payload. A JavaScript request may send `X-CSRF-TOKEN` or `X-XSRF-TOKEN` in the headers instead.
3. **Look for the session cookie.** A request can have a token and still fail if the browser leaves out the session cookie. Check the actual request cookies and any warning the browser shows next to them.
4. **Reload and try once more.** If the fresh page works, the old tab likely held a token from an expired or regenerated session. If the fresh page still fails, follow whichever piece was missing.

## If the session cookie is missing or keeps changing

Start with the exact request URL. Is the form posting to the same host you used to load it? `localhost` and `127.0.0.1` are different cookie hosts. Check the cookie's domain, whether it requires HTTPS, and its `SameSite` setting against where the request comes from. The response's `Set-Cookie` header and the browser's cookie warnings tell you what was actually sent and accepted.

If the cookie arrives but the session seems to reset on every request, look at where Laravel stores sessions. A file session lives on the server that wrote it. With several app servers, check whether they use the same session store and `APP_KEY`. If this started right after a config change, check the deployed values and [rebuild Laravel's config cache](/laravel-clear-cache) from that environment.

## If only a JavaScript request fails

For a same-origin request, check how your client sends its token. `X-CSRF-TOKEN` carries the token from the page. `X-XSRF-TOKEN` carries the value from Laravel's `XSRF-TOKEN` cookie. The header and the session cookie have to reach the server on the same request. [Laravel's CSRF header examples](https://laravel.com/docs/13.x/csrf)

With a Sanctum SPA, start by checking that the browser successfully requests `/sanctum/csrf-cookie` before login. Then check that the login request includes the cookies and the token header. For an app and API on different subdomains, follow Sanctum's setup for stateful domains and credentialed requests. [Laravel 13 Sanctum SPA authentication](https://laravel.com/docs/13.x/sanctum#spa-authentication)

I start with the request in the browser because it tells me where to look. A missing form field, an old tab, and a cookie the browser refused can all end up on the same 419 screen.
