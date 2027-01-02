=== IslandWebStack Template Kit Importer for Breakdance ===
Contributors: haivevistal
Tags: breakdance, templates, template kits, page builder, import
Requires at least: 6.3
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.7
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Import website template kits into Breakdance 3 as editable elements: pages, header, footer, 404, styles and menu, with your client's details.

== Description ==

IslandWebStack Template Kit Importer for Breakdance connects your site to an online library of website template kits and imports any kit as native, fully editable Breakdance 3 elements.

**This plugin requires the Breakdance page builder, version 3.0 or newer, to be installed and active.** Breakdance is a commercial plugin that is not available from WordPress.org. Without it you can still browse and preview kits, but the import buttons are disabled and a notice explains why.

This plugin is an independent product by IslandWebStack. It is not affiliated with, endorsed by or sponsored by Breakdance or Soflyy. Breakdance is a trademark of its owner and is named here only to describe what the plugin works with.

= What an import does =

* Copies the kit's images into your Media Library, so your site serves them itself.
* Builds each page with Breakdance's own HTML converter, so every section, heading, button and image is a normal Breakdance element you can edit.
* Creates header, footer and 404 templates and sets them to show site-wide.
* Loads the kit's styles site-wide with low priority, so anything you style in Breakdance wins.
* Optionally sets the kit's home page as your front page and creates a menu.
* Can update what an earlier import of the same kit made, instead of adding copies.

= Customer details =

Under IslandWebStack Kits > Customer Details, enter the business the site is for: logo (and an optional light logo for dark footers), name, short name, tagline, short description, phone, email, address, hours and social links. Each import then swaps the kit's demo business for these details in the pages, header, footer and 404 page, adds social icons to the footer and can set the WordPress site title, tagline and logo. Blank fields keep the kit's demo text. These details stay on your site; they are never sent to the template library.

= Free and paid kits =

The kit browser has search and filters for industry, style and price (All, Free, Paid). Free kits import straight away, with no license key and no account. Paid kits are sold in the template library: their card shows a Buy button that opens the kit's page in the library in a new tab, and an Import button that works once a license key covering the kit is saved under License & Settings. The plugin itself has no locked features; paid kits are content delivered by the library service.

= Custom builds =

Kits you customise with the library's "Build your own" tool import the same way. With a license key saved, the Kits screen lists the builds saved on the library account that holds that key, and any build can also be imported by its code (build- followed by 10 letters and numbers).

= Privacy first =

The plugin does not contact the template library until an administrator reads what is shared and clicks "Connect to the template library". You can disconnect at any time. The plugin collects no tracking or analytics data, adds nothing to your front end except the imported kit's styles and fonts, and adds no "powered by" links.

== External services ==

This plugin relies on two external services.

= Template library (bd-templates.islandwebstack.com) =

The template library at https://bd-templates.islandwebstack.com provides the list of kits, the kit content (page HTML, CSS, image files and menu) and license checks for paid kits. It is run by IslandWebStack.

Nothing is sent to it until an administrator clicks "Connect to the template library" on the plugin's first screen. After that:

* When you open the Kits screen (cached for an hour), the plugin requests the kit list. No site data is sent with this request.
* When you save, verify or deactivate a license key, the plugin sends the key and your site's address.
* When you import a kit or build, the plugin sends the kit name or build code and your site's address, plus your license key when one is saved and the kit is not free. Images are then downloaded from the library and copied into your Media Library.
* When a license key is saved, the plugin sends the key to list the custom builds on the library account that holds it.
* While you are on the plugin's admin screens, your browser loads kit thumbnails from the library, and Preview, Buy and Edit buttons open library pages in a new tab.

As with any web request, the library also sees your server's IP address (and your browser's, for thumbnails). Your customer details, content and visitors' data are never sent. Disconnecting under IslandWebStack Kits > License & Settings stops all requests.

* Terms of use: https://bd-templates.islandwebstack.com/terms
* Privacy policy: https://bd-templates.islandwebstack.com/privacy

= Google Fonts =

