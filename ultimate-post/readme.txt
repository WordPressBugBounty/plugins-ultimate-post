=== Post Grid & Slider Layouts – PostX ===
Contributors: wpxpo, anik4e, jakirhasan
Tags: post grid, post slider, blog post grid, post carousel, post display
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 5.2.8
License: GPLv3
License URI: http://www.gnu.org/licenses/gpl-3.0.html

Design professional news and magazine sites with post grid, slider, list layouts, advanced post filters, and pagination.

== Description ==

🥇 A Post Grid plugin for WordPress blogs, news, and magazine websites
📄 Display posts, pages, or a public custom post type with **Post Grids, Post Lists, Post Sliders, Post Carousels, Post Modules, and more**.
💕 Built by **WPXPO**, used by thousands of websites
📞 Dedicated support team ready to help

🔥 [**PostX Pro**](https://www.wpxpo.com/product/postx/) | 📃 [**Starter Templates**](https://www.wpxpo.com/product/postx/templates/)

PostX is a post grid plugin for WordPress that helps you build news, magazine, and blog layouts in the block editor. Display posts in customizable grids and lists, start with free templates and patterns, or choose PostX Pro for additional designs and advanced features.

## Watch PostX in Action ##

[youtube https://www.youtube.com/watch?v=FYgSe7kgb6M]

## Free Blocks and Features in PostX ##

The free version includes post blocks for Gutenberg and a selection of free patterns, page templates, and starter sites. In a post block, you can select one public post type at a time.

✅ **Post Grid:** Choose from seven post grid blocks to display articles in grid-based sections.

✅ **Post List:** Use four post list blocks to arrange articles in list formats.

✅ **Post Slider and Post Module:** Show posts in two slider blocks and two module blocks.

✅ **News Ticker:** Display headlines in a vertical or horizontal ticker.

✅ **Search:** Add an Ajax-powered search block to help visitors find posts.

✅ **Advanced Filter:** Let readers filter posts by category, tag, author and order without a page reload.

✅ **Pagination:** Add Load More, numeric, or next/previous navigation to post blocks.

✅ **Taxonomy, Dark/Light and YouTube Gallery:** List categories and tags, add a dark mode switch, and show videos from a YouTube channel or playlist.

✅ **Row and Wrapper:** Structure page sections and group related blocks.

✅ **List and Button Group:** Present lists and add buttons that guide readers to another page.

✅ **Image Gallery:** Display multiple images together in a gallery.

✅ **Accordion:** Place supporting content inside expandable sections.

✅ **Tabs:** Organize content into separate tabs.

✅ **Table of Contents:** Help readers jump to headings within longer posts.

✅ **Dynamic Site Builder:** Create custom designs for home, single-post, archive, category, tag, author, search, and other pages.

✅ **Dynamic Content:** Insert post data such as excerpts, dates, and author names into PostX blocks.

✅ **Custom Font:** Upload custom fonts and use them in PostX blocks with typography controls.

✅ **Saved Templates:** Create unlimited reusable templates by converting Gutenberg block designs into shortcodes.

✅ **Page Builder Integrations:** Reuse designs through Saved Templates with Elementor, Divi, WPBakery, Oxygen, Bricks Builder, and Beaver Builder.


## More Advanced Features in PostX Pro ##
PostX Pro adds **180+ premium patterns and 36+ premium starter sites**, along with additional page templates and block layouts. More features are listed below:

⭐ **Premium Post Layouts:** Add designs for grids, lists, sliders, and modules, including video popups and image flip effects.

⭐ **Mega Menu:** Add navigation panels with custom layouts and content to the Menu block.

⭐ **Advanced Query:** Combine post types and taxonomies, use Quick Query presets, and exclude selected authors or categories.

⭐ **Advanced Filters and Pagination:** Add search, custom taxonomy, and sorting filters, plus more pagination options and infinite scroll.

⭐ **Dynamic Content Integrations:** Display fields from ACF, Meta Box, and Pods in PostX layouts.

⭐ **Front End Post Submission:** Let writers submit posts without entering the WordPress dashboard.

⭐ **Reading Progress Bar:** Show readers how far they have scrolled through a post.

Explore [**PostX Pro**](https://www.wpxpo.com/product/postx/) for the additional designs and features.

## Learn How to Build a News Website with PostX ##

[youtube https://www.youtube.com/watch?v=xbOsCVvx1a0]

== What Reviewers Say ==

Check out what Paul C (WPTuts) had to say about PostX.
[youtube https://www.youtube.com/watch?v=fh72g1wPVa0]
Check out the video of Jack Cao and learn how to create a News Magazine Website for free.
[youtube https://www.youtube.com/watch?v=X4vKrjcSpI8]
Check out how Alyssa creates a complete news website in minutes using PostX.
[youtube https://www.youtube.com/watch?v=s9w8Mt34_AQ]

== Translations  ==

PostX plugin is compatible with WPML Plugin and also it works perfectly with loco translate plugin.
You can Translate PostX on [translate.wordpress.org](https://translate.wordpress.org/projects/wp-plugins/ultimate-post/).

== Author ==

Developed by [WPXPO](https://www.wpxpo.com). [Contribute to Gutenberg Post Blocks on Bitbucket](https://bitbucket.org/wpstabon/ultimate-post/src/dev/) and join the party.

== Development ==

The matching human-readable JavaScript, React and stylesheet sources for this package are included in `src/`. The plugin root includes the build inputs: `package.json`, `package-lock.json`, `webpack.config.js`, `gulpfile.mjs`, `generate-style-schema.cjs`, `.babelrc`, `tsconfig.json` and `eslint.config.mjs`.

To rebuild the frontend, block editor, dashboard and setup assets, use a Node.js version matching the `engines` requirement in `package.json`, run `npm ci`, then run `npm run build-release:ci`. Run `npm run build-package:ci` to create the installable ZIP. These sources and build inputs travel with the package, including changes that have not yet reached a public repository branch.

The public development repository is available below. It can contain changes beyond this package; use the included sources when rebuilding this package:

https://bitbucket.org/wpstabon/ultimate-post/src/dev/

== Privacy ==

PostX stores view totals in WordPress. The browser's local storage keeps editor preferences, dashboard notice state, and data loaded from your own site. The Post Comments block uses WordPress's comment form and its optional comment cookies.

* `ultp_view_<post_id>`: default on individual posts. After the page loads, PostX's script stores the time the view counts until (24 hours) in the browser's local storage, so the same browser is not counted again, and sends the view to your own site through `admin-ajax.php`. If local storage is blocked, the script keeps a first-party cookie with the same name for 24 hours instead. On AMP pages the view is sent by an AMP pixel, and that response sets the cookie. Nothing is sent to other sites. Saving **Disable Post View Cookies** (PostX > Settings > General Settings) stops counting; existing entries expire.
* `ultplocalDLMode`: saves a visitor's dark/light choice for 60 days after using the toggle, separately from view counting. Both cookies are first-party and contain no name or email.

== External services ==

Activation and the PostX dashboard Home screen do not automatically fetch the WPXPO template catalogue or preview images. Browser requests may reveal a visitor’s IP, browser details, referrer, or cookies. Server requests reveal the server IP and may include the site URL and WordPress version.

* **[WPXPO template library](https://postxkit.wpxpo.com/).** Opening Starter Sites, Site Builder, or an editor library fetches uncached catalogues and may load preview images before import. Previews and imports may load a live demo and send the selected item ID, request type, PostX version, and starter-site URL. Applicable requests include a saved licence key when Pro is active; the Free editor licence field is empty. Imported content may still load media from its original host. [Privacy](https://www.wpxpo.com/policy/privacy/)

* **WordPress.org.** Importing a starter site with “Install required plugins” selected sends the listed plugin slugs to WordPress.org to download missing plugins. [Privacy](https://wordpress.org/about/privacy/)

* **Google Fonts.** Remote fonts are off by default. Enabling them lets pages, the editor, and previews request selected font families and variants from Google. [Privacy](https://policies.google.com/privacy) | [Fonts privacy FAQ](https://developers.google.com/fonts/faq/privacy)

* **YouTube.** Help-video players load on click. Gallery previews and published galleries may load video data, thumbnails, and players before playback, sending the API key, channel, playlist or handle, and request options. Editor players also send the site origin. Featured videos may send their URL and dimensions from your server for embed details before playback. [Privacy](https://policies.google.com/privacy)

* **Vimeo.** Popup players load on click. Rendering a featured video may first send its URL and dimensions from your server for embed details. [Privacy](https://vimeo.com/privacy)


== Installation ==

= Minimum Requirements =

* WordPress 6.0 or greater
* PHP version 7.4 or greater
* MySQL version 5.6 or greater

= Automatic installation =

Automatic installation is the easiest option as WordPress handles the file transfers itself and you don’t even need to leave your web browser.

1. Go to your WordPress Plugin installation menu (Dashboard > Plugins > Add New)
2. In the search field type PostX and press enter.
3. Click "Install Now" and then "Activate"


= Manual installation =

For Manual installation, you download our product from WordPress directory uploading it to your web-server via your FTP or CPanel application.

1. Download the plugin and unzip it
2. Using an FTP program or CPanel upload the unzipped plugin folder to your WordPress installation’s wp-content/plugins/ directory.
3. Activate the plugin from the Plugins menu (Dashboard > Plugins > Installed Plugins) within the WordPress admin.

= Upgrading =

Automatic update working great for this plugin. If you customize the plugin make sure to store a backup before update.

Sometimes because of the permalink issue during the plugin update, just go to WordPress > Settings > Permalinks and hit the ‘Save’ button.


== Frequently Asked Questions ==

Find answers about the block editor, free designs, Pro features, and support.

= Is PostX a Gutenberg blocks plugin? =

Yes. PostX adds blocks and design tools to the WordPress block editor for building news, magazine, and blog layouts.

= Do I need coding knowledge to use PostX? =

No. You can add blocks, import available designs, and customize layouts through the editor settings.

= Are all templates and patterns free? =

No. The free plugin includes a selection of starter sites, templates, and patterns. Premium designs require PostX Pro.

= Do I need PostX Pro to use the free plugin? =

No. The free plugin works on its own. PostX Pro requires the free plugin and adds the features listed above; premium imports and Pro editor controls require a valid Pro licence.

= Where can I request new features? =

We are available on the WordPress support forum.

= Where can I report bugs and contribute to the project? =

Bugs can be reported on the WordPress support forum.

= Does PostX support WordPress 5.x? =

No. PostX requires WordPress 6.0 or greater and PHP 7.4 or greater.

== Screenshots ==
 
1. Post query settings for selecting and ordering content.
2. Pagination settings for supported post blocks.
3. Ajax post filtering by category and tag.
4. Post Slider block with responsive images.
5. Starter sites for news, magazine, and blog websites.
6. Premade post block designs.
7. Post block layout variations.
8. PostX addons, including free tools and separate Pro features.
9. Table of Contents block settings and designs.
10. News Ticker block for displaying headlines.
11. Reusing PostX designs with Elementor and Saved Templates.


== Changelog ==
= 5.2.8 – 23 December 2026 =
* Security: Comment text in the Tabs and Accordion blocks can no longer become HTML through an icon placeholder (reported by Wordfence, CVE-2026-157887)
* New: Fonts installed in Appearance > Fonts (the WordPress Font Library) can be chosen in every PostX font setting and Global Style preset, listed as "WordPress Fonts"
* New: Fonts that come with the active theme can be chosen in PostX font settings, listed as "Theme Fonts"
* New: "Copy to Font Library" action on the Custom Fonts screen adds a Custom Font to Appearance > Fonts with the same files
* Update: On WordPress 7.0 and later, new fonts are added in Appearance > Fonts instead of as Custom Fonts. Existing Custom Fonts keep working and can still be edited
* Update: Text that uses a Google font also included with the active theme now loads the theme's font files instead of loading the font from Google. A weight the theme does not include still loads from Google
* Update: Draft previews and visitors that run no JavaScript (most bots) are no longer counted as views
* Fix: Post views are counted in the browser after the page loads, so single posts no longer set a cookie and page caches (such as SiteGround) can cache them. Clear your page cache after updating so cached posts get the new counter
* Fix: Post views that arrived at the same moment could be lost; every view is now saved
* Fix: The chosen font weight is kept when the font family is changed
* Fix: Google fonts were listed twice in the font picker
* Fix: The Custom Fonts screen preview was cut off on screens narrower than 1350px
* Fix: PostX no longer hides other plugins' admin notices. On the Site Builder page they show at the bottom
* Fix: Saved Templates shown with the [postx_template] shortcode or in Elementor, WPBakery, Oxygen and Beaver Builder could load without their styles
* Fix: PostX blocks in posts shown inside a loop (Query Loop Post Content, full-content archives and theme builder post content widgets) could load without their styles
* Fix: YouTube Gallery and Tabs blocks could show without their styles when used outside their own post

= 5.2.7 – 21 December 2026 =
* Security: Advanced Search "no result" and "more results" texts are shown as saved, so text shaped like a JSON list can no longer become HTML in the search results
* New: Ads in the Site Builder Post Content block
* New: The Table of Contents block now works in Site Builder templates
* New: You can now create patterns from all PostX blocks except the Site Builder blocks
* Update: Google Fonts now load in one request, so pages load faster
* Update: Order By and Order are hidden for Specific Posts and Custom Selections when PostX Pro shows those posts in the order you set
* Fix: The PostX module's styles did not load on the front end in Divi 4
* Fix: The PostX module works in Divi 5, on the front end and in the Visual Builder
* Fix: The Filter Clear block's alignment and the Menu block's mobile popup width are kept after the page is reloaded
* Fix: Specific Posts lists saved by older versions show the chosen posts again
* Fix: Block themes showed both the theme header and footer and the Site Builder ones
* Fix: Shortcodes inside synced patterns now run in PostX Saved Templates and Site Builder templates
* Fix: Multi-select search fields list each selected item once, with up, down and remove buttons, and no longer crash on lists saved by older versions
* Fix: The cards on the PostX dashboard's Our Plugins page have a divider between the description and the buttons
* Fix: In Post List #1 layouts with a large first post, Large Title Typography now styles the large title and Typography styles the small titles
* Fix: Large Global Style typography presets no longer overflow the preset list in Typography settings
* Fix: Large and small post settings that were missing from the sidebar now show: Small Item Meta (Post Grid #3), the large post's full excerpt and excerpt limit (Post List #1, #2 and #4), Small Item Read More (Post Module #1), and Small Excerpt Limit and Large Excerpt Color (Post Module #2)
* Fix: Post Module #2's "Padding Large Item" and Post List #1's "Padding ( Large Post )" now apply


[See changelog for all versions](https://plugins.svn.wordpress.org/ultimate-post/trunk/changelog.txt).
