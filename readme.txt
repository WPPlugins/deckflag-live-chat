=== Deckflag – Live Chat ===
Contributors: deckflag
Tags: live chat, chat, customer support, chat widget, customer service
Requires at least: 6.4
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Live chat answered by people: visitors write on your website, your team replies from their phones.

== Description ==

Deckflag puts a chat in the corner of your site. What a visitor writes arrives in your team's own group in Telegram, and whoever replies there replies on the site. Every answer is written by a person: there is no AI in the conversation, and nothing new to install if your team already uses Telegram.

**What a visitor sees**

* A button in the corner. The chat opens only when the visitor presses it, and on a phone it takes the whole screen.
* What has happened to each message: sent, delivered, or seen and by whom.
* "We're here", but only while somebody is. If nobody can answer, the chat offers to send the reply by email or to a messaging app. After hours it also says when you are back.
* Photos, videos and files up to 20 MB, in both directions.
* Their own language: English, Spanish, Portuguese (Brazil or Portugal), French, German, Italian, Dutch, Polish, Ukrainian, Russian or Arabic.

**What your team gets**

* A topic of its own for every conversation. At the top are the page, the first message, the source and how many times the visitor has been in the chat.
* **Take it**: one press, and everybody knows who is talking to this visitor.
* **Who's here**: a list of people ready to answer. Two buttons change it, I'm here and I'm away. You can set working hours as well.
* One reminder if a visitor has waited for a minute.

**What the plugin does in WordPress**

* Connects the site. You press a button, go through a short setup and come back with the chat on.
* Shows the chat everywhere, or everywhere but the pages you name.
* Gets along with speed plugins. WP Rocket, LiteSpeed Cache, W3 Total Cache, WP Super Cache, Speed Optimizer by SiteGround and Autoptimize leave the chat script alone, and saved pages are renewed when you turn the chat on or off.
* Keeps quiet on a test copy at another address, such as staging.example.com, and says why. On your own computer the chat works, and what you write there comes to your team as a test.
* Works in a multisite network: each site is connected on its own.
* Cleans up. Delete the plugin, and everything it saved is gone.

Deckflag is not affiliated with Telegram.

== External services ==

This plugin connects your site to [Deckflag](https://deckflag.com), an external service. The chat runs there, so the plugin does nothing without it. You need an account, which is created during the setup.

What is sent, and when:

* **You press Connect.** Your browser opens deckflag.com and passes the address of your site, the address of the settings page to come back to and a mark that you came from this plugin. The second address carries a one-time code, so that nobody but you can finish the connection. Nothing is sent before that.
* **The chat is on.** The browser of every visitor loads the script `https://deckflag.com/embed.js` and the settings of your chat. As with any request, the service receives the IP address, the type of the browser and the address of your site. The browser also names the languages of the page and of the visitor, so that the chat speaks one of them.
* **A visitor opens the chat or comes back to an unfinished conversation.** The service gives the browser a random identifier and counts how many times the visitor has been in the chat.
* **A visitor writes.** The service receives and stores the messages and files, the title and the address of the page, the website the visitor came from, the language, the type of device, and the name, contact and rating if the visitor leaves them. Of what follows `?` in the address, only what names the page or a product is sent. The service passes the conversation to your team's group through a bot that belongs to you, so Telegram processes it as well.

The chat does not use cookies and stores nothing in the visitor's browser until they open it. Then it keeps a small record there: the identifier, when the chat was last opened, the last answer read, the number of unread ones, until when to look for a late answer, whether the sound is off, whether the name was asked or the visitor chose to wait for the answer in the chat, and a copy of the settings of the chat. If the chat is not opened for six months, it deletes the record the next time the visitor comes to the site. The website the visitor came from, whether the chat is open and messages not sent yet stay there only until the tab is closed. A file not sent yet waits there for up to a day.

Your server sends nothing: neither users, nor posts, nor orders, nor the list of plugins.

The plugin is free, the service is paid. The first month is free: you add a card at the end of the setup, and the first payment is taken when the month ends, unless you cancel before it. After that it costs $12 monthly, or $120 if you pay for a year. One subscription covers up to 10 sites and any number of people. Without a subscription the service does not show the chat. The plugin itself has no locked features.

The service is not sold in the United States and its territories yet, and the setup cannot be started from there. Your visitors can be in any country.

* Deckflag: [terms](https://deckflag.com/terms), [privacy policy](https://deckflag.com/privacy), [companies that handle the data](https://deckflag.com/subprocessors)
* Telegram: [terms](https://telegram.org/tos), [privacy policy](https://telegram.org/privacy)

The plugin offers a text for the privacy policy of your site: see Settings > Privacy > Policy Guide.

== Installation ==

1. Install the plugin and activate it.
2. Open Settings > Deckflag and press Connect.
3. Go through the setup on deckflag.com. The last button brings you back, and the chat turns on.

If the site has had the chat before, press Connect and sign in to your Deckflag account before you start the setup. The service recognizes the site and keeps the same chat, with its conversations and settings. You can also paste the site key from the account on the same page.

== Frequently Asked Questions ==

= Do I need Telegram? =

Your team does: conversations arrive in its group there. Visitors need nothing except your site.

= Does the chat slow the site down? =

The plugin adds one script to a page. The browser loads it in the background and runs it after the page has been read. Until somebody opens the chat, it takes about 33 KB. In December 2026 we measured 19 live chats, ours among them: [what each one loads](https://deckflag.com/articles/live-chat-page-speed).

= Can I hide the chat on some pages? =

Yes. List their addresses in Settings > Deckflag, for example `/checkout/`. A star covers a page and everything below it: `/docs/*`.

= Why is there no chat on a test copy of my site? =

So that test messages do not reach your team. The plugin remembers the address you connected and stays silent on any other. If the site has moved for good, change its address in your Deckflag account, then turn the chat on in Settings > Deckflag.

On your own computer it is different. At an address like `localhost`, `mysite.local` or `mysite.test` the chat works, and what you write there comes to your team as a test, without a sound.

= My cache plugin is not on the list =

Exclude `deckflag.com/embed.js` from delaying, merging and minifying, and clear the cache after you turn the chat on or off.

= What happens when I turn the plugin off or delete it? =

The chat disappears from the site at once. When you delete the plugin, it removes everything it has saved. Your Deckflag account, conversations and subscription stay: you manage them on deckflag.com.

== Screenshots ==

1. The chat on a page of a site.
2. Before connecting: one button and what happens next.
3. The chat code is on the site. Below is the list of pages without it.
4. A test copy of the site: the chat is hidden, and the page explains why.

== Changelog ==

= 1.0.0 =
* First version.
