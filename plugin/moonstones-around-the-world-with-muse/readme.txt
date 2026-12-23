=== Moonstone's Around the World with Muse ===
Contributors: moonstonejp
Tags: translation, multilingual, muse
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 2.0.6
License: MIT
License URI: https://opensource.org/licenses/MIT

Works with your own Muse, Meta's personal AI agent, which translates posts, comments, and the site title into nine languages.

== Description ==

Muse is Meta's personal AI agent. This plugin works with the site owner's own Muse: a companion Space on the owner's Muse side collects notices from this plugin, wakes the owner's Muse, and that Muse translates posts, comments, and the site title and description into nine languages (Japanese, English, French, Simplified Chinese, Traditional Chinese, Korean, Spanish, Italian, and German) and registers the translations back through this plugin's endpoints. The plugin then shows each language at its own address. No external machine-translation service is used, and this plugin itself sends nothing out. A Muse account and the companion Space are required; without them, pages are shown in the original language. The companion Space is built by the owner's Muse following the specification at the distribution place below.

The original language comes from the WordPress site language setting. This plugin has no setting for a default language. If the site language is outside the nine languages, English is treated as the original language. Translation is done into the eight languages other than the original.

Each language has its own address. All nine languages, Japanese included, carry a prefix (for example /ja/… and /en/…). On a site that uses plain permalinks, where a prefixed path cannot be resolved, the editions use the ?lang= form instead (for example ?p=123&lang=en), and no prefixed address is generated. Opening an address without a prefix takes the reader automatically to the edition in their remembered language, or, if there is none, to the edition matching their browser language. When the language cannot be determined, and when the browser language is outside the nine, the reader is taken to the English edition. An address with a prefix is read in that language as it is. The language switcher shown on the page can be shown or hidden. Even when it is hidden, automatic detection from an address without a prefix still works.

Each edition carries marks for search engines (canonical and hreflang), and x-default points to the English edition. The sitemap (wp-sitemap.xml) lists the addresses of all nine languages. There is also an entrance without an extension (sitemap/).

When a post is published, when the title, body, or excerpt of an already published post or page is updated, or when a comment is approved, a notice is stored inside this plugin (up to 100 notices; the same event is never stored twice). A space on your Muse side comes to the notices endpoint once a minute, carrying the "Key for your Muse (API key)", and wakes your Muse once for all the notices standing at that moment, as one job. The Muse that wakes reads the originals, translates them into eight languages, and registers them through the endpoints. While there are no notices, Muse is not awake. What watches is a program on the server side of the space. There is no relay and no separate secret word for notices.

