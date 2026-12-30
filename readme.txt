=== Henge Linkcard ===
Contributors: giles
Tags: link in bio, business card, vcard, qr code, nfc
Requires at least: 6.3
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.5.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Link in bio page and digital business cards on your own site. QR codes, NFC, add to contacts, themes that match your site, no monthly fee.

== Description ==

Build a mobile-first "link in bio" page and shareable digital business cards, hosted on your own WordPress site. No accounts, no subscriptions.

**Link in bio page**

* Drag-and-drop builder with a live phone and desktop preview
* Links with icons, thumbnails, featured cards, badges, animations and scheduling
* Social icon row: choose networks and order, set icon colours, icon only or icon and name
* Recent posts from your site (any post type, WooCommerce products too)
* Latest from Substack, YouTube, Bluesky, Mastodon, Medium or any RSS feed
* Instagram and Facebook Page feeds via your own access token
* YouTube, Vimeo, Spotify and SoundCloud embeds
* Email signup: save locally, email you, send to a webhook, or post to your newsletter provider
* 11 designs including "Match my theme", which reads your theme's colours and fonts
* Standalone full-screen page, inside your theme layout, or with the [lbbc_links] shortcode
* Anonymous click and view stats, no cookies

**Digital business cards**

* Any number of cards at /card/your-name/ using the same designs
* Name, role, company, photo, logo, phones, emails, websites, address, birthday and note
* One tap saves the contact (a standard vCard), with button wording that adapts to iPhone, iPad, Android, Windows, Mac and more
* Call, text, WhatsApp, email, directions and website quick actions
* A featured button under the quick actions, plus your own buttons, social links and share button
* Share by link, branded QR code (your colours, logo or photo in the centre, PNG and SVG download) or NFC tag
* Write NFC tags straight from the admin in Chrome on Android, or use any NFC app
* Views and saved contacts counted separately for QR, NFC and plain links, with no cookies or IP addresses

**Good to know**

* Phones can only read NFC tags. A website cannot make a phone act like a tag, so there is no phone to phone tap. Use a tap card or sticker, NameDrop on iPhone, or the QR code.
* Apple Wallet and Google Wallet passes are not included.

== Installation ==

1. Upload the plugin folder to `/wp-content/plugins/`, or install it from Plugins > Add New.
2. Activate it, then open Linkcard in the admin menu.
3. A page called Links is created for you. Open Digital cards to make your first business card.
4. If a card address shows "not found", visit Settings > Permalinks and press Save.

== Frequently Asked Questions ==

= Does it work with caching and optimisation plugins? =

Yes. Colour settings travel with the page. If a change does not show, clear your cache.

= Can I use it without a theme match? =

Yes. Pick any of the built-in designs, or set your own colours.

= Where is my data stored? =

In your own WordPress database. Nothing is sent to us.

== External services ==

This plugin only contacts outside services when you add a block that needs one. Nothing is called until you do.

* **RSS and Atom feeds** you enter (for example Substack, Medium, Bluesky, Mastodon). The plugin fetches the feed address you supply from your own server and caches it.
* **YouTube** (`youtube.com`): fetches the public videos feed of a channel you enter, and shows YouTube embeds if you add one. See the YouTube Terms of Service: https://www.youtube.com/t/terms
* **Instagram** (`graph.instagram.com`) and **Facebook** (`graph.facebook.com`): fetch your own recent posts using an access token you provide, and refresh that token. See the Meta privacy policy: https://privacycenter.meta.com/policy/
* **Vimeo, Spotify and SoundCloud**: shown as embedded players only on pages where you add an embed block. These providers may set their own cookies when a visitor plays them.
* **Google Maps** (`google.com/maps`) and **WhatsApp** (`wa.me`): plain links from a card's Directions and WhatsApp buttons, opened only when a visitor taps them.
* **Your webhook or newsletter provider**: if you set a webhook URL or form action for email signup, the email address entered is sent there.

The QR code library bundled with this plugin (qrcode-generator by Kazuhiko Arase) is MIT licensed and runs in the browser.

