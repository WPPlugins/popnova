=== Popnova – AI Popup Builder, Exit Intent & Newsletter Popups ===
Contributors: genleadsdev
Tags: popup, exit intent popup, newsletter popup, age verification, ai popup
Requires at least: 5.8
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 6.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Free popup builder with AI: exit intent and newsletter popups, age verification, signup forms for Mailchimp and Brevo, statistics, A/B tests.

== Description ==

Popnova is a free WordPress popup builder: create exit intent popups, newsletter and email opt-in popups, image popups, announcement bars, slide-ins and age verification popups without writing code. Pick a template, customize it in the visual editor, or describe it in a sentence and let the AI popup generator build it. Then choose when and where it appears.

Grow your email list (lead generation) with signup forms connected to Mailchimp, Brevo or MailerLite, and measure every popup with statistics and A/B testing. Works with WooCommerce for cart and product targeting.

Every feature is free: there is no paid version and no license key.

**Languages:** the admin screens are available in French and English (Popnova › Réglages › Langue de l’interface; Automatic follows the language of each WordPress user).

= Visual editor =

* Every setting is previewed live: colors, fonts, images, buttons, close button, animations.
* Separate settings for desktop, tablet and mobile (sizes, alignment, order of the elements).
* Save your creations in "My designs" to reuse them, and set a site-wide design shared by all your popups.

= Ready-made popup templates =

Newsletter, promotion, announcement, event, feedback, age verification, holidays and more. Every template can be fully customized.

= Image-only popups =

Already have a visual made with Canva or by your designer? Pick an "Image only" template, choose the image from the media library, and the popup is created. Three formats are available (centered, wide, corner), the image keeps its proportions, and it can link to any page.

= 4 display formats =

Centered window, full screen, top or bottom bar, or a small slide-in box in a corner that does not block navigation.

= 4 triggers =

* Immediately, when the page loads.
* After a delay, in seconds.
* On scroll, when the visitor has read 20% of the page.
* On exit intent, when the mouse leaves the page.

= Targeting and scheduling =

* The whole site, the home page, all posts, all pages, or specific pages.
* Start and end dates.
* How often the same visitor sees the popup again: every visit, 30 minutes, 1 hour, 4 hours, 1 day, 1 week, 1 month or 1 year.

= Advanced targeting =

A "Ciblage" panel in the visual editor, on top of the trigger and pages chosen in the popup settings:

* Devices: computer, tablet, mobile.
* Visitors: new or returning, logged in or not, after a number of pages viewed during the visit.
* Where the visitor comes from: search engine, social network, direct access, a given site, or a campaign link (for example utm_source=newsletter).
* WooCommerce (when installed): cart empty or not, minimum cart amount, product pages only, product categories.

The device, origin, new/returning, pages viewed and cart rules are checked in the visitor's browser, so they also work on cached pages.

= Create with AI (your own API key) =

* Popnova > Créer avec l’IA: describe the popup in a sentence ("Black Friday 30% off, black and gold, on exit intent, once a day"). The AI creates the design, the texts and the settings: trigger, frequency, schedule and pages.
* Live preview, then change it in a sentence ("bigger button, only on the home page") as many times as needed.
* Save it as a draft or publish it, then fine-tune it in the visual editor.
* It uses your own API key from Claude (Anthropic), OpenAI or Gemini (Google), which you paste in the "API Keys Agents" tab, and you choose the model. The provider bills your account directly. Without a key, the rest of Popnova works normally and nothing is sent.

= Signup form =

* A "Formulaire" panel in the visual editor: email only, or first name + email.
* Up to 3 extra fields: text, phone, number, list of choices or checkbox, optional or required, each sent to the matching field of your email service (Mailchimp merge tag, Brevo attribute, MailerLite field).
* Inline or stacked layout, field colors and corners, the button follows the popup's button style.
* Optional consent checkbox (GDPR), confirmation message, then keep the message, close the popup or open a page.
* A visitor who signed up does not see that popup again.
* Spam protection: hidden trap field and a limit of signups per visitor and per hour.

= Subscribers =

* Popnova > Inscrits: search, filter by popup, delete, CSV export (opens in Excel and Google Sheets).
* Personal data: subscribers are included in Tools > Export / Erase Personal Data.

= Mailchimp, Brevo, MailerLite =

* Popnova > Emailing: paste the API key of your account, the lists are fetched automatically.
* A default list, and a different list (or none) for each popup in the "Formulaire" panel.
* Each subscriber is sent right after signing up. If the service does not answer, the signup is kept and sent again later (3 attempts), and the Inscrits list shows the status with a "Renvoyer" link.
* Mailchimp: optional double opt-in. MailerLite: the current API (connect.mailerlite.com); old "MailerLite Classic" accounts are not supported.

= Statistics =

* Popnova > Statistiques: views, clicks, signups and closes per popup, over 7, 30 or 90 days, with click and conversion rates and daily charts.
* Visits of logged-in members of the site's team and of robots are not counted.

