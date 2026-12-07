=== Academica Companion ===
Contributors: wpzoom
Tags: events, people directory, school, university, alerts
Requires at least: 6.3
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Events, people directory, alert banner and one-click demo content for universities, colleges, schools, town halls and organisations.

== Description ==

Academica Companion adds the parts an institution's website needs: events, a people directory and a site-wide alert banner. It is the companion plugin for the free [Academica theme](https://wordpress.org/themes/academica/), an accessible theme for universities, colleges, schools, town halls and organisations, and it follows the same plain, readable style.

It works with other themes too.

**Links:** [Academica theme](https://wordpress.org/themes/academica/) · [Live demo](https://demo.wpzoom.com/academica/) · [Documentation](https://www.wpzoom.com/documentation/academica/) · [Support forum](https://wordpress.org/support/plugin/academica-companion/) · [About Academica](https://www.wpzoom.com/themes/academica/)

= Events =

* Upcoming and past events at /events/, with categories.
* Each event has a date and time (or all day), a place and an optional link, for example to book tickets.
* An "Add to calendar" link that downloads the event as an .ics file.
* Event details for search engines (schema.org structured data).
* The Upcoming Events block, to show the next events on any page, as a list or a grid.

= People directory =

* Staff and other people, grouped by department, at /people/.
* A profile page for each person, with role, email, phone and office hours.
* The People Directory block, with a search box and a department filter.

= Alert banner =

* A notice at the top of every page, for a closure, bad weather or an emergency.
* It switches off by itself after the expiry date you set.
* Turn it on in Appearance > Customize > Alert Banner.

= Block patterns =

Ready-made sections in the Academica pattern category: latest news and upcoming events, a people directory section and a complete homepage. With other themes you also get a hero with photo, quick links, key figures and a call to action panel. The Academica theme has its own versions of these.

= Demo content in one click =

Setup builds a site you can edit straight away: Home, About, Admissions, Academics, People, News and Contact pages, sample events, people and news, a menu and a footer.

* Running Setup again never makes duplicates.
* "Remove demo content" deletes everything Setup made, and nothing else.
* With the Academica theme, Setup is in the Academica dashboard. With other themes, go to Appearance > Academica Setup.

== Installation ==

1. In your dashboard, go to Plugins > Add New Plugin and search for "Academica Companion".
2. Click Install Now, then Activate.
3. Run Setup to add demo content: in the Academica dashboard with the Academica theme, or Appearance > Academica Setup with other themes.

To start from scratch instead, add events under Events and people under People.

Using the Academica theme? It offers to install this plugin for you.

== Frequently Asked Questions ==

= Do I need the Academica theme? =

No. Events, people, the alert banner and the blocks work with any theme. The plugin is designed for [Academica](https://wordpress.org/themes/academica/), so it looks its best there.

= Is it free? =

Yes. The plugin and the Academica theme are both free and licensed under the GPL.

= Can I remove the demo content? =

Yes. Open Setup and click "Remove demo content". It deletes only the pages, posts, events, people, images and menu that Setup created. Anything you added yourself stays.

= What happens to my content if I deactivate the plugin? =

Your events and people stay in the database and come back when you activate the plugin again.

= Where do I turn on the alert banner? =

In Appearance > Customize > Alert Banner. Write the message, add a link if you need one, and set an expiry date.

= Where can I get help? =

Read the [Academica documentation](https://www.wpzoom.com/documentation/academica/) or ask in the [support forum](https://wordpress.org/support/plugin/academica-companion/).

= Can I translate it? =

Yes. Everything in the plugin can be translated, and you can help on [translate.wordpress.org](https://translate.wordpress.org/projects/wp-plugins/academica-companion/).

== Copyright ==

Academica Companion, Copyright 2026 WPZOOM BV.
Distributed under the terms of the GNU GPL v2 or later.

== Resources ==

Hero image (assets/images/hero-campus.jpg)
License: CC0 1.0 Universal, https://creativecommons.org/publicdomain/zero/1.0/
Source: https://stocksnap.io/photo/harbad-university-1D180509DF

Demo news images (assets/images/news-*.jpg)
License: CC0 1.0 Universal, https://creativecommons.org/publicdomain/zero/1.0/
Sources:
https://stocksnap.io/photo/people-girls-Y2AHVPYB51
https://stocksnap.io/photo/architecture-building-4B1IQUY1C3
https://pxhere.com/en/photo/546682

== Changelog ==

= 1.0.2 =
* Activating the plugin no longer changes any existing terms. It only refreshes the permalink rules.

= 1.0.1 =
* Scripts and styles are now loaded with wp_enqueue_script() and wp_enqueue_style() (admin screens, announcement banner, event structured data).
* Taxonomies renamed to academica_department and academica_event_category. URLs stay the same.
* Fixed: the People edit screen did not show or save the contact details, and the People list had no photo column.
* Setup no longer includes core admin files directly.

= 1.0.0 =
* Initial release: events, people directory, alert banner, block patterns and site setup (moved out of the Academica theme).
