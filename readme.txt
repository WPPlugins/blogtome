=== Blogtome ===
Contributors: uwegrunewaldwporg
Donate link: https://buymeacoffee.com/uwegrunewald
Tags: pdf, print, book, ebook, gutenberg
Requires at least: 6.0
Tested up to: 7.2
Stable tag: 2.1.1
Requires PHP: 8.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Turns the posts of a WordPress category into a print-ready book PDF – with support for TablePress and Spectra.

== Description ==

Blogtome automatically turns the published posts of a WordPress category into a print-ready PDF book – sorted chronologically, chapter by chapter. Ideal for travel blogs, journals, or project documentation you want to turn into a printed book or ebook.

= Good to know =

Because blog content can be built very differently depending on the blocks and plugins used, a perfect print result can't be guaranteed 100% for every possible combination – for unusual or highly individual content, it's worth checking the generated PDF before sending it to print.

= Chapters & layout =

* Uses all published posts of a category as individual chapters, sorted chronologically – individual posts can be excluded, e.g. to leave out posts already included in a previous volume
* Optional, automatically generated table of contents with clickable links and a freely editable heading
* Books from a parent category can optionally be grouped by subcategory – e.g. one section per trip or per year, each with its own divider page and table-of-contents level
* Two output profiles: Screen/Standard (A4, display-resolution images) or Print/HighRes (A4, full-resolution images) for sharper results when actually printing
* One- or two-column layout, automatically switches to one column for chapters containing tables
* Optional header with book title/subtitle, continuous or per-chapter page numbering
* Freely choosable background and text colors for the title page and content
* Optional cover image with adjustable size, plus a freely editable "About this book" text block

= Supported block editor content =

* **TablePress**: embedded TablePress tables – including those inserted via shortcode – are recognized and automatically formatted for print
* **Spectra** (formerly Ultimate Addons for Gutenberg / UAGB): image galleries, single images with captions, and container blocks are natively supported
* Classic Gutenberg images with captions stay together with their caption across page breaks
* **Modula** image galleries (block or shortcode) are rendered as print-friendly image grids – even if the Modula plugin is no longer active, e.g. when archiving an old blog
* **Elementor** image galleries are recognized as well
* Embedded videos – including plain video links such as those stored by Elementor's video widget – are automatically replaced in the PDF with a QR code linking to the original video

= Management =

* Generated PDFs are saved and can be downloaded or deleted directly from the admin area
* The most recently used settings are remembered automatically

= Why this plugin? =

Blogtome started out of simple curiosity: how do you turn the posts of a travel blog into an actual, printed book without a huge amount of effort? That question gradually turned into a plugin that now reliably produces print-ready PDFs – even from categories with lots of images, tables, and galleries.

If Blogtome is useful to you and has saved you time, I'd appreciate a coffee: [Buy Me a Coffee](https://buymeacoffee.com/uwegrunewald).

== Installation ==

1. In the WordPress admin area, go to "Plugins > Add New", search for "Blogtome" and install it
2. Activate the plugin
3. Go to "Tools > Blogtome", select a category and configure the book

= Requirements =

* PHP 8.0 or higher
* For TablePress support: the TablePress plugin must be installed and active
* For Spectra block support: the Spectra plugin (formerly Ultimate Addons for Gutenberg) must be installed and active

== Frequently Asked Questions ==

= Do I need TablePress or Spectra for Blogtome to work? =

No. Blogtome works with regular Gutenberg posts without any additional plugins. TablePress and Spectra are supported in addition, if you use them – their content is then automatically formatted correctly for print.

= Can I order the PDF directly from a print service? =

The "Print / HighRes" profile embeds full-resolution images instead of the smaller versions used for on-screen viewing, and produces a regular A4 PDF that most print-on-demand services accept directly, with no special bleed or trim format required. Please still check the exact requirements of your chosen print service before ordering.

= Where do I find the generated PDFs? =

All generated books are listed in the admin area under "Tools > Blogtome", where they can be downloaded or deleted.

== Screenshots ==

1. Settings page with category selection, layout and color options

== Changelog ==

= 2.1.1 =
* Fix: image galleries in the classic WordPress format (WordPress up to 5.8, common in blogs imported from WordPress.com) are now laid out as an image grid like other galleries – previously every image appeared with a bullet point in front of it
* Tested with WordPress 7.2

= 2.1.0 =
* New: option "Group by subcategories" – for a parent category, every subcategory becomes its own section with a divider page (name, date range, category description) that starts on a right-hand page; the table of contents shows the sections with their posts indented and dated, and the running header shows the section name. Without the option, books are created exactly as before
* Fix: the book now always uses the site language (Settings → General), e.g. for dates under post titles – previously the admin user's profile language was used