The settings screen (Settings → Moonstone's Around the World with Muse) holds only the display of the key, the button that remakes the key, the choice of showing or hiding the language switcher, and the save button. There is no setting to store or not store notices, no setting to switch posts and comments separately, and no test-notice button. The way to check is to actually publish a post, update an already published post, or approve a comment.

Posts and comments whose translation has not arrived yet are shown in the original language.

Only two things are needed: this plugin and a companion Space on your Muse side, together with your Muse account. The distribution place is here: https://github.com/moonstone-jp/muse-translates

The license is MIT.

== External services ==

This plugin itself sends nothing to any external service, and no external machine-translation service is used. Translation is done by the site owner's own Muse, as described above.

Notices of a published post, an updated published post, and an approved comment are stored inside this plugin. A space on your Muse side comes to the plugin endpoint (wp-json/moonstones-around-the-world-with-muse/v1/wake/notices) carrying the "Key for your Muse (API key)" to collect them. Once the space has received the notices and woken Muse, it returns an acknowledgement (wp-json/moonstones-around-the-world-with-muse/v1/wake/notices/ack), and those notices disappear from inside the plugin.

For translation, your Muse reads the originals from the endpoints, carrying the key, and registers the translations through the endpoints. The endpoints for posts, comments, and the site title and description all require the key (the header X-Moonstones-Around-The-World-With-Muse-Key). When the key does not match, the endpoints return nothing of the contents.

In other words, the only exchange with the outside is your own Muse space coming to this plugin's endpoints carrying the key. The plugin never sends anything out.

However, when you hand over the key and connect, your Muse reads the originals of posts, comments, and the site title and description. That content is handled inside Muse. How Muse handles personal information is here: https://muse.ai/privacy-eu
The terms of use of Muse are here (the edition differs by region): https://muse.ai/terms-eu-uk

A reader's language choice, when they choose with the language switcher, remains for one year in a small record for remembering (a cookie). At an address without a prefix, the reader is taken automatically to an edition by that record, or, if there is none, by their browser language. This record holds only the language choice and is not used for tracking or advertising.

== Installation ==

Hand your Muse the request below and the address of the distribution place, and Muse will guide you in order from there.

> I would like to use this translation plugin, Moonstone's Around the World with Muse. Could you read the address below and install it for me?
> https://github.com/moonstone-jp/muse-translates

The distribution place is here: https://github.com/moonstone-jp/muse-translates

1. Make sure the WordPress site language setting is the original language. The original language comes from the site language setting. If the site language is outside the nine languages (Japanese, English, French, Simplified Chinese, Traditional Chinese, Korean, Spanish, Italian, and German), English is treated as the original language.
2. Upload the plugin archive Muse prepared (moonstones-around-the-world-with-muse.zip) from the WordPress administration screen, under Plugins → Add New → Upload Plugin, install it, and activate it.
3. Open the settings screen address Muse tells you (the site address followed by /wp-admin/options-general.php?page=moonstones-around-the-world-with-muse), bring the "Key for your Muse (API key)", and hand it over on the secure entry screen to connect. That screen asks for an API key; it is this same key. Installation is not complete until the key has been received and the originals can be read from the endpoints.
4. Muse builds the space. A screen may appear asking permission for the space to go and look at the plugin endpoint outside. If it appears, allow it. Without permission, notices cannot be received. The key is held only on the server side of the space and is not shown on the screen.
5. Muse registers the translations of the site title and description.
6. Actually publish a post, update an already published post, or approve a comment, and check one full round. There is no test-notice button. In about a minute, Muse is woken and the translations are registered. The result can be checked in the records on the space screen.

== Frequently Asked Questions ==

= Is this machine translation? =

No external machine-translation service is used. Muse is Meta's personal AI agent, and this plugin works with the site owner's own Muse: a companion Space on the owner's Muse side collects notices from this plugin, wakes the owner's Muse, and that Muse translates and registers the translations back through this plugin's endpoints. A Muse account and the companion Space are required; without them, and while a translation has not arrived yet, pages are shown in the original language.

= In which languages can the site be read? =

Nine languages: Japanese, English, French, Simplified Chinese, Traditional Chinese, Korean, Spanish, Italian, and German. What is translated is only posts, comments, and the site title and description.

= How is the original language decided? =

It comes from the WordPress site language setting. This plugin has no setting for a default language. If the site language is outside the nine languages, English is treated as the original language. Translation is done into the eight languages other than the original.

= How do readers reach an edition in their language? =

Each language has its own address. All nine languages, Japanese included, carry a prefix. Opening an address without a prefix takes the reader automatically to the edition in their remembered language, or, if there is none, to the edition matching their browser language. When the language cannot be determined, and when the browser language is outside the nine, the reader is taken to the English edition. An address with a prefix is read in that language as it is. The language switcher shown on the page can be shown or hidden on the settings screen. Even when it is hidden, automatic detection still works.

= What else is needed besides the plugin? =

A companion Space on your Muse side, together with your Muse account. Only two things are needed: the plugin and the Space. There is no relay and no separate secret word for notices. If a screen appears asking permission for the space to go and look at the plugin endpoint outside, allow it.

= Can notices be stopped, or posts and comments switched separately? =

No. There is no setting to store or not store notices, no setting to switch posts and comments separately, and no test-notice button. When a post is published, when the title, body, or excerpt of an already published post or page is updated, or when a comment is approved, a notice is stored (up to 100 notices; the same event is never stored twice), the space comes to look once a minute, and your Muse is woken once for all the notices standing at that moment, as one job. The way to check is to actually publish a post, update an already published post, or approve a comment.

= Does the plugin send anything outside? =

It does not. Notices are stored inside the plugin, and your Muse space comes to collect them carrying the key. Translations are registered by your Muse through the endpoints. See the External services section for details.

= What happens to existing translations when updating from an earlier version? =

The places where translation records are kept are the same as in earlier versions. Translations of posts and comments are held in the attached information, and translations of the site title and description are held in the settings storage. Existing translations keep showing as they are.

= What should be done after remaking the key? =

After remaking the key on the settings screen, hand the new key over again on the secure entry screen. That screen asks for an API key; it is this same key. The key is held only on the server side of the space and is not shown on the screen.

== Changelog ==

= 2.0.6 =
Fixed the language switcher on posts whose address contains a percent-encoded post name, such as a Japanese title: switching language now goes to the same post in the other language instead of the home page. Query strings with percent-encoded values are also read without removing those values. This version also includes the 2.0.5 change, where updating a published post stores a translation notice.

= 2.0.5 =
Updating the title, body, or excerpt of an already published post or page now stores a translation notice, so existing translations are translated again from the new original instead of being left as they were. Autosaves, revisions, draft updates, changes to private status, and saves that change none of those fields store no notice. If the same post is updated again while its notice is still waiting, the older notice is replaced by the newest one.

= 2.0.4 =
Renamed to Moonstone's Around the World with Muse following the WordPress.org plugin directory review, with the description clarified, the language-switcher script enqueued in the standard way, translation files left to translate.wordpress.org, stored translations escaped and sanitized on output and on saving, and language editions using the ?lang= form on sites with plain permalinks. Existing translation records, the key, and the endpoints from before the rename keep working.


= 2.0.3 =
The space specification was updated from a full round trip checked on a real site: the screen layout is proposed with a reference drawing (assets/space-screen.svg in the distribution, redrawn with a fictional site and post name), the screen wording is left to the owner and the Muse building it, and recording progress and results is limited to the owner, the owner's Muse, and the job the space launched. The plugin itself behaves as before; only the version display was raised.

= 2.0.2 =
The call that loaded the plugin's own screen translations was removed, following the warning from Plugin Check. The screen wording still shows in the nine languages, checked on WordPress 7.2 with the plugin installed from the distributed archive.

= 2.0.1 =
Address handling now uses the WordPress function wp_parse_url(), and the plugin was checked on WordPress 7.2.

= 2.0.0 =
The shape was made simple again. What is translated is only posts, comments, and the site title and description. The nine languages are Japanese, English, French, Simplified Chinese, Traditional Chinese, Korean, Spanish, Italian, and German. The original language comes from the WordPress site language setting. This plugin has no setting for a default language. If the site language is outside the nine languages, English is treated as the original language, and translation is done into the eight languages other than the original. An address without a prefix gives priority to the remembered language, and otherwise takes the reader automatically to the edition matching their browser language. When the language cannot be determined, and when it is outside the nine, the reader is taken to the English edition, and an address with a prefix is read as it is. Showing or hiding the language switcher is the only choice on the settings screen, and even when it is hidden, automatic detection works. The x-default of the marks for search engines (canonical and hreflang) points to the English edition, and the sitemap (wp-sitemap.xml and sitemap/) lists the addresses of all nine languages. Notices of a published post and an approved comment are always stored inside the plugin (up to 100 notices; the same event is never stored twice). There is no setting to store or not store notices, no setting to switch posts and comments separately, and no test-notice button. The space comes to the notices endpoint once a minute carrying the key, wakes your Muse once for all the notices standing at that moment, as one job, and the notices disappear with the acknowledgement. There is no relay and no separate secret word for notices. The settings screen holds only the display of the key, the button that remakes the key, the choice of showing or hiding the language switcher, and the save button. The endpoints are only those for posts, comments, the site title and description, and notices, and all of them require the key. The form of reading and writing settings through an endpoint, the storage for fixed wording, and the small window on the post editing screen were removed. The places where translation records are kept are the same as in earlier versions, and existing translations keep showing as they are. Only two things are needed: the plugin and the space.

== License ==

Moonstone's Around the World with Muse is distributed under the MIT license.
