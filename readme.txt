=== Nextial Order Events – WooCommerce MCP Server for ChatGPT Order Alerts ===
Contributors: nextial
Tags: woocommerce, chatgpt, mcp, order notifications, new order alert
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.14
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

WooCommerce MCP server for ChatGPT: a new order alert the moment an order arrives, and ChatGPT acts on it by itself. Built on MCP Events.

== Description ==

**Before you install, you need:** a ChatGPT account that can add **custom MCP servers**, WooCommerce, and a site on **HTTPS**. Check first: in ChatGPT on the web open **Plugins → Add**; if you see **Add custom MCP server**, you can connect your store. OpenAI's help page currently names Business and Enterprise/Edu for this and does not mention Plus or Pro (see the FAQ).

Nextial Order Events is a WooCommerce MCP server and ChatGPT integration built on **MCP Events**, the new way for ChatGPT to react when something changes in a connected app. Instead of waiting for you to ask, your store sends ChatGPT a signed new order notification and ChatGPT acts on it.

Once connected, you just tell ChatGPT what you want, in plain language:

* "Tell me here whenever a new order arrives, with the total and the products."
* "When an order over 200 € comes in, draft a personal thank-you e-mail for the customer."
* "Every evening, sum up today's orders for me."

ChatGPT subscribes to the event, your store notifies it the moment it happens, and ChatGPT does the rest. No Zapier, no polling, no code.

https://youtu.be/Ytd8S3nTx0Y

= Events =

* **order.created** – a new order was placed. Fully featured and free, no limits.

= Nextial Order Events Pro =