== Source code ==

All JavaScript and CSS in this plugin is shipped as readable source. Nothing is minified, compiled or generated, and there is no build step. The files are in the plugin folder under `assets/js` and `assets/css`.

The only third party script is qrcode-generator by Kazuhiko Arase (MIT), included as `assets/js/qr.js`. Its source is public at https://github.com/kazuhikoarase/qrcode-generator

== Privacy ==

Statistics are anonymous daily counters. No cookies, no IP addresses and no personal data are stored. Email signups are only stored if you choose the "save locally" option.

== Changelog ==

= 1.5.4 =
* Fix: the plugin could not be activated while its earlier copy, "Link in Bio & Business Card", was still installed and active. It now switches the old copy off itself and keeps all settings, the link page and cards.
* Security: YouTube address lookups only contact YouTube hosts and use WordPress's safe request function, which refuses private and internal addresses. Signup webhooks use it too.
* Hardening: line breaks are stripped from phone numbers and emails in downloaded contact cards, and all outside requests use WordPress's safe request functions.
* Readme: replaced the YouTube privacy link with the YouTube Terms of Service.

= 1.5.3 =
* Tweak: long lines in the admin scripts are now split so the code is easy to read, and the readme says where the source code is.
* Tweak: the feed loader no longer includes a WordPress core file by hand.

= 1.5.2 =
* Fix: the download package now uses the plugin's new folder name.

= 1.5.1 =
* Change: the plugin is now called Henge Linkcard. Your settings, link page and digital cards are unchanged.

= 1.5.0 =
* Change: the Custom CSS box has been removed. Use the design options in the admin, or add your own rules under Appearance, Additional CSS. Anything saved in the old box is no longer applied.
* Security: embedded videos and posts on the link page are now filtered so only safe markup is shown.
* Tweak: the admin live preview now loads its styles and script through WordPress instead of writing them into the page by hand.
* Tweak: every admin REST route now names its permission check directly.

= 1.4.6 =
* Fix: after pressing Save in the admin, later design and setting changes were not reaching the live preview or the next Save. Edits now carry on working after a Save.
* Tweak: clearer note on the background image option.

= 1.4.5 =
* Fix: the page stylesheet is now included in the page itself, so cache and optimisation plugins can no longer serve an out-of-date copy and drop design settings. Developers can turn this off with the `lbbc_inline_base_css` filter.
* Fix: a custom button colour with no text colour set now gets readable black or white text automatically.

= 1.4.4 =
* Fix: Image grid titles and hover excerpts now also show on sites that cache or combine stylesheets (the grid rules travel with the page).

= 1.4.3 =
* New: in the Image grid, the short excerpt appears when hovering over an image (hover-capable devices only).
* New: block settings now show only the options that apply to the chosen layout (grid, list or buttons).

= 1.4.2 =
* Fix: restored the page layout class names (logo size, centring and width) that the 1.4.0 rename had broken on link pages and cards.

= 1.4.1 =
* New: Image grid can show 2, 3 or 4 columns and optional titles on the images. Grid tiles use each post's featured image.
* Fix: readme "Tested up to" value.

= 1.4.0 =
* Renamed to Link in Bio & Business Card. Settings from the earlier pre-release are carried over on activation.
* Preview documents now use WordPress's own style and script loading.
* Readme and code tidy-ups for the plugin directory.

= 1.3.3 =
* On cards the icon and circle colours also apply to the quick action buttons.

= 1.3.2 =
* Social icon colour rules are inlined so optimiser caches cannot serve stale styles.

= 1.3.1 =
* Show social links as icon only or icon and name.

= 1.3.0 =
* Featured (CTA) button on cards. Separate icon and circle colours.

= 1.2.0 =
* Branded QR codes, social icon colour, top or bottom placement for the save button and buttons.

= 1.1.0 =
* Digital business cards with vCard download, QR code and NFC sharing.

= 1.0.0 =
* First release.

== Upgrade Notice ==

= 1.4.0 =
New name and folder. Deactivate the old version first, then install and activate this one. Your settings and cards are carried over.