Each kit uses fonts from Google Fonts. After you import a kit, the plugin adds that kit's Google Fonts stylesheet (from fonts.googleapis.com, which loads font files from fonts.gstatic.com) to the pages of your site and the Breakdance builder. Your visitors' browsers then request the fonts from Google, which receives their IP address and browser details. Nothing is loaded from Google before a kit is imported. You can turn this off under IslandWebStack Kits > License & Settings > Fonts (for example to host the fonts yourself).

* Google Fonts: https://fonts.google.com/
* Google terms of service: https://policies.google.com/terms
* Google privacy policy: https://policies.google.com/privacy

== Installation ==

1. Install and activate Breakdance 3.0 or newer.
2. Install this plugin from Plugins > Add New, or upload the plugin folder to `/wp-content/plugins/`, then activate it.
3. Go to IslandWebStack Kits > Kits, read what is shared with the template library and click "Connect to the template library".
4. Optional: enter your client's business under IslandWebStack Kits > Customer Details.
5. Pick a kit and click Import. For paid kits, buy the kit in the library and save the license key under IslandWebStack Kits > License & Settings first.

== Frequently Asked Questions ==

= Do I need Breakdance? =

Yes. The plugin turns kits into Breakdance elements using the HTML converter built into Breakdance 3.0 and newer. Without Breakdance you can browse and preview kits, but not import them.

= Is this an official Breakdance product? =

No. It is made by IslandWebStack and is not affiliated with or endorsed by Breakdance or Soflyy.

= Do free kits need an account or a license key? =

No. Free kits import with no key and no account. You only need to connect the plugin to the template library once.

= What does the plugin send to the template library? =

Only what is listed under External services: your site's address, your license key if you enter one, and the kits you choose to import. Nothing is sent before you click "Connect to the template library".

= Will my visitors load anything from the template library? =

No. Images are copied into your Media Library and the kit's styles are saved in your site's database. The only outside request on your front end is the kit's Google Fonts stylesheet, which you can turn off.

= Can I edit everything after importing? =

Yes. Pages, header, footer and 404 are ordinary Breakdance content. Styling you add in Breakdance always wins over the kit's base styles.

= Do the contact forms in the kits work? =

They are design placeholders: they show how a form fits the page, but they do not send or save anything. Before your site goes live, replace each one with a working form, for example Breakdance's own form element or the shortcode of a form plugin, and send yourself a test message.

= How do I use my license on another site? =

Under License & Settings, click "Deactivate on this site". That frees this site's place on the key.

= What happens when I delete the plugin? =

Its settings, cached data and kit styles are removed. Pages, templates, menus and images you imported stay, because they are your site's content.

== Changelog ==

= 1.0.7 =
* Kit styles are now kept in the database instead of a file in the uploads folder, and are cleaned again when they are printed. Sites with an imported kit switch over by themselves; nothing needs to be imported again.
* Loads no WordPress admin files that WordPress has loaded already.
* The kit pictures on the Kits screen no longer tell the template library which site they are shown on.

= 1.0.6 =
* The import window and the FAQ now say that the contact forms in kits are placeholders that need to be replaced with a working form.

= 1.0.5 =
* New name: IslandWebStack Template Kit Importer for Breakdance, because the business behind it is now called IslandWebStack. The admin menu is now IslandWebStack Kits and the template library moved to bd-templates.islandwebstack.com.
* Sites that used BoholWeb Template Kit Importer for Breakdance (1.0.3 or 1.0.4) or Premium Templates Importer for Breakdance keep their settings, license key, customer details, imported kits and kit styles. The earlier plugin is turned off only once every kit stylesheet has been copied; until then it stays on, a notice explains why, and the copy is tried again later.

= 1.0.4 =
* Carries over kit stylesheets safely from the plugin's earlier names, and loads admin files only on the plugin's own screens.

= 1.0.3 =
* New name: BoholWeb Template Kit Importer for Breakdance (previously Premium Templates Importer for Breakdance). Settings, license key and imported kits carry over.

= 1.0.2 =
* Security hardening for kit content, downloads, menus and permissions. The saved license key is hidden on the settings screen.

= 1.0.1 =
* Clearer message when Breakdance is missing, inactive or older than 3.0.

= 1.0.0 =
* First version.

== Upgrade Notice ==

= 1.0.5 =
The plugin has a new name. Install it, activate it and delete the older plugin; your settings, kits and styles carry over.