An optional, separate add-on ([nextial.it/order-events](https://nextial.it/order-events/), sold outside WordPress.org) tells ChatGPT when something goes wrong or needs you – the moments where a store loses money:

* **order.payment_failed** – a payment did not go through.
* **order.refunded** – a full or partial refund was issued.
* **order.status_changed** – an order changed status, optionally to a specific one.
* **order.stalled** – an order has waited in Pending payment or On hold for over 24 hours (e.g. a bank transfer nobody paid).
* **product.low_stock** – a product reached its low-stock threshold or went out of stock.
* **review.created** – a customer left a review, optionally only at or below a rating.
* **customer.created** – a new customer account was registered.
* **store.daily_summary** – today's orders, revenue, refunds, failed payments, new customers and best sellers, once a day.
* **order.not_shipped** – a paid order is still in Processing after a number of days you choose (default 3).
* **customer.vip_order** – a returning customer above your order count or total spent placed a new order.
* **payments.failed_burst** – many failed payments in a few minutes, a typical sign of card testing.
* **get_sales_report** tool – ChatGPT reads revenue, orders, refunds and best sellers for today, yesterday, the last 7 or 30 days, or a month, when you ask.
* **Order filters** – only notify for orders above a total, or by product, category, country or payment method (fewer, more useful ChatGPT runs).
* **Supplier alerts** – send each supplier, warehouse or team only their part of an order, by email, Slack or a signed webhook. Rules by product, SKU, category, tag or shipping method; prices and customer contact details left out unless you switch them on; sent once per order, when it is paid (or completed).

Nextial Order Events works on its own and is not limited in any way without it.

= Use it with Claude =

Tested live with Claude (claude.ai): Settings → Connectors → "Add custom connector", paste the URL from WooCommerce → Nextial Order Events, sign in and press *Allow*. No client ID or secret needed. Claude can read orders, low stock and (with Pro) the sales report. Claude does not receive live events yet: for alerts, use a Claude scheduled task such as "every hour, list the orders since the last checked_at". Claude Code can connect too (`claude mcp add --transport http`).

= Read-only tools =

ChatGPT can also look things up when it needs more detail: `get_order`, `list_recent_orders`, `list_low_stock_products`. Nextial Order Events never changes your store.

= Secure by design =

* **Sign in with OAuth**: ChatGPT opens your site, you log in and press *Allow*. You can disconnect at any time from WooCommerce → Nextial Order Events; its tokens and subscriptions are removed at once.
* Only shop managers and administrators can connect the store, and the same people can see and disconnect every connection.
* Revoking access (Disconnect, new secret URL, or removing a user's shop-manager role) also stops that connection's event notifications.
* Every notification is signed (Standard Webhooks, HMAC-SHA256). Callbacks are verified with a challenge before any data is sent.
* Notifications contain no customer e-mail, phone or address – only the order number, totals, products, first name and payment method.
* Outgoing requests go only to public HTTPS addresses (no private networks, no redirects).
* Tokens are stored hashed. Access tokens last one hour, refresh tokens rotate.

= Built-in tests =

The settings page has a **self-test** (full subscribe → verify → signed delivery → unsubscribe loop on your own site), a **"listen for real store events"** mode to watch a real test order go through, an **OAuth check**, and a delivery log.

= Requirements =

* WooCommerce.
* For live alerts: a ChatGPT account with **Add custom MCP server** under Plugins → Add (ChatGPT on the web). OpenAI decides which plans have it and has changed this more than once: see "Which ChatGPT plan do I need?" in the FAQ. Claude can connect too, for questions and scheduled checks.
* For OAuth sign-in: pretty permalinks (any setting other than "Plain"). Without them you can still connect with a secret URL.
* Your site must be reachable over HTTPS.

== External services ==

Nextial Order Events does not contact any service on its own. It only talks to the AI assistant (MCP client) that you connect and approve:

* **Event notifications.** When ChatGPT – or another MCP client you connected – subscribes to an event, it gives Nextial Order Events a webhook URL (for ChatGPT, on `connectors.api.openai.com`). Each time the event happens Nextial Order Events sends that URL a signed JSON message with: order ID and number, status, totals, currency, product names and quantities, the customer's first name, payment method, creation date and a link to the order in your admin. Before the first message the URL is verified with a signed challenge.
* **Read-only tools.** When the assistant calls `get_order`, the response also includes the billing e-mail, shipping city and customer note of that order.
* **Client identification.** When an assistant connects with OAuth and identifies itself with a Client ID Metadata Document (ChatGPT uses `https://chatgpt.com/oauth/client.json`), Nextial Order Events downloads that public JSON file to check the app's name and allowed redirect addresses. Nothing about your store is sent in that request.

No data is sent until a shop manager connects an assistant and it subscribes to events or calls a tool. You can stop everything at any time with **Disconnect** (OAuth) or **Create a new secret URL** in WooCommerce → Nextial Order Events.

When you connect ChatGPT, OpenAI's terms and privacy policy apply to the data it receives: [Terms of use](https://openai.com/policies/terms-of-use/), [Privacy policy](https://openai.com/policies/privacy-policy/).

= Trademarks =

WooCommerce is a trademark of Automattic Inc. ChatGPT is a trademark of OpenAI. Nextial Order Events is an independent plugin by nextial and is not affiliated with, endorsed or sponsored by Automattic or OpenAI.

== Installation ==

1. Install and activate the plugin, then open **WooCommerce → Nextial Order Events**.
2. Copy the connection URL.
3. In ChatGPT open **Plugins → Add → Add custom MCP server**, paste the URL and choose **OAuth** as authentication.
4. ChatGPT opens your site: sign in and press **Allow**.
5. Start a new conversation in ChatGPT on the web, type `@` and pick your store, then ask for example: "Tell me here whenever a new order arrives."
6. Place a test order (cash on delivery or bank transfer): ChatGPT writes in the chat by itself, usually within a few minutes (your store notifies ChatGPT within seconds; ChatGPT then runs the task).

== Frequently Asked Questions ==

= I don't receive the WooCommerce "New order" e-mail. Does this help? =

Yes, as a second channel. WooCommerce's new order e-mail depends on your server's mail (or SMTP plugin): when that breaks, the e-mail silently never arrives. Nextial Order Events does not use e-mail at all: your store notifies ChatGPT directly over HTTPS, so you still hear about every order. It does not repair your mail; for that, check WooCommerce → Settings → Emails and your SMTP settings.

= The "New order" e-mail crashes with a fatal error at checkout. Do I still hear about the order? =

Yes. If another plugin breaks WooCommerce's e-mail templates (for example an "Emogrifier" or CSS-inliner fatal error), the customer may see an error page, but the order is saved and Nextial Order Events still notifies ChatGPT. We tested this on WooCommerce 11.3.1, with and without HPOS. To fix the e-mail itself, deactivate plugins one by one to find the one that loads a conflicting library.

= Can I be told when an order is paid, cancelled or refunded? =

The free plugin sends **order.created** for every new order. Nextial Order Events Pro adds **order.status_changed** (optionally only for one status, such as Processing for "paid" or Cancelled), **order.refunded** and **order.payment_failed**, so ChatGPT tells you about these moments too, with no extra e-mail rules.

= The instructions I found mention a "Work" chat. Where is it? =

On 14 December 2026 OpenAI merged Chat and Work: there is no separate Work tab to look for any more. If your ChatGPT still shows one, use it. OpenAI's [documentation](https://developers.openai.com/plugins/build/mcp-events) says plugin events work in eligible conversations on the web, or in the desktop app when the task runs in the cloud. We tested live alerts before that change and have not repeated the test with a real account since.

= ChatGPT says the plugin has no events, or doesn't see new ones =

ChatGPT keeps a copy of the plugin's tools and events. After installing or updating Nextial Order Events (or an add-on), open ChatGPT Settings → Plugins → your store → **Refresh tools**, then start a new conversation on the web. If needed, mention the events explicitly, for example: "@YourStore use the plugin's MCP events: tell me here whenever a new order arrives."

= Which ChatGPT plan do I need? =

One where ChatGPT on the web shows **Plugins → Add → Add custom MCP server**. In December 2026 [OpenAI's help page](https://help.openai.com/en/articles/12584461-developer-mode-and-mcp-apps-in-chatgpt) says custom MCP servers are available for Business and Enterprise/Edu, and does not mention Plus or Pro. We have not confirmed whether Plus and Pro accounts can still add one, so look for that button before you install. In a workspace, an admin may have to allow it. If you don't have it, you can connect Claude instead: it reads orders and stock when you ask or on a schedule, but does not get live alerts through its connectors.

= Does it work outside the US? =

Yes. It was tested end to end from Italy (EU) in November 2026. You don't need a ChatGPT "dot" (always-on agent) for the alerts; we have not tested them with dots.

= Does Nextial Order Events send my customers' data to ChatGPT? =

Notifications contain the order number, status, totals, products, the customer's first name and the payment method. No e-mail, phone or address. If ChatGPT needs more it calls `get_order`, which also returns the billing e-mail and shipping city – you decide what you ask it to do.

= Can ChatGPT change orders or products? =

No. All tools are read-only.

= Notifications arrive late =

Deliveries are sent in the background by WooCommerce's Action Scheduler (WP-Cron), usually within a minute. On sites with little traffic, consider a real server cron for wp-cron.php.

= ChatGPT or Claude worked, then asks to reconnect (invalid_grant) =

Update to the latest version. Some assistants send back an older refresh token (a previous copy, or a second session on the same connection); since 1.0.11 this is accepted for 7 days and the connection stays up. If it still happens, open the settings page: "Recent sign-in problems" shows the exact reason, and the OAuth check tells you whether your server blocks the sign-in addresses.

= Sign-in works, but the assistant finds no tools ("action discovery failed") =

The sign-in page runs in your browser, but the tools are fetched by the assistant's own servers (OpenAI, Anthropic). If something in front of WordPress blocks those servers, sign-in succeeds and the tool list never arrives. Check Cloudflare or CDN bot rules, your host's firewall and security plugins, and allow POST requests to `/wp-json/nextial-order-events/v1/mcp`.

= The OAuth check fails =

Your server must let WordPress answer `/.well-known/oauth-protected-resource/...` and `/.well-known/oauth-authorization-server/...`. Some hosts reserve `/.well-known/`. Meanwhile you can use the secret URL option.

= WooCommerce 11.4 lets AI agents manage my store. Do I still need this plugin? =

They do different jobs. WooCommerce 11.4 adds abilities that an agent can use when you ask it something: look up, create or edit orders, coupons and customers. It does not tell the agent when something happens. Nextial Order Events does: new orders (free) and, with the Pro add-on, failed payments, refunds and the other events above reach ChatGPT or Claude the moment they happen, without you asking. The two work side by side: tested together with WooCommerce 11.4 beta and again with 11.4.1 (no route or ability conflicts).

= WooCommerce is moving its built-in MCP endpoint to the MCP Adapter. Does this plugin still work? =

Yes. Nextial Order Events has its own endpoint and does not use WooCommerce's built-in MCP endpoint or REST API keys. The MCP Adapter lets an assistant read store data when you ask; Nextial Order Events adds events, so the assistant is told when something happens (for example a new order). The two can be used side by side.

= Other assistants? =

Nextial Order Events implements the open Model Context Protocol (2026-07-28, with compatibility for 2025 revisions) and the MCP Events webhook delivery, so any compatible client can connect. VS Code (GitHub Copilot agent mode) and Cursor connect with the same URL and OAuth sign-in: add it as an HTTP MCP server and sign in when asked (both tested in a lab with their real sign-in settings). VS Code is recognised on the consent screen; Cursor registers itself, so the screen shows its self-declared name with a warning: continue only if you started the connection.

== Screenshots ==

1. The consent screen shown when ChatGPT connects to the store.
2. The Nextial Order Events page: connection URL and connected apps.
3. The built-in self-test, test receiver and delivery log.

== Changelog ==

= 1.0.14 =
* Setup instructions updated, on the settings page and here: OpenAI merged Chat and Work on 14 December 2026, so you no longer need to look for a "Work" chat. No other change.

= 1.0.13 =
* Fixed: `list_recent_orders` listed checkouts that were started but never placed (WooCommerce "Draft" orders from the block checkout) as if they were orders. They are now left out.
* Fixed: with `since`, an order could be missed when the checkout had been opened before that moment and the order placed after it, because the order keeps the earlier date (older WooCommerce versions, e.g. 10.0). These orders are now listed, with a `placed_at` time. Applies to orders placed after this update.
* Fixed: `list_low_stock_products` skipped product variations, ignored the low-stock threshold set on a single product, and only looked at the 200 newest products that manage stock. It now covers the whole catalogue, lowest stock first, and says if there are more.
* Fixed: the edit link of a variation now opens its product.
* New order notifications were not affected: tested with real purchases on WooCommerce 11.4.1 and 10.0.4, block and classic checkout.

= 1.0.12 =
* The "Pro" link on the settings page and in the Plugins list now opens the 7-day free trial checkout directly (no card needed), instead of a product page. Developers can change it with the `nextial_oe_pro_url` filter.

= 1.0.11 =
* Sign-in: the connection no longer drops when ChatGPT or another assistant sends back an older refresh token (it keeps a previous copy, or runs several sessions on one connection, as ChatGPT Desktop does). Before, the store answered "invalid_grant" and the assistant had to be connected again. A refresh token that was already replaced is still accepted for 7 days and gets its own new tokens; the other sessions keep working. "Disconnect" still removes every token at once. Tested in a lab with Claude, VS Code and Cursor sign-in settings.

= 1.0.10 =
* Sign-in: VS Code (its published identity at vscode.dev) is now recognised on the consent screen, like ChatGPT and Claude. VS Code and Cursor tested end to end in a lab (sign-in, tokens, refresh, tools); no other change was needed.

= 1.0.9 =
* Numbers in replies to ChatGPT and Claude and in event notifications are now written short (52.8, not 52.799999999999997) on hosts whose PHP still uses serialize_precision = 17.
* Settings page and readme: how to connect Claude (tested live), next to ChatGPT.

= 1.0.8 =
* Works side by side with other MCP plugins (AI Engine, BetterLinks and others): the shared host-root URL /.well-known/oauth-protected-resource is now answered only if no other plugin answers it. Before, Order Events answered it first and could break the other plugin's sign-in from ChatGPT or Claude. Order Events' own sign-in is unchanged (it uses its own path, announced in the WWW-Authenticate header).

= 1.0.7 =
* "What's new since last time": list_recent_orders accepts since (orders created at or after a moment) and updated_since (orders changed, e.g. new status), and returns checked_at and has_more. Useful for AI clients without live events, such as Claude scheduled tasks: "every hour, list orders since the last checked_at".

= 1.0.6 =
* Sign-in: native MCP clients that listen on a random local port (such as Claude Code) can now connect. Loopback redirect URIs are matched without the port (RFC 8252); everything else still needs an exact match.
* The consent screen recognises Claude as well as ChatGPT.

= 1.0.5 =
* Add-ons can provide their own read-only tools (filter nextial_oe_tool_call).

= 1.0.4 =
* Clearer plugin name in the directory. No code changes.

= 1.0.3 =
* Link to the optional Pro add-on page on the Plugins screen and the settings page (shown only while no add-on is active).

= 1.0.2 =
* The settings page now lists every available event, including those added by add-ons.

= 1.0.1 =
* First public release.
* MCP server (protocol 2026-07-28, compatible with 2025 revisions) with the MCP Events order.created event and hooks for add-ons (nextial_oe_event_definitions, nextial_oe_event_matches, nextial_oe_event_payload, nextial_oe_sample_payload, Nextial_OE_Events::enqueue).
* Read-only tools: get_order, list_recent_orders, list_low_stock_products.
* OAuth 2.1 sign-in (PKCE, Client ID Metadata Documents, Dynamic Client Registration, RFC 9207) or secret URL.
* Signed webhooks (Standard Webhooks), callback verification, retries with backoff.
* Settings page with OAuth check, connected apps, self-test, live event listener and delivery log.
