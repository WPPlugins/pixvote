=== Pixvote – Image Polls & Visual Voting ===
Contributors: engindemir
Tags: poll, image poll, voting, contest, survey
Requires at least: 6.2
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Beautiful image polls. Let visitors vote by picking a picture: logo contests, photo contests, design choices and more.

== Description ==

Pixvote does one thing and tries to do it well: it lets your visitors choose between **images**, on a page that looks good without any design work.

Typical uses:

* Let your community choose a new logo
* Run a photo or artwork contest
* Ask customers which product design, cover or packaging they prefer
* Pick a mascot, a poster, a T-shirt print...

= What visitors see =

* Large, clean image cards that work on phones, tablets and desktops
* A zoom view to compare the images up close, with swipe and keyboard support
* Polls without images too: leave the images out and the poll becomes a clean written list; mix both and image-less options get a coloured tile with their name
* A sticky "Submit my vote" bar that is always within reach
* A thank-you message and, if you want, an animated results scoreboard right after voting: places, medals for the top three, percentages and a "Your vote" mark

= What you get =

* **Unlimited polls**, each with its own options, texts and settings
* **Block and shortcode**: add a poll with the Pixvote block or `[pixvote id="123"]`. Both can also show only the voting part, without the title and introduction
* **One vote per browser**, with an optional limit per network connection
* **Results your way**: show them to voters right after they vote, or keep them private
* **End date**: voting can close automatically
* **Multiple choice**: let visitors pick several options, for example their top 3
* **Ranking view**: show results ordered by votes, with place numbers
* **Share buttons**: after voting, visitors can invite others through WhatsApp, X, Facebook, Instagram or a copied link
* **Overview page**: key numbers, your polls ranked by voters and cards for your latest polls
* **Results page** for each poll: the leader, a podium for the top three, every option with its votes and share
* **Poll list as cards or as a table**: see each poll's pictures, status, number of voters and leading option at a glance, and copy its shortcode with one click
* **Guided start**: a new poll shows three steps (title, options, publish) and how far along you are
* **Live preview**: see the poll as visitors will, on desktop or phone size, while you edit it
* **Settings page**: choose the look and behaviour every new poll starts with. Existing polls are not changed. Its tabs keep the choices, the language information and the explanations apart
* **Two styles**: classic and dark, each following your accent color
* **Countdown** to the end date, **confetti** after voting and a crown on the leading option
* **Thank-you box in two looks**: a bold, colourful one or a soft, quiet one, chosen per poll
* **Design options**: accent color, number of columns, photo or logo image fit
* **Optional intro**: a small label, an introduction text and a YouTube video above the poll
* **CSV export** of all votes, with a plain voter number and connection number on every row instead of unreadable codes, and an explanation of each column on the settings page
* **Reset votes**: starts a new round without deleting history
* **Works with page caching**: the voting state is loaded separately, so cached pages keep working
* **Privacy friendly**: IP addresses are never stored, only a one-way hash
* **Ready-made privacy text**: the settings page writes the paragraph for your privacy policy, saying exactly what is stored about a voter. Copy it with one click; it is also offered in the privacy policy guide of WordPress
* **Accessible**: real radio buttons, keyboard navigation, visible focus, reduced-motion support
* **Translation ready**: translations are delivered through translate.wordpress.org, and right-to-left languages are fully supported. The plugin follows the language of WordPress, and the settings page shows which languages it speaks
* **Made to be extended**: actions and filters let add-ons add styles, voting rules, settings and columns of the CSV file

No account and no tracking are required. The only external service is YouTube, and only for polls where you add a video (see "External services").

= Pixvote Pro =

