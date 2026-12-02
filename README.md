# Privacy PRO for Zen Cart

Privacy PRO gives shoppers an expandable privacy panel and a persistent Privacy settings button. Essential services are always on. Preferences, analytics, and targeted advertising start off and are handled separately.

**[Download the v1.0.3 install ZIP](./Privacy-PRO-for-Zen-Cart-v1.0.3.zip?raw=true)**

## Install and configure

1. Extract the ZIP and upload its `zc_plugins` folder into the Zen Cart root. The manifest should be at `zc_plugins/PrivacyPRO/v1.0.3/manifest.php`.
2. Go to **Modules > Plugin Manager** and install **Privacy PRO for Zen Cart**. The package targets Zen Cart 2.0.1 through 2.2.2 and uses the storefront's `NOTIFY_HTML_HEAD_END` hook. Responsive Classic and the maintained Bootstrap template provide this hook.
3. Go to **Tools > Privacy PRO**. Set the storefront copy, policy links, location of the settings button, accent color, choice lifetime, and tracking categories. Blank policy links use Zen Cart's Privacy Notice and Conditions of Use pages. All storefront copy uses one store-wide set of labels.
4. Move your optional tracking tags into Privacy PRO or wrap them as described below. Remove their original loaders, including duplicate header tags, tag-manager triggers, and advertising pixels. Then enable Privacy PRO and save.
5. Test in a clean browser window. Before making a choice and after rejecting optional services, the Network panel should show zero requests to the managed trackers. Test acceptance, custom choices, reopening the panel, withdrawal, cart, and checkout. Repeat on mobile and with Global Privacy Control if available.

Installation starts with the storefront feature off. Plugin Manager uninstall removes the admin menu entry and settings. Installed files can then be removed from `zc_plugins`.

For an existing installation, upload the new version folder alongside the installed version, then select **Upgrade** in **Modules > Plugin Manager**. Saved settings are retained. Increment the consent revision if adding Merchant Center expands the scope of a previously saved choice.

The **Privacy button styling** section controls text, hover background and text, normal and hover borders, border width, and corner radius. Use the **Accent color** for the button's resting background and **Settings button** to change its label. Set the border width to zero to hide the floating button border. Hover background, text, and border colors also apply to the pop-up buttons on hover and keyboard focus.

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
- When a shopper withdraws a category that has loaded scripts on the page, Privacy PRO saves the decision, expires configured cookies, and opens a fresh copy of the page to stop scripts that were already running. Previously transmitted data is outside the browser's control.
- Managed tags must be enrolled explicitly. Tracking embedded by other extensions, pixels rendered as images or iframes, server-side tracking, and third-party or HttpOnly cookies require changes in those integrations. GA4 setup covers the base tag. Ecommerce events need their own consent-aware integration.
