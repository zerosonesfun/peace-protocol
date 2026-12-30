=== Peace Protocol ===
Contributors: wilcosky
Tags: federation, peace, decentralized, security, indieauth
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.3.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Log in with IndieAuth or Peace Protocol, then send a peace message. Peace Protocol login also subscribes your site to the other site's RSS feed.

== Description ==

Peace Protocol lets someone log in on another WordPress site and leave a short peace message.

There are two ways to log in.

IndieAuth accepts any URL that supports IndieAuth. That can be a site homepage or a profile URL.

Peace Protocol login is for a WordPress administrator signing in as their site. After that login, the identity site is subscribed to the visited site's RSS feed. IndieAuth login does not subscribe to a feed.

Both login methods can send a peace message after login.

= How login works =

A peace hand button can appear on the site, or you can place it with `[peaceprotocol_hand_button]`. The login box lists IndieAuth first, then Peace Protocol.

For IndieAuth, the visitor enters a website or profile URL. The site looks up the IndieAuth endpoints, the visitor approves the login, and the visited site creates or reuses a federated account for the returned profile URL. Authors can approve IndieAuth with their profile URL. An administrator can also approve the site homepage.

For Peace Protocol, the visitor enters the URL of a WordPress site that has this plugin. They log in there as an administrator and approve the request. The identity site subscribes to the visited site's RSS feed. The visited site then logs them in as that site.

After either login, the visitor can send a peace message with an optional note of up to 50 characters. Received messages can be shown with `[peaceprotocol_log_wall]`.

= Federated accounts =

A successful login creates a `federated_peer` account tied to the remote site or profile URL. Those accounts cannot open the WordPress admin, edit posts, or upload files. Uninstalling the plugin removes them.

Administrators can ban a user from the Users screen. Banned users are logged out and cannot send peace.

= Admin =

Settings are under Settings > Peace Protocol. You can manage tokens, hide the automatic button, change the button position, and unsubscribe from feeds.

Peace logs also show up in the WordPress admin.

= Other details =

* REST endpoints with AJAX fallbacks
* IndieAuth authorization, token, and metadata endpoints, with PKCE
* Translations for Spanish, French, Japanese, and Simplified Chinese

== Installation ==

1. Upload the plugin files to `/wp-content/plugins/peace-protocol/`
2. Activate the plugin through the Plugins screen in WordPress
3. Open Settings > Peace Protocol if you want to change the button or manage tokens and feeds

== Frequently Asked Questions ==

= What is Peace Protocol? =

It is a WordPress plugin for logging in on another site and sending a peace message. You can log in with IndieAuth or with Peace Protocol.

= Who can use this plugin? =

Anyone visiting a site with the plugin can try to log in. IndieAuth login needs an author, editor, or administrator on the identity site. Peace Protocol login needs an administrator on the identity site. Only administrators can manage tokens, feeds, and bans.

= What is the difference between the two login methods? =

IndieAuth works with any URL that supports IndieAuth, including a homepage or a profile URL. Peace Protocol login signs in as a WordPress site, and only that method subscribes the identity site to the visited site's RSS feed. Both methods can send a peace message after login.

= Is this secure? =

Logins require a completed handshake. Federated accounts have limited permissions and cannot access the admin. Authorization codes expire after a few minutes. Administrators can ban users.

= What are federated users? =

They are WordPress accounts created after a successful login from another site or profile. They are tied to that remote URL, cannot use the admin, and are removed if the plugin is uninstalled.

= What is a token and why do I need more than one? =

Tokens belong to the Peace Protocol handshake. You can keep extra tokens so you can delete an old one without being left with none.

= How do I send peace? =

Click the peace hand button, log in with IndieAuth or Peace Protocol, then send a message. The note can be up to 50 characters. You can also place the button with `[peaceprotocol_hand_button]`.

= Does sending peace subscribe me to a feed? =

Feed subscription happens after a Peace Protocol login, on the identity site. IndieAuth login and sending a peace message do not subscribe to a feed.

= Can I unsubscribe from a feed? =

Yes. Subscribed feeds are listed on the Peace Protocol settings page.

= What shortcodes are available? =

* `[peaceprotocol_hand_button]`: display the peace button
* `[peaceprotocol_log_wall]`: display received peace messages

= Is this plugin translation ready? =

Yes. User facing text is translatable, and translation files are included for Spanish, French, Japanese, and Simplified Chinese.

= Can I customize the peace button position? =

Yes. You can set the position to top right, top left, bottom right, or bottom left, or hide the automatic button and use the shortcode.

= What if I want to ban a user? =

Administrators can ban or unban users from the Users screen and add a reason. Banned users cannot send peace.

== Screenshots ==

1. Peace Protocol settings page
2. Send peace modal
3. Peace log wall
4. Token management
5. Feed management
6. User banning

== Changelog ==

= 1.3.0 =
* IndieAuth login accepts any IndieAuth URL, including a site homepage or a profile URL
* Peace Protocol login signs in as a site administrator and subscribes that site to this site's RSS feed
* Both login methods can send a peace message after login
* Fixes for federated AJAX, profile identity, feed subscription, and guestbook notes

= 1.2.9 =
* Security: IndieAuth and Peace Protocol login now require a completed server-side handshake
* Security: Federated accounts can no longer take over existing WordPress users
* Security: Send-peace guestbook notes are authorized from the logged-in session

= 1.2.8 =
* Tested with WordPress 6.9

= 1.2.7 =
* Peace messages sent through the REST API now show the correct sending site

= 1.2.6 =
* Peace messages now show the site that actually sent them

= 1.2.5 =
* Fixed a session warning that could appear when another plugin had already sent output

= 1.2.2 =
* Changes for WordPress.org review

= 1.2.1 =
* Fixed IndieAuth login when the user was already logged in
* IndieAuth login also subscribed to the other site's feed in this version

= 1.2.0 =
* Added IndieAuth as a second login method, with PKCE
* Added a choice between Peace Protocol and IndieAuth

= 1.1.3 =
* Fixed PHP syntax errors

= 1.1.2 =
* Removed debug logging from the production code

= 1.1.0 =
* Added user banning
* Fixed token deletion when a token contained special characters

= 1.0.1 =
* First public release

== Upgrade Notice ==

= 1.3.0 =
IndieAuth login now works with a site or profile URL. Peace Protocol login still signs in as your site and subscribes to the other site's feed. Both methods can send a peace message.

= 1.1.0 =
Adds user banning and token management fixes.

= 1.0.1 =
First public release of Peace Protocol.
