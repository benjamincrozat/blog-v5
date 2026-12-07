---
id: "01KM5MRH8AV63PMH55FRWJ0V73"
title: "Latest PHP version: current release and support status"
slug: "latest-php-version"
author: "benjamincrozat"
description: "See the latest stable PHP release, which PHP versions are supported, and what to check before you upgrade."
categories:
  - "php"
published_at: 2026-03-20T12:50:44Z
modified_at: 2026-12-07T12:25:43Z
serp_title: null
serp_description: null
canonical_url: ""
is_commercial: false
image_disk: "cloudflare-images"
image_path: "images/posts/generated/latest-php-version.png"
sponsored_at: null
---
**PHP 8.6.0 is the latest stable PHP release as of December 7, 2026.** It shipped on November 19. If you're starting a project, I'd pick PHP 8.6 once your host, extensions, and Composer packages support it. [PHP release index](https://www.php.net/releases/)

## Which PHP versions are still supported?

| PHP branch | Active fixes through | Security fixes through | Status on December 7, 2026 |
| --- | --- | --- | --- |
| 8.6 | December 31, 2028 | December 31, 2030 | Active |
| 8.5 | December 31, 2027 | December 31, 2029 | Active |
| 8.4 | December 31, 2026 | December 31, 2028 | Active |
| 8.3 | Ended December 31, 2025 | December 31, 2027 | Security fixes only |
| 8.2 | Ended December 31, 2024 | December 31, 2026 | Security fixes only |

Active support includes bug fixes. The security-only period covers critical security fixes. PHP 8.1 and earlier have reached end of support. [PHP support schedule](https://www.php.net/supported-versions.php)

## Which PHP version should you use?

- **Starting from scratch?** Pick PHP 8.6 if your stack is ready for it.
- **Already on PHP 8.5?** You've still got active support. Run your app's tests on 8.6 before you switch production.
- **Still on PHP 8.2?** Put the upgrade on your list now. Security support ends December 31, 2026.

I would check the version your actual app runs before changing anything. `php -v` tells you about your terminal. Your website may be running a different binary under PHP-FPM, Apache, or Docker. [How to check the PHP version your app uses](/check-php-version)

For an existing Composer project, check what the lock file allows and verify the machine you're deploying on.

```bash
composer prohibits php 8.6.0 --locked
composer check-platform-reqs
```

The first command finds locked packages whose PHP constraints would block 8.6.0. The second checks the PHP binary and extensions in the environment where you run it.

If 8.6 is your next move, start with the [features and upgrade checks I ran on PHP 8.6.0](/php-86).
