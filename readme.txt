=== Eteon: Free AI Chatbot for WooCommerce ===
Contributors: eteon
Tags: ai chatbot, free chatbot, woocommerce, live chat, chatbot
Requires at least: 5.7
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Free AI chatbot for your store. Answers shoppers from your own pages and suggests the right product. 500 messages a month free, no card.

== Description ==

Eteon is a sales assistant that sits in the corner of your store. It answers shoppers' questions about your products, shipping, returns and policies, using what your own store pages say, and points them to the product that fits.

This plugin puts your assistant on your WordPress or WooCommerce site. You connect it with one click, and you don't need to edit any code.

* One-click Connect: sign in to Eteon and pick your assistant. The plugin does the rest.
* Shows on every page except checkout, so it never gets in the way of a sale.
* Loads after your page, so your store stays fast.
* Disconnect any time from Settings → Eteon.

You need an Eteon account. You build and train your assistant at eteon.net, and you see plans at https://eteon.net/pricing.

== What the plugin can access ==

Very little. It does not touch your products, orders, customers or WordPress users.

* It saves one setting: your assistant's ID. It also saves one note that the plugin was set up for your site.
* Only an administrator can connect, disconnect or change it.
* It adds the assistant script to your public pages, but not to checkout.
* Your site never sends data to Eteon by itself. Only your visitors' browsers talk to Eteon, as described under External services.
* It doesn't ask for your WordPress password, create accounts or change other plugins.
* When you delete the plugin, it removes both settings and leaves nothing behind.

== Installation ==

1. Download the Eteon plugin.
2. In WordPress, go to Plugins → Add New Plugin → Upload Plugin, choose the file and press Install Now.
3. Press Activate, then Connect to Eteon.

== Frequently Asked Questions ==

= Do I need WooCommerce? =

No. The assistant works on any WordPress site. With WooCommerce, it stays off the checkout page.

= Where do I change what the assistant says? =

In your Eteon dashboard at eteon.net. The plugin only puts the assistant on your site.

= How do I remove it? =

Go to Settings → Eteon and press Disconnect, or deactivate the plugin. Deleting the plugin removes its settings.

== External services ==

This plugin connects your site to Eteon (https://eteon.net), the service that runs your sales assistant. It can't work without it.

* When you press Connect to Eteon, your browser goes to eteon.net with your site's address, the address to come back to, and a one-time code. Eteon sends back your assistant's ID.
* On every public page except checkout, visitors' browsers load the assistant script and its settings from eteon.net. That request also tells Eteon which site the assistant is on.
* When a visitor chats, Eteon receives what they type, the page they're on, and an anonymous session ID. Eteon also receives contact details if the visitor chooses to share them.

Eteon terms of service: https://eteon.net/terms
Eteon privacy policy: https://eteon.net/privacy

== Changelog ==

= 1.0.0 =
* First release.
