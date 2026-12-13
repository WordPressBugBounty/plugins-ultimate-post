=== Post Grid & Slider Layouts – PostX ===
Contributors: wpxpo, anik4e, jakirhasan
Tags: post grid, post slider, blog post grid, post carousel, post display
Requires at least: 6.0
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 5.2.3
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

* `ultp_view_<post_id>`: default on individual posts; stores `1` for 24 hours to avoid recounting a browser. Saving **Disable Post View Cookies** (PostX > Settings > General Settings) stops new cookies and counts; existing cookies expire.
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
= 5.2.3 – 13 December 2026 =
* Security: The Breadcrumb and Archive Title blocks on search results pages no longer let a search term be read as a shortcode

= 5.2.2 – 9 December 2026 =
* Fix: Menu block now switches to the hamburger icon below its breakpoint on the front end
* Fix: Slow page loads and timeouts on large sites using Advanced Filters
* Fix: HTML comments in PostX template output no longer show as text or cut off the content after them

= 5.2.1 – 8 December 2026 =
* Fix: Sites using Blocksy Companion Pro no longer show a fatal error on the front end

= 5.2.0 – 6 December 2026 =
* Update: Refreshed dashboard, add-on settings and setup wizard, built with WordPress's own editor components
* Update: Editor settings panels (typography, border, box shadow, dimension, alignment, range, select, media and more) now use WordPress's own controls for better accessibility and consistency
* Update: New topbar settings with preset colour and preset typography options
* Update: The dashboard intro video card shows a poster image behind the play icon
* Fix: Starter site imports no longer skip MailChimp forms
* Fix: Font Size and Line Height fields line up in the preset typography popover
* Fix: The editor build works on case-sensitive file systems

= 5.1.9 – 30 November 2026 =
* Fix: Pages build faster on block themes: the block style schema is read once per request instead of on every call
* Fix: Blocks saved in non-public post types, such as a theme's layout parts, load their CSS for logged-out visitors
* Fix: Block typography, colours and text keep their characters when PostX writes block content (synced patterns, template duplicates and starter site imports)
* Fix: A category or tag filter keeps the block's Ascending order when the page has no Order filter
* Fix: Site Builder templates keep template elements, file upload forms and output elements from other plugins' blocks
* Fix: The add-on settings window and its multiselect dropdown no longer clip or hide options

= 5.1.8 – 19 November 2026 =
* Update: New plugin name, tags and short description in the readme and plugin header
* Fix: The noscript fallback of lazy-loaded images is kept in rendered content

= 5.1.7 – 12 November 2026 =
* Update: The PostX dashboard Home screen no longer contacts the PostX template service or loads remote preview images. The service is contacted only when you open Starter Sites, Site Builder, the editor's Template Kits / Builder Library button or a block's Ready-made Design button
* Update: The readme scopes the activation and dashboard Home statement to the WPXPO template catalogue and preview images, while retaining the external-service and remote-media disclosures

= 5.1.6 – 09 November 2026 =
* Update: Post List #4 draws Load More and its navigation itself. They no longer depend on an add-on
* Update: Remote Google Fonts is off until "Enable Remote Google Fonts" is turned on in PostX settings. It was on by default before
* Update: Responsive hide rules, Title Hover Effects and Animation Color, the date formats of Post Date Meta and Advance Post Meta, and the News Ticker time badge format are provided by PostX Pro. Free keeps its default output and shows upgrade cards for the rest. Requires PostX Pro 1.11.0 or later
* Update: The readme has a Privacy section, and External services lists what each service receives and when
* Fix: The first-image output of Post List #1 is filtered before it is printed
* Fix: The Archive Title background URL in layout 2 is encoded, so it cannot add CSS declarations
* Fix: Core upgrader files are no longer included directly

= 5.1.5 – 04 November 2026 =
* Fix: CSS printed or saved by the plugin is checked with a CSS sanitizer that keeps only declarations WordPress allows, so it cannot close its style tag or load scripts
* Update: PostX Pro now draws the filter bar of Post Grid #5, #6, #7, Post List #4 and Post Module #1, #2, the Post Grid #5 navigation, the navigation below the posts in Post Grid #6, #7 and Post Module #1, and the Load More and navigation of Post List #4. If you use PostX Pro, update it as well to keep them
* Update: A saved Mega Menu block is shown like any other block
* Fix: The Builder screen shows the Condition button again
* Fix: The YouTube Gallery Inline layout thumbnail loads on case-sensitive servers