Everything described above is free and stays free. [Pixvote Pro](https://checkout.freemius.com/plugin/50844/plan/90181/) is a separate paid plugin for bigger polls: four more designs, votes confirmed by e-mail or open to members only, a bot check, ranked voting, polls in several languages and warnings about suspicious voting. The plugin links to it from its menu, from its row on the Plugins screen and from a box on the overview page that you can switch off for good.

== Installation ==

1. Upload the plugin through **Plugins → Add New → Upload Plugin**, or install it from the plugin directory, and activate it.
2. Go to **Pixvote → Add New**, give your poll a title and add at least two options. Images are optional: options without an image are shown as a written list.
3. Publish the poll.
4. Edit the page where the poll should appear and add the **Pixvote** block, or paste the shortcode shown on the poll screen, for example `[pixvote id="123"]`.
5. Optional: under **Pixvote → Settings**, choose the style, colour and options that every new poll should start with.
6. Optional: on the "Good to know" tab of the settings page, copy the privacy text into the privacy policy of your site.

== Frequently Asked Questions ==

= How does "one vote per person" work? =

After voting, the browser receives a cookie and the vote is locked for that browser. Without requiring visitors to log in, no poll can fully guarantee one vote per person: someone who clears their browser data or uses another device can vote again. If you notice abuse, you can additionally limit the number of votes per network connection in the poll settings. Keep in mind that this also limits people who legitimately share a connection, such as an office or a school.

= My site is behind Cloudflare or another proxy. Does the limit per network connection work? =

Yes. Cloudflare is recognised by itself. For another proxy or load balancer, name its addresses in wp-config.php, for example `define( 'PICKPOLL_TRUSTED_PROXIES', '10.0.0.0/8' );`. Without this, all visitors would seem to share the proxy's connection.

= Can I hide the results from visitors? =

Yes. In the poll's "Voting settings", choose "Keep hidden (admin only)". Results are then visible only to people who can edit the poll: on its results page, on its edit screen and in the poll list.

= The page already has its own title and text. Can I show only the voting part? =

Yes. In the block settings, turn off "Show title, introduction and video". With the shortcode, use `[pixvote id="123" text="no"]`; the "Copy shortcode without the title" button on the poll's edit screen copies exactly that.

= Can I make a poll without images? =

Yes. Images are optional. If no option has an image, the poll is shown as a written list with one option per row, and the results appear as bars. If only some options have an image, the others get a coloured tile with their name on it. To take an image off an option, click "No image" on its row.

= Where do I see the results? =

Open **Pixvote → All Polls** and choose "Results" on a poll. The results page shows the leader, the top three, and every option with its votes and share. From there you can also download the votes as a CSV file or reset them.

= Can I set defaults for new polls? =

Yes. **Pixvote → Settings** lets you choose the style, accent colour, columns, image shape and the other options a new poll starts with. You can still change them for each poll, and polls you already created keep their own settings. "Restore the original settings" brings back the plugin's defaults.

= Does it work with caching plugins? =

Yes. The page itself can be cached. Whether voting is open, whether the visitor has already voted and the results are loaded in a separate request that is never cached.

= What is in the CSV file? =

One row for every picked option: the round, the date, the option and its ID, a voter number, a connection number and the browser. Rows with the same voter number are one person who picked several options. The same connection number on many voters means they voted from the same network, for example a home, an office or a school. The numbers are simple counters; they say nothing about who the voter is. The "Good to know" tab of the settings page explains every column.

= In which language does the poll appear? =

Pixvote has no language setting of its own. Visitors see its texts (messages, the default button and headings) in the language of your site, and you see the admin screens in the language of your WordPress profile. The texts you write yourself (title, options, button, thank-you message) are shown as you wrote them.

= What happens when I reset the votes? =

A new round starts: counters go back to zero and everyone can vote again. Votes from earlier rounds are not deleted; they remain in the CSV export, marked with their round number.

= What data is stored about voters? =

For each vote: the chosen option, the time, the browser's user agent, a random token (hashed) that links the vote to the voter's cookie, and a one-way hash of the IP address. The IP address itself is not stored. Pixvote sends none of this data anywhere. The only exception to contact with a third party is an optional YouTube video: if you add one to a poll, the visitor's browser connects to YouTube, as explained under "External services". The cookie that marks a browser as having voted stays for up to two years.

= Is there a text for my privacy policy? =

Yes. **Pixvote → Settings → Good to know** shows a ready-made text that says what is stored about a voter, in the language of your admin screens. Copy it into your privacy policy page. The same text appears in the privacy policy guide of WordPress (Settings → Privacy). It is a suggestion, not legal advice.

= Does the plugin contact external services? =

Only if you add a YouTube video to a poll. In that case the video's preview image is loaded from YouTube (i.ytimg.com) when the page is shown, and the video player is loaded from youtube-nocookie.com only after the visitor presses play. See "External services" below.

= What happens to my data if I delete the plugin? =

Deactivating the plugin keeps everything. Deleting it from the Plugins screen removes all polls, votes and the plugin's settings.

== External services ==

This plugin can embed a YouTube video above a poll. This is optional and only happens for polls where a site administrator has entered a YouTube URL.

* When a page with such a poll is displayed, the visitor's browser loads the video's preview image from `i.ytimg.com`. As with any image request, YouTube receives the visitor's IP address and browser details.
* When the visitor presses play, the video player is loaded from `www.youtube-nocookie.com`.

The optional share buttons are plain links. Nothing is loaded from or sent to WhatsApp, X, Facebook or Instagram unless a visitor clicks one of them; the link then opens that service with the address and title of the page. Instagram offers no share link, so that button copies the page address and opens instagram.com for the visitor to paste it; on phones it opens the device's own share menu instead.

The service is provided by Google: [Terms of Service](https://www.youtube.com/t/terms), [Privacy Policy](https://policies.google.com/privacy).

== Screenshots ==

1. A poll as visitors see it: image cards and the sticky submit bar.
2. The results scoreboard visitors see right after voting.
3. The zoom view for comparing images.
4. The overview page: key numbers, your polls ranked by voters and your latest polls.
5. The poll list in card view.
6. The poll list in list view.
7. The results page of a poll.
8. The poll editor: options, texts, settings and live preview.
9. The settings page: the look every new poll starts with, with a live preview.
10. The Pixvote block in the editor.
11. The "Good to know" tab: the ready-made privacy text, the languages and the columns of the CSV file.

== Changelog ==

= 1.0.1 =
* New: a page that shows what the separate Pixvote Pro plugin adds, with a link in the menu and on the Plugins screen, and a box on the overview page that you can dismiss for good. All free features stay as they are.

= 1.0.0 =
* First release.

== Upgrade Notice ==

= 1.0.1 =
Adds information about the optional Pixvote Pro plugin. All free features stay as they are.
