# Message Hook Customizer

**Contributors:** justchill  
**Tags:** custom message, hook, css, customizer  
**Requires at least:** 6.1  
**Tested up to:** 7.2  
**Stable tag:** 2.0.0  
**License:** GPLv2 or later  
**License URI:** https://www.gnu.org/licenses/gpl-2.0.html  

Show announcements, offers and notices anywhere on your WordPress site, without editing your theme.

![A sale message at the top of a site and a welcome note below a post](.github/screenshots/site.png)

## Description

Message Hook Customizer provides an easy-to-use interface for adding custom content and styles to your website without editing theme files. You can display messages, banners, or any other content at specific points in your site's layout, and style it with your own CSS.

### Key Features:

*   Create as many messages as you need, and switch, duplicate or delete them from one list.
*   Visual editor and a live preview.
*   Choose a place without knowing hook names, or type any hook.
*   Ready-made looks, or your own colors.
*   Show a message to everyone, logged-out visitors or logged-in users, on the whole site or only some pages.
*   Start and end dates.
*   Visitors can close a message; it stays closed until you edit it.

## Installation

1.  Upload the `message-hook-customizer` folder to the `/wp-content/plugins/` directory.
2.  Activate the plugin through the 'Plugins' menu in WordPress.
3.  Navigate to **Settings > Message Hook Customizer** to configure the plugin.

## How to Use

1.  Go to **Settings > Message Hook Customizer** and click **Add message**.
2.  Write the message. The preview on the right shows how it will look.
3.  Pick a **Look**: plain, info, success, warning or your own colors. Tick **Visitors can close it** if you like.
4.  Pick a **Place**: top or bottom of the page, before or after the content, or **Another hook** from your theme or a plugin.
5.  Under **Who and when**, choose the pages, the visitors, and optional start and end dates.
6.  Click **Save message**.

The list shows every message with its status: Live, Off, Scheduled or Ended. Use the switch to turn one on or off.

### Example: a welcome banner on your posts

1.  **Message:** `<h3>Welcome to our site!</h3><p>We're glad you're here.</p>`
2.  **Look:** Info. **Place:** Before the content. **Pages:** Only single posts.
3.  To change details, add your own CSS:
    ```css
    .mhc-message h3 {
      margin-top: 0;
      color: #2196F3;
    }
    ```

## Use Cases

*   **Promotional Banners:** Announce a sale or special offer.
*   **Alerts and Notifications:** Inform users about important updates or maintenance.
*   **Call to Actions:** Add a newsletter signup form or a link to your social media.

## Frequently Asked Questions

*   **How do I find the right hook name?**
    You can find a list of common WordPress hooks in the [WordPress Developer documentation](https://developer.wordpress.org/hooks/). Many themes and plugins also provide their own custom hooks.

*   **Can I use HTML in the message?**
    Yes, any HTML allowed in posts. Scripts are removed, so ad or tracking code won't work here.

*   **Where is the CSS applied?**
    The CSS is added to the `<head>` section of your website, so it can style any element on the page.

## Screenshots

**All your messages in one list**

![List of messages with switches and statuses](.github/screenshots/list.png)

**Edit with a live preview**

![Message form with looks, places and a preview](.github/screenshots/edit.png)

## Changelog

### 2.0.0
*   Create as many messages as you need, and switch, duplicate or delete them from one list.
*   Visual editor and a live preview.
*   Choose a place without knowing hook names, or type any hook.
*   Ready-made looks, or your own colors.
*   Show a message to everyone, logged-out visitors or logged-in users, on the whole site or only some pages.
*   Start and end dates.
*   Visitors can close a message; it stays closed until you edit it.
*   Your message from version 1.0 is kept.
*   Fixed: using `the_content` replaced the content of every post.
*   Fixed: hooks that run before the page, such as `wp_loaded`, broke pages and the REST API.
*   Fixed: CSS containing `>` or `<` could be damaged when saved.
*   Settings are removed when the plugin is deleted.

### 1.0
*   Initial release.