= 5.1.4 – 01 November 2026 =
* Fix: The Search block's live results require a valid front-end nonce and list only published posts of public post types
* Fix: Admin requests check the security nonce and the user's permission as two separate steps
* Fix: Custom font uploads check the media uploader's nonce and the user's permission
* Fix: Site Builder templates, the template shortcode, page-builder modules and inline CSS are escaped with WordPress's own wp_kses() and wp_strip_all_tags()
* Fix: The video popup works in Site Builder templates, AJAX pagination and the template shortcode
* Fix: Advanced Filter keeps the block's Taxonomy Relation
* Fix: Shape Divider previews show in the Row block's Type dropdown
* Update: In Site Builder templates and the template shortcode, posts embedded from X, Instagram and TikTok show as a quote with a link, because their loader script is no longer printed

= 5.1.3 – 28 October 2026 =
* Fix: Site Builder templates, the template shortcode and AJAX pagination no longer print inline scripts from the rendered content; embeds from X, Instagram and TikTok keep working
* Fix: Escaping for the CSS printed by the Oxygen, Bricks, Elementor and Divi modules, and for the dark logo and custom font URLs
* Fix: Block and preset CSS is escaped so it cannot close its style tag
* Fix: Bricks wrapper attributes are filtered before they are printed
* Fix: Social Share buttons in Site Builder templates open the share window and count shares again

= 5.1.2 – 27 October 2026 =
* Fix: Saved Templates actions check the permission for each template; changing the template wishlist, dark logo and global settings requires an administrator
* Fix: Escaping in every block's output, the template shortcode and the page-builder modules
* Fix: Sanitizing and security checks for request data across the plugin
* Update: Plugin-prefixed names for two internal actions and for some stored settings; existing data is moved automatically
* Fix: The builder template's widget area list shows only sidebars the theme provides
* Fix: Starter site import skipped every page when a builder template was published
* Fix: Starter site import sets the dark logo when none is saved, and replacing a starter site no longer leaves a broken dark logo
* Fix: AJAX pagination after a category filter click now stays filtered
* Fix: Breadcrumb on child pages shows Home and every parent page
* Fix: Advance Post Meta tag links point to the right archive
* Fix: Featured video caption is kept when the post is saved without it
* Fix: Template favourites show in the editor's design library
* Fix: Regenerate CSS keeps custom fonts when Google Fonts are disabled
* Fix: Bricks builder shows the template placeholder for an empty PostX element

= 5.1.1 – 22 October 2026 =
* Update: Shorter, clearer External services section in the readme
* Update: Readme lists the blocks and features included in the free plugin, and describes PostX Pro only as additions

= 5.1.0 – 04 October 2026 =
* Update: Now requires WordPress 6.0 and PHP 7.4
* Update: Readme now lists every external service PostX connects to, and Pro features are labelled
* Update: Third-party licence notices now ship with the plugin
* Fix: ChatGPT requests are sent from your server, so the OpenAI key is no longer exposed in the browser
* Fix: SVG font uploads are sanitized and allowed only for custom fonts
* Fix: Builder premade import accepts only the PostX template service
* Fix: Escaping in the post filter, Archive Title, Dark/Light and Advanced Filter output
* Fix: Expired security tokens now recover instead of failing requests
* Fix: Accessible names for icon-only social links

= 5.0.41 – 16 September 2026 =
* Fix: Pattern library filter navigation showing incorrectly on homepage

= 5.0.40 – 13 September 2026 =
* Fix: Unauthenticated custom fields disclosure issue in Dynamic Content addon (reported by Pedro Pinho via WPScan)

= 5.0.39 – 09 September 2026 =
* Fix: Minor bug fixes and performance improved.

= 5.0.38 – 30 August 2026 =
* Fix: Advanced Filter block current post ID detection issue causing incorrect filtering inside Query Loop and Builder templates

= 5.0.37 – 27 August 2026 =
* Fix: Undefined data type error in block editor when saving widget blocks

= 5.0.36 – 25 August 2026 =
* Update: WordPress 7.0 compatibility updated.

= 5.0.35 – 12 August 2026 =
* Fix: Search block optimized with debounced input, cancelled stale requests, output escaping, and input validation
* Fix: Search popup now opens on the first search and resets pagination when the search term changes
* Fix: Builder panel now scrolls to top on navigation
* Fix: Range field issue in the dashboard settings
* Fix: Add-ons toggle menu visibility
* Fix: Plugin page broken design fix

= 5.0.34 – 22 July 2026 =
* Fix: Infinite loop issue fixed for Post List 2 block
* Fix: Infinite loop issue fixed for Post List 3 block
* Fix: Infinite loop issue fixed for Post List 4 block

= 5.0.33 – 19 July 2026 =
* Fix: Improved HTML attribute escaping in the PostX Search block for enhanced security and WordPress coding standards compliance.

