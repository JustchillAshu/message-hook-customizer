# Developer Documentation: Message Hook Customizer

## Files

*   `message-hook-customizer.php`: Main file. `MHC_Message_Hook_Customizer` attaches the messages of the current page on the `wp` action and prints them.
*   `includes/class-mhc-messages.php`: `MHC_Messages` reads, cleans and stores messages, and works out their status.
*   `includes/admin-settings-page.php`: `MHC_Admin_Settings_Page` renders the list and the form. Forms post to `admin-post.php` with a nonce and need `manage_options`.
*   `assets/`: Styles of the looks, and the admin styles and script.
*   `uninstall.php`: Removes all settings.

## Data

All messages are in one option, `mhc_messages`, as an array by id:

| Key | Value |
| --- | --- |
| `title` | Name in the admin |
| `enabled` | bool |
| `message` | HTML allowed in posts |
| `style` | `plain`, `info`, `success`, `warning`, `custom` |
| `background`, `color` | Hex colors for `custom` |
| `placement` | `top`, `before`, `after`, `bottom`, `custom` |
| `hook` | Hook name for `custom` |
| `show_on` | `everywhere`, `front`, `posts`, `pages` |
| `audience` | `everyone`, `guests`, `members` |
| `start`, `end` | `Y-m-d\TH:i` in the site's time zone, or empty |
| `dismissible` | bool |
| `css` | CSS added on pages that show the message |

Until `mhc_messages` exists, the options of early builds (`mhc_hook_name`, `mhc_message_to_display`, `mhc_additional_css`) are read as one message.

## Behavior

*   The hook may be an action or a filter. For a filter, the message is added before the text and the value is always returned.
*   Messages are never added to feeds, REST requests, excerpts or lists of posts.
*   A theme without `wp_body_open` gets the top messages in the footer, and a small script moves them up.

## CSS classes

`.mhc-message`, `.mhc-message--{style}`, `.mhc-message-{id}`, `.mhc-close`
