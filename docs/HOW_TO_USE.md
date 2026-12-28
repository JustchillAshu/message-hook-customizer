# How to Use Message Hook Customizer

This guide will walk you through the steps to configure and use the Message Hook Customizer plugin.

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

## Good to know

*   Scripts are removed from messages for safety, so ad or tracking code won't work.
*   Hooks that run before the page is visible, such as `init` or `wp_head`, can't show a message and are refused.
*   Dates use your site's time zone (**Settings > General**). A page cache can delay the start or end until it refreshes.

## Use Cases

Here are a few ideas for how you can use this plugin:

*   **Promotional Banners:** Announce a sale or special offer.
*   **Alerts and Notifications:** Inform users about important updates or maintenance.
*   **Call to Actions:** Add a newsletter signup form or a link to your social media.