= 5.0.32 – 07 July 2026 =
* Fix: Post grid 7 Css issue 

= 5.0.31 – 01 July 2026 =
* Fix: Dashboard responsive issue
* Fix: WordPress submenu license routing issue

= 5.0.30 – 01 July 2026 =
* Fix: Block validation error issue

= 5.0.29 – 30 June 2026 =
* Fix: Infinite scroll support added to Post Grid 1, 2, 3 and Post List 1, 2, 3, 4 (this feature is now provided by PostX Pro)

= 5.0.28 – 22 June 2026 =
* Fix: Dashboard user experience updated

= 5.0.27 – 18 June 2026 =
* Fix: Dashboard banner updated

= 5.0.26 – 11 June 2026 =
* Fix: Dashboard Notice issue

= 5.0.25 – 10 June 2026 =
* Fix: Setup wizard improved
* Fix: Advanced list padding issue 

= 5.0.24 – 04 June 2026 =
* Fix: WordPress 7.0 compatibility updated

= 5.0.23 – 04 June 2026 =
* Fix: Tab block caret issue
* Fix: Row block sticky issue
* Fix: Post block title EM unit issue
* Fix: WordPress 7 compatibility issue
* Fix: Advanced Filter translation issue
* Fix: Button block layout 4 gradient issue
* Fix: Post Slider title link issue (Layouts 1 & 2)
* Fix: Taxonomy block layout 3 background color issue

= 5.0.22 – 18 May 2026 =
* Fix: Advanced filter & Saved template compatibility issue

= 5.0.21 – 12 May 2026 =
* New: Added tutorials section to the dashboard
* New: Added tutorials for block settings

= 5.0.20 – 11 May 2026 =
* Fix: Undefined attribute issue in Advanced Filter block

= 5.0.19 – 10 May 2026 =
* Fix: Tab Block pattern support issue
* Fix: Tab Block content mismatch issue
* Fix: Enhanced CSS compatibility for block themes
* Fix: Advanced Filter Search block icon issue

= 5.0.18 – 06 May 2026 =
* Fix: List block spacing issue
* Fix: Dark light block logo color issue
* Fix: Query builder unwanted query removed  
* Fix: Block Theme Editor width conflict issue

= 5.0.17 – 26 April 2026 =
* Fix: Advanced filter dynamic label issue 
* Fix: Advanced filter tag inline view issue 
* Fix: Advanced filter reset button nameing issue
* Fix: Advanced filter postid removed from backend

= 5.0.16 – 16 April 2026 =
* Fix: Starter pack Dark/Light mode css optimized

= 5.0.15 – 15 April 2026 =
* Fix: Optimized ajax request handling using apiFetch
* Fix: Synchronized dark/light mode in the starter pack

= 5.0.14 – 08 April 2026 =
* Fix: Advanced Filter issue

= 5.0.13 – 07 April 2026 =
* Fix: Post Grid 2 Video popup issue
* Fix: Post Comment Block Vulnerability Patched
* Fix: Advanced Filter ASC/DESC translation issue
* Fix: Advanced Filter Custom taxonomy block issue

= 5.0.12 – 01 April 2026 =
* Fix: Image Block Cover issue
* Fix: Starter pack typography issue
* Fix: Block theme css conflict issue
* Fix: Advanced Filter inline categories not visible

= 5.0.11 – 12 March 2026 =
* Fix: Tab Block deprecated issue

= 5.0.10 – 8 March 2026 =
* Fix: News ticker block query field issue
* Fix: Duplicate wp_head issue on Builder template
* Fix: Typography settings Font family searching issue
* Fix: Starter Pack preview mobile break point updated
* Fix: Advanced filter and Archive builder conflict issue

= 5.0.9 – 25 February 2026 =
* New: Post Block inline video optimized
* Fix: SSRF vulnerability in Starter pack importer
* Fix: Pagination nonce conflict with cache plugins
* Fix: Advanced Filter orderby conflict with pagination

= 5.0.8 – 23 February 2026 =
* Fix: Menu Item icon broken issue
* Fix: Compatibility issue with older PHP versions

= 5.0.7 – 22 February 2026 =
* Fix: PostX button block attribute issue

= 5.0.6 – 2 February 2026 =
* Fix: Post Grid 5 layout broken
* Fix: License page Upgrade to pro issue
* Fix: Advanced Filter block default order
* Fix: Post Share Count vulnerability patch
* Fix: Author filter block author value issue
* Fix: Gallery and Taxonomy block responsive issue
* Fix: Server requests secured against vulnerabilities
* Fix: Advanced Filter block inline settings enhancements
* Fix: Single select for Category, Tags, and Custom Taxonomy filter block

