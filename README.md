# Peace Protocol

Version 1.3.0

Peace Protocol is a WordPress plugin for logging in on another site and leaving a short peace message. There are two login methods.

IndieAuth lets someone log in with any URL that supports IndieAuth. That can be a site homepage or a profile URL.

Peace Protocol login is for a WordPress administrator signing in as their site. After that login, the identity site is subscribed to the visited site's RSS feed.

Both methods can send a peace message after login.

## What it does

A peace hand button can appear on the site, or you can place it with `[peaceprotocol_hand_button]`. Clicking it opens a login choice: IndieAuth first, then Peace Protocol.

After a successful login, the visitor is signed in as a federated account on the site they visited. They can then send a peace message with an optional note of up to 50 characters. Received messages can be shown with `[peaceprotocol_log_wall]`.

IndieAuth login does not subscribe to a feed. Feed subscription happens only after a Peace Protocol login.

## Login methods

### IndieAuth

1. The visitor enters a website or profile URL that supports IndieAuth.
2. The site discovers the IndieAuth authorization and token endpoints.
3. The visitor approves the login on that site. Authors can approve with their profile URL. An administrator can also approve the site homepage.
4. The visited site checks the returned profile and creates or reuses a federated account for that URL.
5. The visitor can send a peace message.

### Peace Protocol

1. The visitor enters the URL of a WordPress site that has this plugin installed.
2. They are sent to that site to log in as an administrator and approve the request.
3. The identity site subscribes to the visited site's RSS feed.
4. The visited site exchanges the authorization code and logs the visitor in as that site.
5. The visitor can send a peace message.

## Federated accounts

Successful logins create a `federated_peer` account tied to the remote site or profile URL. Those accounts can use the site as a logged-in visitor. They cannot open the WordPress admin, edit posts, or upload files. Uninstalling the plugin removes those accounts.

Site administrators can ban a user from the Users screen. Banned users are logged out and cannot send peace.

## Admin

Settings are under Settings > Peace Protocol.

From there you can:

- Generate, view, and delete site tokens
- Hide the automatic peace button
- Change the button position
- View subscribed feeds and unsubscribe

Peace logs also appear in the WordPress admin as their own post type.

Tokens are used by the older Peace Protocol handshake. Keep them private. You can keep more than one token and delete old ones.

## Shortcodes

- `[peaceprotocol_hand_button]` shows the peace button
- `[peaceprotocol_log_wall]` shows recent peace messages

## Requirements

- WordPress 6.0 or later
- Tested up to WordPress 7.2
- PHP 7.4 or later
- The sites need to be able to reach each other over HTTP or HTTPS

Peace Protocol login requires administrator access on the identity site. IndieAuth login requires an author, editor, or administrator on the identity site.

## Installation

1. Upload the plugin to `/wp-content/plugins/peace-protocol/`
2. Activate it on the Plugins screen
3. Open Settings > Peace Protocol if you want to change the button or manage tokens and feeds

## Translations

The plugin includes translations for:

- English
- Spanish (es_ES)
- French (fr_FR)
- Japanese (ja)
- Chinese Simplified (zh_CN)

## License

GPL v2 or later. See the [LICENSE](LICENSE) file.

## Support

- GitHub: [Create an issue](https://github.com/wilcosky/peace-protocol/issues)
- Author: [wilcosky.com](https://wilcosky.com)