= A/B tests =

* Popnova > Tests A/B: create a version B of a popup (a copy you edit in the visual editor), then start the test.
* Each visitor sees version A or B (you choose the share of B, from 10 to 90 %) and keeps the same one at each visit.
* Views, clicks and signups per version, the difference between them and a reliability score; a verdict is given from 100 views per version and 95 % reliability.

= Age verification =

A dedicated mode keeps the popup on screen until the visitor confirms their age, with a blurred background.

= Also included =

* Popup content can come from the visual editor or from the WordPress editor (blocks and shortcodes).
* Import and export of your designs between sites.
* An option to let Editors manage popups.
* When you deactivate the plugin, you choose whether to keep or delete its data.

= Source code =

All the JavaScript and CSS files of the plugin are shipped as written, readable and unminified: there is no build step and no compiled file. The English template texts (assets/js/templates-en.js) are plain data, edited by hand.

== Installation ==

1. In your WordPress dashboard, go to Plugins > Add New and search for "Popnova", or upload the plugin's .zip file under Plugins > Add New > Upload Plugin.
2. Activate the plugin.
3. Open Popnova > New popup, pick a template and give your popup a name (or use Popnova > Créer avec l’IA with your own API key).
4. Customize it in the visual editor, then set when and where it appears.
5. Publish the popup. You can enable or pause each popup from the Popnova dashboard.

If you used the former "Popnova Pro" add-on: its features are now part of Popnova. Deactivate and delete "Popnova Pro"; your subscribers, statistics, email connections and API key are kept.

== Frequently Asked Questions ==

= Is Popnova free? =

Yes. Every feature described on this page is free, with no license key and no paid version. Only the optional AI generator needs your own API key from Claude, OpenAI or Gemini, billed by that provider.

= Do I need to know how to code? =

No. Everything is set in the visual editor with a live preview.

= Do popups work on mobile? =

Yes. Sizes, alignments and the order of the elements can be adjusted separately for desktop, tablet and mobile.

= Can I show only an image? =

Yes. The "Image only" templates show your visual alone, in three formats, with an optional link when it is clicked.

= How do I avoid annoying my visitors? =

Use the "show again after" setting so that the same visitor does not see a popup at every visit, and prefer the scroll or exit-intent triggers for marketing popups.

= I was using the "BApopup" plugin downloaded as a .zip. How do I switch? =

Popnova is the same plugin, now on WordPress.org. Deactivate "BApopup" and choose to keep its data, then activate Popnova: your popups, designs and settings are picked up as they are.

= Can I reuse my designs on another site? =

Yes. Export your designs from Popnova > Settings and import the file on the other site.

== Screenshots ==

1. The template library, with its category filters.
2. The visual editor with its live preview on desktop, tablet and mobile.
3. Popup settings: on/off, status, trigger and display location.
4. The Popnova dashboard: enable or pause each popup in one click.
5. An image-only popup on a website.

== External services ==

Popnova connects to the services below only in the cases described. No data is sent to the plugin author.