= 5.0.5 – 22 December 2025 =
* Fix: Menu icon issue

= 5.0.4 – 17 December 2025 = 
* Fix: Svg icon color issue
* Fix: Wordpress 6.9 compatibility
* Fix: Toolbar deprecation issue 
* Fix: Starter site font family issue
* Fix: Dynamic Content patchstack issue
* Fix: Post grid block font size unit issue
* Fix: Scroll to top after click block Navigation
* Fix: Post Block pagination patchstack issue

= 5.0.3 – 25 November 2025 =
* New: YouTube Gallery block

= 5.0.1 – 05 November 2025 =
* Fix: Dashboard menu broken issue 
* Fix: Image block caption setting issue
* Fix: Accordion block rendering issue on frontend

= 5.0.0 – 04 November 2025 =
* New: Tab block
* New: Gallery Block
* New: Replace All Svg Icon with new Icon Pack
* New: Post List, Grid Block transferable option added
* New: Block Settings Panel with new updated Field
* Update: Dashboard UI and Setup wizard
* Fix: Deprecated warning issue

= 4.1.40 – 29 October 2025 =
* Fix: WowOptin template compatibility improved with PostX Starter Pack

= 4.1.37 – 6 August 2025 =
* Fix: Plugin installation access control issue
* Fix: Video autoplay issue in post blocks

= 4.1.36 – 5 August 2025 =
* Fix: Post Comment Blocks Placeholder updated
* Fix: Preset accessibility issue

= 4.1.35 – 22 July 2025 =
* Fix: Builder post comment block only manually approved comment showing issue

= 4.1.34 – 21 July 2025 =
* Fix: Builder template import issue 
* Fix: PostX Block video inline playing issue

= 4.1.33 – 16 July 2025 =
* Fix: Archive builder specific condition removing issue

= 4.1.32 – 15 July 2025 =
* Fix: License page user experience improved

= 4.1.31 – 18 June 2025 =
* Fix: Notice updated

= 4.1.30 – 28 May 2025 =
* New: Star Ratings block

= 4.1.29 – 26 May 2025 =
* New: Accordion Block
* Fix: Php Namespace declaration issue
* Fix: Menu block active link issue

= 4.1.28 – 20 May 2025 =
* Fix: Header block highlight color issue in frontend
* Fix: Header Footer Builder condition issue
* Fix: Post Slider 2 image attribute issue
* Fix: Post Grid 1 Separator gap and style issue

= 4.1.27 – 8 April 2025 =
* Fix: Dynamic Content attribute issue
* Fix: Dynamic Content Toolbar dropdown icon broken issue

= 4.1.26 – 25 March 2025 =
* Fix: Advanced Search Block Security issue 

= 4.1.25 – 9 March 2025 =
* Fix: php 7 compatibility issue
* Fix: Wordpress Deprecated function removed
* Fix: All Pro block can be visible after expired licenses
* Fix: Frontend Post Submission Guest Post shortcode issue
* Fix: Most visible post query content updated

= 4.1.24 – 17 February 2025 =
* Fix: Advanced Filter translation issue
* Fix: Advanced Filter issue with FSE Theme
* Fix: Author Filter valid author data issue
* Fix: PostX Block Toolbar layout popup issue
* Fix: Initial setup broken issue in Mozila Firefox
* Update: Improved arrow position settings for Post Slider 2
* Update: Table of Contents Block performance improvement
* Update: Added Web URL disable setting for Post Comment Block
* Update: Introduced active navigation style settings for Mega Menu Block


= 4.1.23 – 21 January 2025 =
* Fix: Non-Ajax pagination issue
* Fix: Progress bar color value accuracy issue
* Fix: Heading block View More button URL issue
* Fix: Taxonomy block background hover color issue
* Fix: Advanced meta block category, tag content width overlay issue

= 4.1.22 – 9 January 2025 =
* Fix: Dynamic Content setting issue
* Fix: YouTube Embed is not working inside Saved Template and Builder Pages
* Fix: Posts not found message added in advanced filter
* Fix: Blocks in search page excludes post types given in Search Block


= 4.1.21 – 24 December 2024 =
* Fix: Mega Menu Block style issue

= 4.1.20 – 3 December 2024 =
* Fix: Sticky Row settings improve usability

= 4.1.19 – 3 December 2024 =
* New: Sticky Row
* Fix: Default value in Advance filter dropdown was not correctly set in some instances.

[See changelog for all versions](https://bitbucket.org/wpstabon/ultimate-post/raw/release/changelog.txt).
