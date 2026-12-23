# Notification Bell

A bell that shows members who liked their posts, comments and topics. It is off until you turn it on.

## Turn it on

- **New site:** answer "Yes, with a bell" in the last step of the setup wizard.
- **Updated site:** go to **WP ULike > Overview** and press **Turn on** under Notification Bell. Updating never turns it on for you.
- **Reminder after an update:** administrators of sites with members see one small pointer on the Dashboard or Plugins screen. **Turn on** opens the setup, **Not now** ends it for good. The Weekly Email Summary is suggested the same way, at least two weeks later, once a site has 10 likes. Both respect the setting that hides admin notices.

The bell starts empty. Likes from before you turned it on are not added.

## Put it on your site

| Where | How |
| --- | --- |
| Header | **Overview > Notification Bell > Add to header** (or **Add to menu** in a classic theme) |
| Classic menu | **Appearance > Menus > WP ULike > Notification Bell**. Also in the Customizer. |
| Site Editor | Add the **Notification Bell** block, also inside a Navigation block |
| Anywhere | `[wp_ulike_bell]`, or `[wp_ulike_bell label="Alerts" show_label="yes"]` |
| Elementor (Pro) | The **Notification Bell** widget |

Only logged-in members see it. You can place several bells on a page; they stay in sync.

## What members get

- Likes on the same post are one notification: "Sara and 5 others liked your post".
- Never their own likes, and no likes from guests. Dislikes do not notify.
- Taking a like back removes that person. Liking again does not notify a second time.
- Drafts, private, password-protected and deleted content is never listed.
- Pro: emoji reactions, star ratings, and milestones at 10, 25, 50, 100, 250 likes and so on. Likes from guests do count toward milestones.

## Settings

**WP ULike > Settings > Notification Bell**

- **Show Who Liked:** turn off to show numbers instead of names.
- **Do Not Notify About:** content types to leave out.
- **Panel Colors:** automatic, light or dark.
- **Keep Notifications For:** 90 days by default. Each member also keeps the newest 500 at most.

Pro adds **Milestones**, **Notifications Tab on Profiles**, **Notifications Page** (for sites without profiles, with `[wp_ulike_pro_notifications]`) and **Email Summary**.

## BuddyPress and BuddyBoss

Likes go to the community bell your theme already shows. To use the WP ULike bell, set **Send Likes To** to "WP ULike bell". A like is only ever sent to one of them. Activity likes always stay in the community bell. Pro reactions, ratings, milestones and the email need the WP ULike bell.

## Caching

Pages can be cached as usual. The saved page is the same for everyone and holds no member data; the count loads afterwards. Nothing has to be excluded, as long as your cache leaves `admin-ajax.php` alone, which is the default everywhere.

## Privacy

- One functional cookie, `wp_ulike_member` (with the site number added on multisite), tells the page that a member is signed in. It holds no name or user ID, and is not used for tracking.
- Notifications are part of the WordPress tools for exporting and erasing personal data, and are removed with the user.

## For developers

```php
// Keep up to 200 notifications per member.
add_filter( 'wp_ulike_notification_limit', function () { return 200; } );

// Never notify about one category.
add_filter( 'wp_ulike_notification_args', function ( $args ) {
	return 'post' === $args['item_type'] && has_category( 'news', $args['item_id'] ) ? false : $args;
} );
```

More filters: `wp_ulike_notification_types`, `_item`, `_links`, `_recipient`, `_is_listable`, `_content_types`, `_show_names`, `_retention`, `wp_ulike_bell_args`, `wp_ulike_bell_icon`, `wp_ulike_bell_refresh`. Action: `wp_ulike_notification_added`. Browser events: `wp-ulike-bell:open`, `:close`, `:count`, `:refresh`.

Pointers for administrators: `wp_ulike_feature_pointers`. Return an empty array to show none.

Colors: with Pro, use **Customize > Bell**. In code, set `--bell-accent` (also the keyboard focus ring), `--bell-bg`, `--bell-text` and `--bell-width` on `.wp-ulike-bell-panel`, and `--wp-ulike-bell-size` on `.wp-ulike-bell`.

If you deactivate WP ULike, delete the "Notifications" item from your classic menu. It turns back into a plain link.