**Google Fonts.** When a popup's design uses one of the Google fonts offered in the editor (Inter, Poppins, Montserrat, DM Sans, Space Grotesk, Lato, Playfair Display, Bebas Neue), the font is loaded from Google Fonts (fonts.googleapis.com and fonts.gstatic.com) on the pages where that popup is displayed. The visitor's browser then sends its IP address and user agent to Google. No font is loaded from Google when the popups use the theme font, System UI or Georgia. [Terms of service](https://policies.google.com/terms), [privacy policy](https://policies.google.com/privacy).

**AI providers (Create with AI, optional).** Only after an administrator saves their own API key in Popnova > Créer avec l’IA > API Keys Agents. When the key is saved, the site sends it to the chosen provider to check it and list the available models. Then, each time a user clicks "Créer le popup" or "Modifier", the site sends the request typed by the user, the list of Popnova design settings, the titles of the site's pages and, when refining, the current popup design, with the API key, to the chosen provider only:

* Anthropic Claude (api.anthropic.com): [terms](https://www.anthropic.com/legal/commercial-terms), [privacy policy](https://www.anthropic.com/legal/privacy).
* OpenAI (api.openai.com): [terms](https://openai.com/policies/services-agreement/), [privacy policy](https://openai.com/policies/privacy-policy/).
* Google Gemini (generativelanguage.googleapis.com): [terms](https://ai.google.dev/gemini-api/terms), [privacy policy](https://policies.google.com/privacy).

**Email marketing services (optional).** Only after an administrator connects an account in Popnova > Emailing. When connecting, the site sends the API key to the service to fetch the lists. Then, each time a visitor signs up through a popup form, the site sends the email address, the first name and the extra fields that have a field name to the list chosen for that popup:

* Mailchimp (api.mailchimp.com): [terms](https://mailchimp.com/legal/terms/), [privacy policy](https://www.intuit.com/privacy/statement/).
* Brevo (api.brevo.com): [terms](https://www.brevo.com/legal/termsofuse/), [privacy policy](https://www.brevo.com/legal/privacypolicy/).
* MailerLite (connect.mailerlite.com): [terms](https://www.mailerlite.com/legal/terms-of-service), [privacy policy](https://www.mailerlite.com/legal/privacy-policy).

== Privacy ==

Popnova has no tracking and sends nothing to the plugin author. The data sent to third parties is described under External services.

Each signup stores the email address, the first name and the extra fields when they are asked, the consent box state, the page where the visitor signed up and the date, in the table `{prefix}bapopup_subscribers` of your site.

The API keys (AI provider, email services) are stored in options of your site that are not loaded on every page, and are never shown in full in the admin.

To limit spam and abuse, the visitor's IP address is hashed (with a secret key of your site) and kept for one hour in a transient, to count their signups and statistics events. The address itself is never stored.

Statistics are anonymous: when a popup is shown, clicked or closed, the visitor's browser sends the popup ID and the event name to your site; only daily totals per popup are stored, in the table `{prefix}bapopup_stats`.

Popnova stores these cookies in the visitor's browser (never sent to a third party):

* `bapopup_{popup ID}`: remembers that a popup was shown, so it is not shown again before the delay chosen in its settings. Set only when that delay is longer than "every visit".
* `bapopup_age_verified`: remembers that the visitor confirmed their age in an age verification popup.
* `bapopup_done_{popup ID}`: remembers, for one year, that the visitor signed up through that popup, so it is not shown to them again.

For the advanced targeting rules and A/B tests, the visitor's browser also keeps, on the visitor's device only: the date of the first visit (localStorage `bapopup_pro_first`), for the current visit the referring page, the landing page and the number of pages viewed (sessionStorage `bapopup_pro_*`), and during an A/B test the version shown (localStorage `bapopup_pro_ab_{popup ID}`).

Deleting the plugin (or deactivating it with "delete all data") removes its popups, settings, subscribers and statistics.

== Changelog ==

= 6.0 =
* Everything is free: the features of the former "Popnova Pro" add-on are now part of Popnova (signup form, subscribers, Mailchimp, Brevo and MailerLite, statistics, advanced targeting, A/B tests, Create with AI). No license key anymore.
* Create with AI works with your own Claude, OpenAI or Gemini API key.
* assets/js/templates-en.js is now formatted as readable data.

= 5.8 =
* Buttons: the secondary button can have its own style (Personnalisé): colors, border, corners, shadow, text, size and effects, separate from the main button. Each button has its Normal / Survol / Texte & taille tabs.
* Visual editor: grey headers on the groups of settings.

= 5.7 =
* The Popnova screens have new addresses (admin.php?page=popnova…); old links and bookmarks still work.
* Popups are now stored with the "popnova" post type; existing popups are moved automatically, with their design, settings and statistics.

= 5.5 =
* Admin screens in French and English (Popnova › Réglages › Langue de l’interface).
* New logo and menu icon.

= 5.4 =
* New name: Popnova (submitted as "BA Popup").
* Removed the custom CSS and JavaScript fields: use the WordPress Customizer (Additional CSS) or your theme instead.
* The Popnova menu now sits after the core WordPress menus.

= 5.3 =
* Developer hooks: `bapopup_should_display` filter (whether a popup is printed on the page) and the cancelable `bapopup:beforeshow` browser event (fired just before a popup opens; a listener can keep the popup closed, or show another design by setting `event.detail.design`).

= 5.2 =
* Developer hooks for extensions: `bapopup_design_schema` and `bapopup_design_content_keys` filters, `bapopup_admin_enqueue` and `bapopup_enqueue_frontend` actions, `BApopupRender.registerElement()` for new popup elements, and `window.BApopupDesignerExtensions` for new visual editor panels.

= 5.1 =
* New name (formerly BApopup), published on WordPress.org.
* Removed the Elementor integration and its widgets: popup content now comes from the visual editor or the WordPress editor (blocks and shortcodes).
* Popups are no longer reachable at their own public address.
* Security hardening: stricter validation of every saved setting, prepared database queries, escaped output, scripts and styles loaded through WordPress.

= 5.0 =
* Image-only templates: centered, wide and corner formats, with an optional link on the image.

== Upgrade Notice ==

= 6.0 =
All features are now included for free. If the former "Popnova Pro" add-on is installed, deactivate and delete it after updating: your data is kept.

= 5.4 =
The custom CSS and JavaScript fields have been removed: move any custom CSS to Appearance > Customize > Additional CSS.

= 5.3 =
Adds hooks used by extensions. No change for your existing popups.

= 5.2 =
Adds hooks used by extensions. No change for your existing popups.

= 5.1 =
The Elementor integration has been removed. Popups built with Elementor now show their WordPress editor content: check them after updating.
