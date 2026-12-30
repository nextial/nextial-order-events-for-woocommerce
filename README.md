![Nextial Order Events for WooCommerce](.github/banner-772x250.png)

# Nextial Order Events for WooCommerce

**ChatGPT gets a new order alert the moment a WooCommerce order arrives, and acts on it by itself.**

A WordPress plugin that turns a WooCommerce store into an MCP server with **MCP Events**: instead of waiting to be asked, the store pushes a signed notification to ChatGPT (or any compatible MCP client) when something happens.

![Demo: a WooCommerce order arrives and ChatGPT posts the alert and a thank-you e-mail draft](.github/demo.gif)

- Watch the 70-second setup tutorial on YouTube: https://youtu.be/Ytd8S3nTx0Y
- Install from WordPress.org: https://wordpress.org/plugins/nextial-order-events-for-woocommerce/
- Pro add-on (more events): https://nextial.it/order-events/

## What you can ask ChatGPT

- "Tell me here whenever a new order arrives, with the total and the products."
- "When an order over $200 comes in, draft a personal thank-you e-mail for the customer."
- "Every evening, sum up today's orders for me."

ChatGPT subscribes to the event, the store notifies it when it happens, and ChatGPT does the rest. No Zapier, no polling.

## How it works

| Piece | Implementation |
| --- | --- |
| MCP server | Endpoint `https://YOUR-SITE/wp-json/nextial-order-events/v1/mcp`, protocol `2026-07-28` (compatible with 2025 revisions) |
| Events | `events/list`, `events/subscribe`, `events/unsubscribe`; free event: `order.created` |
| Delivery | Webhooks signed with [Standard Webhooks](https://www.standardwebhooks.com/) (HMAC-SHA256), callback verified with a challenge, retries with backoff via Action Scheduler |
| Auth | OAuth 2.1 with PKCE, Client ID Metadata Documents, Dynamic Client Registration, RFC 9207; or a secret URL |
| Tools | Read-only: `get_order`, `list_recent_orders`, `list_low_stock_products` |
| Privacy | Notifications carry no customer e-mail, phone or address; only public HTTPS callbacks, no redirects |

The settings page (WooCommerce → Nextial Order Events) includes a full self-test (subscribe → verify → signed delivery → unsubscribe), a live listener for real store events, an OAuth check and a delivery log.

## Quick start

1. Install and activate the plugin, open **WooCommerce → Nextial Order Events** and copy the connection URL.
2. In ChatGPT: **Plugins → Add → Add custom MCP server**, paste the URL, choose **OAuth**.
3. Sign in on your site and press **Allow**.
4. Start a new conversation in ChatGPT on the web, type `@`, pick your store and ask: "Tell me here whenever a new order arrives."
5. Place a test order: ChatGPT writes in the chat by itself, usually within a few minutes.

## Requirements and limits

- WooCommerce, PHP 7.4+, WordPress 6.5+, HTTPS.
- A ChatGPT account that can add custom MCP servers (ChatGPT on the web: Plugins → Add → Add custom MCP server). In December 2026 OpenAI's help page names Business and Enterprise/Edu and does not mention Plus or Pro: check for that button first.
- You don't need a ChatGPT "dot" for the alerts. Tested end to end from Italy in November 2026, in a Work chat, before OpenAI merged Chat and Work (14 December 2026); not tested with dots.

## Extending

Add-ons can register their own events with the filters `nextial_oe_event_definitions`, `nextial_oe_event_matches`, `nextial_oe_event_payload`, `nextial_oe_sample_payload` and queue deliveries with `Nextial_OE_Events::enqueue()`.

## MCP Registry

Listed in the official [MCP Registry](https://registry.modelcontextprotocol.io/v0.1/servers?search=io.github.nextial/order-events) as `io.github.nextial/order-events`. The server runs on your own WordPress site, so the registry entry is a URL template: `https://{site}/wp-json/nextial-order-events/v1/mcp` (install the free plugin first; sign-in is OAuth, no keys). Metadata: [`server.json`](server.json).

## Other Nextial plugins

- [Nextial Form Events](https://github.com/nextial/nextial-form-events) — Contact Form 7, WPForms, Fluent, Gravity and Formidable entries to ChatGPT in real time ([WordPress.org](https://wordpress.org/plugins/nextial-form-events/))
- [Nextial Order Archive](https://github.com/nextial/nextial-order-archive) — archive old WooCommerce orders and keep the Orders screen fast ([WordPress.org](https://wordpress.org/plugins/nextial-order-archive/))

## Support

Use the [WordPress.org support forum](https://wordpress.org/support/plugin/nextial-order-events-for-woocommerce/) or open an issue here. The released version lives on WordPress.org; this repository mirrors it.

## License

GPLv2 or later. WooCommerce is a trademark of Automattic Inc. ChatGPT is a trademark of OpenAI. This is an independent plugin by [nextial](https://nextial.it) and is not affiliated with Automattic or OpenAI.
