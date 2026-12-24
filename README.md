# Privacy PRO for Zen Cart

Privacy PRO gives shoppers an expandable privacy panel and a persistent Privacy settings button. Essential services are always on. Preferences, analytics, and targeted advertising start off and are handled separately.

**Version 1.0.8** | [Zen Cart Plugins Library](https://www.zen-cart.com/plugins/privacy-pro-for-zen-cart) | [Zen Cart support forum](https://www.zen-cart.com/threads/207534)

## Compatibility

Targets Zen Cart 2.0.1, 2.0.2, 2.1.0, 2.1.1, 2.2.1, 2.2.2 and 2.2.3, including 2.0.2 and 2.1.1, using the PHP versions supported by each Zen Cart release. Automated PHP checks cover 8.0 through 8.6. The storefront requires JavaScript and a modern browser with native dialog support.

## Upgrade from 1.0.4 through 1.0.7

Back up the store and database. If you translated the admin in v1.0.7, copy your translations once as described below before removing the old version. Upload the new version folder alongside the existing version and choose Upgrade in Plugin Manager. Review saved text, policy links and script addresses. If 1.0.4 or 1.0.5 stored HTML entities, re-enter those values as plain text and save. Existing settings are preserved without automatic decoding.

## Admin translations

Keep custom translations in `zc_plugins/PrivacyPRO/languages/<language>/`. Use your Zen Cart admin language directory name, such as `french`. This folder sits alongside the version folders. Upload new versions alongside it and keep it when removing an old version.

**Upgrading from v1.0.7** Copy the two translated files once from `zc_plugins/PrivacyPRO/v1.0.7/admin/includes/languages/<language>/` to the folder above, preserving the subfolder. Check both the Tools menu and the settings page before deleting your old version. Future upgrades use the same files.

**New translations** Copy the contents of `zc_plugins/PrivacyPRO/v1.0.8/admin/translation-templates/` into your language folder. For French, the resulting paths are

- `zc_plugins/PrivacyPRO/languages/french/lang.privacy_pro.php` for settings
- `zc_plugins/PrivacyPRO/languages/french/extra_definitions/lang.privacy_pro.php` for the Tools menu

Translate only the values and keep keys and placeholders intact. Missing labels fall back to English, so you can add new labels later. Use trusted PHP files only. Back up the languages folder before replacing or deleting the entire plugin. Shopper-facing text remains separate under Tools > Privacy PRO.

## Install and configure

1. Extract the ZIP and upload the contents of `catalog/` into the Zen Cart root. The manifest should be at `zc_plugins/PrivacyPRO/v1.0.8/manifest.php`.
2. Go to **Modules > Plugin Manager** and install **Privacy PRO for Zen Cart**. The package targets Zen Cart 2.0.1, 2.0.2, 2.1.0, 2.1.1, 2.2.1, 2.2.2 and 2.2.3 and uses the storefront's `NOTIFY_HTML_HEAD_END` hook. Responsive Classic and the maintained Bootstrap template provide this hook.
3. Go to **Tools > Privacy PRO**. Set the storefront copy, policy links, location of the settings button, accent color, choice lifetime, and tracking categories. Blank policy links use Zen Cart's Privacy Notice and Conditions of Use pages. All storefront copy uses one store-wide set of labels.
4. Move your optional tracking tags into Privacy PRO or wrap them as described below. Remove their original loaders, including duplicate header tags, tag-manager triggers, and advertising pixels. Then enable Privacy PRO and save.
5. Test in a clean browser window. Before making a choice and after rejecting optional services, the Network panel should show zero requests to the managed trackers. Test acceptance, custom choices, reopening the panel, withdrawal, cart, and checkout. Repeat on mobile and with Global Privacy Control if available.

Installation starts with the storefront feature off. Plugin Manager uninstall removes the admin menu entry and settings. Installed files can then be removed from `zc_plugins`.

For an existing installation, upload the new version folder from `catalog/zc_plugins/PrivacyPRO` alongside the installed version, then select **Upgrade** in **Modules > Plugin Manager**. Do not uninstall first. Saved settings and the existing shopper consent storage key are retained. Increment the consent revision if adding Merchant Center expands the scope of a previously saved choice.

The **Privacy button styling** section controls text, hover background and text, normal and hover borders, border width, and corner radius. Use the **Accent color** for the button's resting background and **Settings button** to change its label. Set the border width to zero to hide the floating button border. Hover background, text, and border colors also apply to the pop-up buttons on hover and keyboard focus.

Choose **Compact edge tab** for a lower-profile launcher and **Thumbprint icon** to display a built-in icon. The **Settings button** text is still used by screen readers. **Hide the button while scrolling down** keeps the launcher out of the way during downward scrolling. It comes back when scrolling stops, when shoppers scroll up, or when it receives keyboard focus.

Enable **Hide the privacy button and pop-up on checkout pages** to suppress the privacy interface on standard checkout pages, One Page Checkout, and order confirmation. Existing consent still applies and optional trackers stay off without consent. Shoppers can reopen their choices from other storefront pages. All new launcher options preserve the existing behavior by default.

## Tracking setup

| Integration | Setup |
| --- | --- |
| Google Analytics 4 | Enter the `G-...` measurement ID under Analytics. Privacy PRO loads the Google tag and initializes page measurement only after analytics permission. Google Signals and ad personalization are disabled in that configuration. |
| Google Merchant Center | Under **Targeted advertising**, enter your existing `GT-...` ID in **Merchant Center Google tag ID**. The plugin loads and configures the base tag only when that category is granted and Global Privacy Control is off. Remove the original standalone tag when switching over. Existing purchase-event integrations need to check advertising consent before sending events. |
| External or self-hosted script | Enter an HTTPS URL or root-relative path under the matching category. List dependencies first within that category. Use dedicated scripts whose behavior fits the category. |
| Template-specific tracking | Use an inert script element with `data-privacy-pro="preferences"`, `"analytics"`, or `"advertising"`. For external tags, use `data-src`. For an inline tag, put its JavaScript inside the inert element. |
| Tracker cookies | Enter exact cookie names, one per line. Optionally specify the original path and domain as `name\|/path\|example.com`. Without a path, Privacy PRO tries the cart path and site root. Without a domain, the rule targets a host-only cookie. |
| Other integrations | Read `window.PrivacyPRO?.consent` and subscribe to the document's `privacypro:change` event. The event contains the effective category values. Integration code should check the category before sending each request. |

For example, in a storefront template:

```html
<script type="text/plain" data-privacy-pro="analytics" data-src="/shop/js/store-analytics.js"></script>
```

Admin-configured scripts load before inert template scripts within the same category. Put interdependent scripts in the same category. If your site has a Content Security Policy, allow the scripts and connections your selected vendors need. Use external files for custom initialization on stores that restrict inline JavaScript.

An administrator with access to **Tools > Privacy PRO** can authorize JavaScript URLs that execute on the storefront. Restrict access to that admin page to staff who are authorized to manage storefront code.

## Consent behavior

- Choices are stored in the shopper's browser, scoped to the cart path on its origin. The plugin stores no account identifier and provides no server-side consent history. Expiration is evaluated when a page loads or a stored choice is synchronized.
- Increment the consent revision when material changes warrant a fresh choice. You can allow shoppers to open settings themselves or open the panel automatically when there is no current choice.
- Global Privacy Control keeps targeted advertising off, including when the shopper selects Accept all.
- When a shopper withdraws a category that has loaded scripts on the page, Privacy PRO saves the decision, expires configured cookies, and opens a fresh copy of the page to stop scripts that were already running. This also works after a cart update or shipping estimate. The new page retains the query string and removes the fragment. Previously transmitted data is outside the browser's control.
- Managed tags must be enrolled explicitly. Tracking embedded by other extensions, pixels rendered as images or iframes, server-side tracking, and third-party or HttpOnly cookies require changes in those integrations. GA4 setup covers the base tag. Ecommerce events need their own consent-aware integration.

## Database and uninstall

The plugin stores one settings row in Zen Cart's configuration table and one page registration under Tools. It creates no custom tables. Uninstall through Plugin Manager removes its settings and admin page. The browser's saved choices stay in local storage until they expire or the browser clears them.

## Troubleshooting

- **Tools > Privacy PRO is missing.** Verify that Plugin Manager shows the package as installed and enabled. Open another authorized admin page to trigger menu repair. If you use a restricted admin profile, check its Tools page permissions.
- **A tracker fires before consent.** Check the active template, extensions, tag manager, and CDN for an independent loader. Move the tracker under the appropriate consent category and remove the duplicate loader.
- **Merchant Center shows fewer purchases.** Confirm that the base tag loads after advertising consent and that your checkout integration sends a purchase event for consenting shoppers.

## Support and license

Maintained by Melanie Prough, [PRO-Webs, Inc.](https://pro-webs.net/). For free support and bug reports, use the [Privacy PRO support thread](https://www.zen-cart.com/threads/207534). Report security concerns privately through the [PRO-Webs helpdesk](https://prowebsinc.zohodesk.com/portal/en/newticket). Include the Zen Cart and PHP versions and the steps to reproduce the problem. Installation, configuration, and customization are separate services.

Distributed under the [GNU General Public License v2.0](LICENSE) without warranty. The [source repository](https://github.com/mprough/Privacy-PRO-for-Zen-Cart) contains the plugin code.
