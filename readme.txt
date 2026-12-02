=== Make It Flow – Website Audit, SEO & Security Checker ===
Contributors: makeitflow
Tags: website audit, seo checker, security check, site health, page speed
Requires at least: 5.8
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Audit your WordPress site from the dashboard: instant SEO and security health checks, plus a full speed, SEO, security and email audit with fixes.

== Description ==

**Make It Flow – Website Audit, SEO & Security Checker** tells you what is holding your site back, in plain language, with the fix next to each problem.

It works in two layers:

= 1. Instant WordPress health checks (no account) =

As soon as you activate the plugin, the **Make It Flow** page checks your own install. These checks only read your settings, so they are instant, add no load to your site and send nothing anywhere:

* **Search engine visibility** – a big warning if "Discourage search engines from indexing this site" is switched on.
* **HTTPS and site address** – your WordPress and Site Address use HTTPS and the same host.
* **Permalinks** – flags the plain `?p=123` structure.
* **XML sitemap** – WordPress's built-in sitemap is on, or your SEO plugin provides one.
* **robots.txt** – a robots.txt file exists or WordPress can serve one.
* **Debug output** – PHP errors are not being shown to visitors.
* **"admin" username** – no administrator uses the most-guessed login.
* **PHP and WordPress versions** – outdated PHP, or a WordPress update waiting.
* **Pending updates** – how many plugin and theme updates are available.
* **Site icon** – a favicon is set.

= 2. Full website audit (free Make It Flow account) =

Connect a free [Make It Flow](https://makeitflow.si/wordpress-plugin) account and click **Run audit**. Make It Flow's servers check your home page from the outside, the way visitors and search engines see it, and the plugin shows:

* an **overall score** and grade,
* a **grade per category**: performance (page speed and Core Web Vitals), SEO, security (HTTPS, TLS and security headers), DNS and email (SPF, DKIM, DMARC), plus AI search readiness and accessibility where available,
* the **top issues to fix**, each with the explanation and, where there is one, a **copy-paste fix** such as the exact DNS record or server header (with Apache and Nginx snippets),
* a link to the **full report** on makeitflow.si with every check.

The audit runs on Make It Flow's servers, not yours, so it does not slow your site down. The free plan includes several audits per day. The last result is saved, and a **dashboard widget** shows your score and health check count at a glance.

= Who it is for =

Site owners, bloggers, small businesses, freelancers and agencies who want a quick, honest health check without learning a complex SEO suite. It works alongside SEO plugins such as Yoast SEO or Rank Math rather than replacing them.

= What it does not do =

It does not change your settings, edit files, crawl every page of your site or check broken links. Everything it finds comes with instructions; you stay in control of every change.

== Installation ==

1. In your WordPress dashboard go to **Plugins → Add New**, search for "Make It Flow" and click **Install Now**, then **Activate**. (Or upload the plugin folder to `/wp-content/plugins/` and activate it.)
2. Open **Make It Flow** in the admin menu to see the health checks.
3. For the full audit, click **Connect free Make It Flow account**, sign up or sign in on makeitflow.si, approve the connection and you are sent back to WordPress.
4. Click **Run audit**.

== Frequently Asked Questions ==

= Is it free? =

Yes. The plugin is free and the health checks need no account. The full audit needs a free Make It Flow account, which includes several audits per day. Paid Make It Flow plans exist for agencies and heavy users, but nothing in the plugin requires one.

= Will it slow down my site? =

No. The health checks only read settings WordPress already has, and only on the plugin's own admin page and the dashboard widget. The full audit runs on Make It Flow's servers. Nothing is added to your public pages.

= What data is sent to Make It Flow? =

Nothing until you act. When you connect, your site address is sent so the account can be linked to it. When you run an audit, your home page address is sent and the result is read back. Anonymous usage statistics are **off by default** and only sent if you tick the box in Settings. See "External services" below for the full detail.

= Can the connection be used to audit other sites or read my account? =

No. The access token stored in your WordPress database only works for starting and reading audits of the site it was connected from. It cannot audit other sites, read your other reports or use the Make It Flow API.

= Can I use it on a local or staging site? =

The health checks work anywhere. The full audit needs an address that can be reached from the internet, so it cannot check sites on localhost or a private network.

= Does it work with Yoast SEO, Rank Math or other SEO plugins? =

Yes. It detects their sitemaps and does not change any of their settings.

= How do I disconnect? =

Go to **Make It Flow → Settings** and click **Disconnect**, or disconnect the site from your Make It Flow account at makeitflow.si/wordpress/connect. Deleting the plugin also revokes the token.

= What happens when I delete the plugin? =

All of its settings, the stored audit and the access token are removed from your database, and the token is revoked on Make It Flow.

== External services ==

This plugin connects to **Make It Flow** (https://makeitflow.si), a website audit service run by the plugin's author, to provide the optional full website audit and, only if you opt in, anonymous usage statistics. The local health checks never contact any external service.

What is sent, and when:

* **When you click "Connect free Make It Flow account"**: your browser is sent to `https://makeitflow.si/wordpress/connect` with your site address (home URL), the address of the plugin's admin page to return to, and a random one-time value. After you approve, your site sends that one-time code, the random value and your site address to `https://makeitflow.si/api/wordpress/token` and receives an access token, which is stored in your WordPress database.
* **When you click "Run audit"** (and while the page waits for the result): your site sends its home page address and the access token to `https://makeitflow.si/api/wordpress/audit` and reads the result from the same service. Make It Flow then fetches your public home page and checks your domain's public DNS records, as any visitor or search engine could.
* **When you click "Disconnect" or delete the plugin while connected**: the access token is sent to `https://makeitflow.si/api/wordpress/token` so it can be revoked.
* **Only if you tick "Share anonymous usage statistics" in Settings (off by default)**: a one-way SHA-256 hash of your site address (not the address itself), the event (install, activate, deactivate, uninstall or a weekly "active" ping), the plugin version, WordPress version, PHP version (major.minor) and site language are sent to `https://makeitflow.si/api/wordpress/event` when you opt in, when the plugin is activated, deactivated or deleted, and once a week. No IP address, email address or content is stored with these events. If you also connect your site, Make It Flow can match the hash to your connected site.

The Make It Flow account you create is subject to Make It Flow's terms and privacy policy:

* Terms of service: https://makeitflow.si/terms
* Privacy policy: https://makeitflow.si/privacy

== Screenshots ==

1. The Make It Flow page: overall score, category grades and the top issues with copy-paste fixes.
2. WordPress health checks that work without an account.
3. The dashboard widget with your latest score.
4. Settings: connect or disconnect your account and the usage statistics opt-in (off by default).
5. Approving the connection on makeitflow.si.

== Changelog ==

= 1.0.0 =
* First release: local WordPress health checks, full website audit with a free Make It Flow account, dashboard widget, opt-in usage statistics.

== Upgrade Notice ==

= 1.0.0 =
First release.