= 2.0.0 =
* New: support for Modula image galleries (Gutenberg block and [modula] shortcode) – images are taken directly from the gallery data, so this also works when Modula is deactivated
* Fix: plain video links on their own line (as stored by Elementor's video widget, e.g. .mov/.mp4 files, YouTube or Vimeo links) now become a QR code instead of plain text
* Improved: "Donate" link with coffee icon in the plugin row, a short thank-you note after a PDF has been created, and a small support box at the bottom of the Blogtome page
* Tested with WordPress 7.1

= 1.9.6 =
* Maintenance release – no functional changes
* Development moved to GitHub with automated, reproducible releases to WordPress.org
* Packaging cleanup: the plugin ZIP now contains only the current plugin files

= 1.9.5 =
* Added an optional, automatically generated table of contents with clickable links and a freely editable heading (default: "Inhaltsverzeichnis")
* Individual posts within a category can now be excluded from the generated book, e.g. to leave out posts already included in a previous volume
* Line breaks in the "About this book" text field are now correctly carried over into the generated PDF
* Print/HighRes profile now embeds full-resolution images for every image, not just those inside image galleries
* Simplified page format: removed the special 3 mm bleed / mirrored-margin page format previously tailored to one specific print-on-demand provider – Print/HighRes now uses the same A4 format as Screen/Standard, since most current print services accept a regular PDF directly
* Fixed header/footer sometimes missing on individual pages depending on chapter count and page parity
* Fixed video/link QR-code placeholders occasionally being split across a page or column break

= 1.9.4 =
* Fixed excessive PDF size/page count introduced by the 1.9.2/1.9.3 gallery fix: images in detected native galleries now respect the selected profile (Screen/Standard uses the moderate size WordPress already serves, Print/HighRes uses the original resolution) instead of always embedding the largest available image

= 1.9.3 =
* Fixed the 1.9.2 gallery detection: page builders like Elementor don't store an enclosing gallery wrapper in the post content (only in their live front-end rendering), so galleries were still not recognized in some cases. Detection no longer depends on that wrapper.

= 1.9.2 =
* Image galleries built with page builders that reuse WordPress's native gallery markup (e.g. Elementor's Image Gallery widget) are now recognized and rendered with proper spacing in the PDF, instead of images sticking together with no gap

= 1.9.1 =
* Added the German (de_DE) translation, prepared for 1.9.0 but accidentally left out of that build

= 1.9.0 =
* Internationalization: all visible strings in the admin interface (and in the generated PDF, e.g. the imprint line and video placeholders) are now translation-ready, using the `blogtome` text domain
* Translations can now be contributed via the official WordPress.org translation platform (https://translate.wordpress.org/projects/wp-plugins/blogtome/)

= 1.8.8 =
* Bundled third-party libraries (mPDF and its dependencies: psr/log, psr/http-message, myclabs/deep-copy, setasign/fpdi, mpdf/qrcode) are now loaded under a plugin-owned namespace prefix (Blgt\Vendor\...) instead of their original namespaces, to eliminate any possibility of class/namespace collisions with the same libraries bundled by other plugins
* Removed unused bundled font files (Arabic-script XB Riyaz family, ~4.4MB) that were never reachable from this plugin's font configuration
* Removed dev-only files from bundled libraries (composer.json, phpunit.xml, README, CHANGELOG, static-analysis configs) that are not used at runtime
* Removed unused Doctrine-specific code paths from the bundled deep-copy library (not used by mPDF's actual usage of that library)

= 1.8.7 =
* Added a "Donate" action link (Plugins list page) linking to Buy Me a Coffee

= 1.8.6 =
* Added a "Documentation" link to the plugin's meta row (Plugins list page), pointing to a dedicated documentation page

= 1.8.5 =
* Renamed the plugin from "PrintReady Book Builder" to "Blogtome" — WordPress.org flagged the previous name as too generic and confusable with existing print-industry products; "Blogtome" is a distinctive coined term
* Function/option/nonce prefix changed from `prbb_` to `blgt_`
* Added an "Author URI" link and a direct "Blog to me" action link on the Plugins list page for easier access
* Translated the admin interface from German to English

= 1.8.4 =
* Removed special characters (parentheses) from 27 bundled mPDF collation data filenames
* Added direct file access protection (ABSPATH check) to 23 bundled library files that were missing it

= 1.8.3 =
* Renamed the plugin from "Book Builder" to "PrintReady Book Builder" following WordPress.org review feedback (name/slug too generic)
* Function/option/nonce prefix changed from `abb_` to `prbb_`
* Inline `<script>` blocks replaced with a properly enqueued external admin.js file (`wp_enqueue_script`)
* Renamed bundled mPDF font files that contained spaces
* Removed bundled PHPUnit test fixtures from the qrcode library (unused in production)

= 1.8.2 =
* Security and code quality improvements (input validation, escaping, WordPress function wrappers) based on the official Plugin Check tool

= 1.8.1 =
* Cleaned up internal admin page slug
* Added text domain
* Simplified print profile label
* Made admin notices dismissible

= 1.8.0 =
* Raised minimum requirement to PHP 8.0

= 1.7.x =
* Various layout and stability improvements (captions, galleries, tables, page breaks)

== Upgrade Notice ==

= 2.1.1 =
Classic WordPress galleries (e.g. from blogs imported from WordPress.com) are now printed as an image grid instead of a bulleted list. Tested with WordPress 7.2.

= 2.1.0 =
New option to group a book by subcategories (divider pages, two-level table of contents). Existing settings and books are not affected.

= 2.0.0 =
Adds support for Modula image galleries and QR codes for Elementor video links.

= 1.8.0 =
This version requires PHP 8.0 or higher. Please check your hosting's PHP version before updating.
