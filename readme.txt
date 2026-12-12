=== The Web We Linked To ===
Contributors: ulfben
Tags: wayback machine, internet archive, link rot, external links
Requires at least: 6.2
Requires PHP: 7.4
Tested up to: 7.2
Stable tag: 0.1.2
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/old-licenses/gpl-2.0.html

Show archived copies of the external pages your posts linked to, from around the time you published.

== Description ==

Old links can lead to redesigned sites, repurposed domains, or updated articles. The Web We Linked To is an independent plugin that helps readers see the pages your posts originally referred to.

Set a minimum age in **Settings > The Web We Linked To**. For example, entering **10** applies to posts as they reach their tenth anniversary. WordPress checks outbound HTTP and HTTPS links in those posts and displays a link to the closest Wayback Machine snapshot within 365 days of publication, even if the linked page still loads. Readers see the original link when there's no qualifying capture.

The plugin looks for existing captures in the Internet Archive. Link substitutions happen when WordPress displays the post, so you can turn them off at any time and restore the original links.

== Installation ==

1. Install and activate The Web We Linked To from the **Plugins** screen. For a manual installation, upload the ZIP via **Plugins > Add New Plugin > Upload Plugin**.
2. Open **Settings > The Web We Linked To**.
3. Enter a minimum age in years and save to start background lookups.

== Frequently Asked Questions ==

= Which links does it scan? =

The scan covers outbound HTTP and HTTPS hyperlinks in the body of public WordPress posts. It skips links to your own site and to the Internet Archive, and works with links written in the block or classic editor.

= How do I switch from Wayback Post Links? =

Deactivate Wayback Post Links before activating The Web We Linked To. The renamed plugin uses your existing age setting and saved archive links.

= When will visitors start seeing archived links? =

WP-Cron checks up to five URLs per run and normally runs this task every five minutes. A large back catalogue can take time to process. With full-page caching, readers see the new destinations as their cached pages refresh.

= How do I restore live links? =

Enter **0** in the settings or deactivate the plugin. WordPress can then display the original links stored in the post editor. If you use a full-page cache, purge affected pages for the change to appear straight away.

= How does this work with other link plugins? =

Say a 2016 blog post links to a conference program. The link still works today, but it now shows this year’s program. The Web We Linked To can send readers to a saved copy from around 2016, so they can see the program the post was actually talking about.

The Internet Archive’s Link Fixer and Archivarix Broken Links Recovery help when a link stops working. Link Fixer can also ask the Wayback Machine to save a linked page while it’s still online. [Wayback Machine Link Fixer](https://wordpress.org/plugins/internet-archive-wayback-machine-link-fixer/) · [Archivarix Broken Links Recovery](https://wordpress.org/plugins/archivarix-broken-links-recovery/)

**Running both The Web We Linked To and Link Fixer makes sense.** Link Fixer can help save the pages you link to today. As your posts get older, The Web We Linked To can use those saved copies to show readers what you were pointing to at the time.

== External Services ==

Setting a positive minimum age enables lookups through the Internet Archive's Wayback Machine Availability API. WordPress sends the outbound URL, including its query string, and the post's UTC publication timestamp to `archive.org` to find the closest capture. It adds any URL fragment locally when displaying the link. Results and retry times are stored in WordPress for each post, and the API is available without an account. [API documentation](https://archive.org/help/wayback_api.php) · [Terms of use](https://archive.org/about/terms.php) · [Privacy policy](https://archive.org/about/privacy.php)

== Changelog ==

= 0.1.2 =
* Rename the plugin to The Web We Linked To.
* Carry over the age setting and saved archive links from Wayback Post Links.

= 0.1.1 =
* Retry Wayback Machine API errors reported inside successful HTTP responses.

= 0.1.0 =
* Add age-based rewriting to publication-era snapshots and background Wayback Machine lookups.
