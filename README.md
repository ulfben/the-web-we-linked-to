# [![The Web We Linked To](.wordpress-org/banner-1544x500.png)](https://wordpress.org/plugins/the-web-we-linked-to/)

[![Build and release](https://github.com/ulfben/the-web-we-linked-to/actions/workflows/build-release.yml/badge.svg?branch=main&event=push)](https://github.com/ulfben/the-web-we-linked-to/actions/workflows/build-release.yml)

The Web We Linked To is an independent WordPress plugin that shows readers what an older post was linking to around the time it was published. A link can still work today and lead to a rewritten article, a redesigned site, or a domain with a new owner.

For example, set the minimum age to **10 years**. When a post reaches its tenth anniversary, an outbound link can point to the Wayback Machine capture closest to that post's publication date. The capture must be within **365 days** of publication. When there's no qualifying capture, readers get the original link.

## Installation

Requires WordPress 6.2 and PHP 7.4 or newer.

1. Upload the installable ZIP through **Plugins → Add New Plugin → Upload Plugin** or clone this repository as `wp-content/plugins/the-web-we-linked-to`.
2. Activate **The Web We Linked To**.
3. Open **Settings → The Web We Linked To** and save a minimum age in years. The default, **0**, keeps the plugin off.

Versions through 0.1.1 appear in WordPress as **Wayback Post Links**. To switch to the renamed plugin, deactivate the older copy before activating **The Web We Linked To**. The renamed plugin picks up your age setting and saved archive links. [GitHub releases](https://github.com/ulfben/the-web-we-linked-to/releases)

## How it works

- The plugin scans outbound HTTP and HTTPS hyperlinks in the body of public posts. It skips links to the site's own hostnames and to the Internet Archive.
- WP-Cron handles lookups in batches of up to five URLs every five minutes. On a large blog, existing posts will pick up archive links gradually.
- WordPress substitutes the destination when it displays the post. You can edit the original URL in the post editor, or set the age to **0** to restore the original links across the site. Full-page caches will show the change after a refresh or purge.

The scope is links in post content. Image sources, video embeds, page-builder fields, and other metadata need their own handling.

## How this works with other link plugins

Say a 2016 blog post links to a conference program. The link still works today, but it now shows this year’s program. The Web We Linked To can send readers to a saved copy from around 2016, so they can see the program the post was actually talking about.

The Internet Archive’s Link Fixer and Archivarix Broken Links Recovery help when a link stops working. Link Fixer can also ask the Wayback Machine to save a linked page while it’s still online. [Wayback Machine Link Fixer](https://wordpress.org/plugins/internet-archive-wayback-machine-link-fixer/) · [Archivarix Broken Links Recovery](https://wordpress.org/plugins/archivarix-broken-links-recovery/)

**Running both The Web We Linked To and Link Fixer makes sense.** Link Fixer can help save the pages you link to today. As your posts get older, The Web We Linked To can use those saved copies to show readers what you were pointing to at the time.

## External service and data

When enabled, the plugin sends each eligible outbound URL, including its query string, and the post's UTC publication timestamp to the Internet Archive's Availability API. It adds URL fragments locally. WordPress stores the results and retry times in post metadata. [Wayback Machine Availability API](https://archive.org/help/wayback_api.php) · [Internet Archive terms](https://archive.org/about/terms.php) · [Internet Archive privacy policy](https://archive.org/about/privacy.php)

## License

[GPL-2.0-or-later](LICENSE)

## Releasing

Update the plugin's `Version` and the readme's `Stable tag` to the same `X.Y.Z` version, and add a changelog entry. Commit the changes and push the matching `vX.Y.Z` tag. GitHub Actions builds the installable ZIP, lints it on PHP 7.4, and runs WordPress Plugin Check on the extracted package. Once those checks pass, the workflow creates the GitHub release and attaches that ZIP.
