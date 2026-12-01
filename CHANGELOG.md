# Changelog

## 1.4.13

- **Left-out products are temporarily unavailable, and the back office says so.** sudemi changed
  how it handles a catalogue sync that leaves out many of your listed products at once (more
  than a fifth of them, and at least 5): those products are no longer kept on sale while you
  decide. They are temporarily unavailable on sudemi (buyers cannot find or buy them) until you
  decide in the sudemi seller portal, under Selling > Shops & connections > Held catalogue
  updates: **Remove these products** if they really are gone from your shop, or **Keep my
  products** to put them back on sale. New products and changes from the same sync are live at
  once.
- A warning on top of every back-office page and on the module page now says how many products
  are temporarily unavailable on sudemi, names up to 10 of them and links to the seller portal.
  It goes away by itself once you have decided. The module log says the same instead of
  "nothing was changed". The texts are in all twelve languages.

## 1.4.12

- **The longest text a buyer may type.** PrestaShop has no length limit on a customization
  field, so sudemi let buyers type up to 200 characters in every text field. The product page now
  has a **Longest text for sudemi buyers** under Options for every text customization field,
  next to its price: 1 to 200 characters (for example 20 for a name to print). sudemi refuses a
  longer text before the buyer pays. Empty keeps 200, as before, so nothing changes until you set
  one. The texts are in all twelve languages.

## 1.4.11

- **A held catalogue sync says where to release it.** When sudemi holds back a catalogue sync
  because it would remove many of your listed products at once, the module's log no longer tells
  you to contact sudemi support. It now says where to confirm it yourself: on sudemi.com, seller
  portal > Selling > Shops & connections > Held catalogue updates. There you remove those
  products from sudemi, or keep them if they were removed from your shop by mistake.

## 1.4.10

- **A price for the text a buyer types.** PrestaShop has no price on a customization field, so
  the product page now has a **Price for sudemi buyers** under Options for every text
  customization field (for example 20.00 for a name to print). Enter it without tax, like the
  product's price; sudemi adds the product's tax and shows buyers the extra separately. A buyer
  on sudemi who types the text pays it on top of the item, and the order in your shop is booked
  at what the buyer paid, with the text on the order line as a customization. Your own checkout
  does not charge it. Empty or 0 keeps the text free, as before. The texts are in all twelve
  languages.
- **The product's own name is sent too.** Every product now also carries its name as you gave it
  in your shop. For a combination that is the product's name without the size or colour (the
  listing's title still has them), so sudemi can always show the product under your name.
- A shop that charges for a text with a "Name to print: No / Yes" attribute group keeps working
  as before.
- After the update the module asks for one full catalogue sync, so every product is sent again
  with its name. Nothing to do.

## 1.4.9

- **Product descriptions keep their paragraphs, lists and headings.** The module sends the
  product's description as the rich-text editor's HTML instead of as text with every tag removed,
  so buyers see its paragraphs, bullet lists and headings. sudemi keeps only simple formatting
  (paragraphs, line breaks, lists, bold, italic and two heading sizes) and removes everything else
  itself: scripts, styles, embedded frames, images, links (their text stays) and every attribute.
  AI assistants still read the description as plain text.
- **The long description is sent too.** Before, only the summary (short description) reached
  sudemi. Now the summary and the long description are both sent, the summary first; a product
  with only one of them sends that one.
- After the update the module asks for one full catalogue sync, so every product is sent again
  with its description as HTML. Nothing to do.
- **Orders in another currency than the shop default are booked, not declined.** An order placed
  in a currency that is no longer the shop's default (for example after changing the default
  currency) is booked in that currency when the shop has it installed and switched on. An order
  in a currency the shop does not have waits and is reported to sudemi (sync issue
  order_currency_unavailable) with how to fix it, instead of being declined.

## 1.4.8

- **Faster catalogue sync for products with many combinations.** The product's base price is read
  once per product instead of once per combination, and each combination is loaded once instead
  of twice while its listing is built. What is sent to sudemi does not change.

## 1.4.7

- **The sudemi Orders page shows why a payout is on hold.** When sudemi holds an order's payout
  (`payout.on_hold`), the order list shows the reason under the payout: an open card dispute
  (chargeback), an open cancellation request or an open return request. The order page shows it
  in its own row "Payout on hold" under Payout. The payout follows once it is resolved. A reason
  this version does not know yet shows as "On hold". The texts are in all twelve languages.

## 1.4.6

- **A parcel of several items is charged as your own checkout charges it.** The module now sends
  your PrestaShop shipping rules to sudemi for every country you deliver to (owner decision
  2026-11-21: one parcel per shop and country, never undercharge the shop, never overcharge the
  buyer). Per country the carrier that is cheapest for one item (of the carriers you chose for
  sudemi) counts, with its price or weight ranges for that zone, your handling fee and the
  carrier's tax in every range, what happens above the last range (highest range or not
  delivered) and free shipping from an order amount ("Free shipping starts at"). A free carrier
  ships every parcel for free. The rules are sent after every catalogue sync and again, in the
  background, when a carrier, a range, a zone or your shipping preferences change.
- **Additional shipping cost per product is charged per unit**, as PrestaShop does: it goes with
  each shipping price as a separate per-unit amount (tax included).
- **Weights follow your weight unit.** Product weights were always sent as kilograms; they now
  follow the shop's weight unit (kg, g, lb, oz), rounded up to the gram. A combination's own
  weight now counts in its shipping price by weight, as it does in your cart.
- What cannot be copied exactly is never charged lower: a carrier that is disabled out of range
  and has gaps between its ranges, an unknown weight unit, products that only other carriers may
  ship, or a module that changes the free shipping amount make sudemi charge the highest price
  there; a country that only a carrier module prices (live rates) gets no rule. Each is reported
  to you on sudemi (Your shop > Sync issues) with a link to set the price on sudemi instead.
  Free shipping by weight cannot be sent and is left out (it only ever makes shipping free).

## 1.4.5

- **New orders are no longer confirmed automatically unless you turn it on** (owner decision
  2026-11-20). "Accept orders automatically when the products are in stock" (module settings) is
  now off for a shop that never saved it, so each new order waits for your answer and nothing is
  accepted before you have checked it. A shop that turned it on keeps it on.
- **Every back-office page shows the orders from sudemi waiting for your answer**, each with what
  was ordered, the total and the date to answer by, with a button to the sudemi Orders page. An
  order not answered by then is released: the buyer is charged nothing and the order is cancelled.
  sudemi also e-mails you about each new order. The texts are in all twelve languages.

## 1.4.4

- **Combinations show to buyers as one product with a choice.** Every combination now sends the
  product's id as its variant group and its options by name (for example Size: XL, Colour: Red,
  as your storefront names the attribute groups), so AI assistants show the product once with its
  sizes and colours to choose from and pick exactly the combination the buyer asked for, at its
  own price. A combination's title lists its options in the order of your attribute groups (it
  could change from one sync to the next before).
- **A text the buyer types is asked on sudemi too.** A text customization field (for example
  "Name to print") is sent with the product, and the text the buyer typed is written into the
  order as a customization, exactly where PrestaShop's own checkout puts it (order page,
  documents). PrestaShop has no price for a customization, so to charge for it add an attribute
  group with the same name as the field ("Name to print: No / Yes", Yes with a price impact): the
  text is then asked, required, on the Yes combinations only. A product with a required file
  upload is not listed (sudemi cannot ask for a file). An order without a required text is
  declined, so nothing is made without it.
- **Fix: an order line PrestaShop did not add no longer leaves the order without it.** Adding a
  line to the cart below the product's minimum quantity returned -1, which was taken as success,
  and the order was written without that line. Now the order is not written, and an order below
  the minimum quantity is declined with the reason. The minimum quantity is also sent with each
  listing.
- **Fix: a combination that no longer belongs to the product is declined** ("no longer sold
  here") instead of being looked up as stock only.
- Products switched to "not available for order" are no longer listed.
- Packs whose stock follows their items send as many as the scarcest item allows.
- A sale or discounted price (a specific price) added, changed or removed now sends the
  product's new prices to sudemi right away (one for all products asks for a full sync).
- Delivery prices are worked out once per price for a product with many combinations (100 or
  more), so the sync of such a product stays quick.
- **Everything else your products say is sent too** (sudemi product data v2): a sale or
  discount with a start and end date (PrestaShop's specific prices; a coming one with its price),
  quantity prices ("from 3 items"), what happens when there is no stock left (orders refused, or
  taken with the "available later" text and the availability date), width, height and depth, and
  the condition (new, used, refurbished). A price update never ends a running sale.
- **Fix: a product you allow to be ordered without stock is no longer declined** when its stock
  is 0; the order is taken, as in your own shop.
- **New per-product setting "Accept returns of personalised items"** (product page, next to the
  right of withdrawal; off by default). An item made with a text the buyer typed is not returnable
  by default on sudemi, as EU law allows, and buyers are told before paying; switch it on to accept
  returns of such items on that product.
- **What the module leaves out is reported, to sudemi and to you.** A product that needs more than
  five texts, a required file upload, "Available for order" off, a product without a price, or
  optional texts beyond five: each catalogue push now tells sudemi (issues), and the "Products on
  sudemi" page lists them with what sudemi refused, in plain words, in your language.
- **Fix (money): a product or combination without a price is never sent** (never sold free); it
  is reported as not listed. A combination is checked on its own price.
- What a saved product leaves out no longer costs a request of its own while you save: it goes
  with the next push or the next heartbeat, in one request, and is retried when sudemi cannot be
  reached. The list on the "Products on sudemi" page is kept within the configuration's size, and
  is never emptied by a text it cannot store.
- **Fix (money): only prices every buyer gets are sent.** A sale or discount for a customer
  group (for example registered customers only), a single customer or another country was sent
  as everyone's price. Now only specific prices for all groups or the guest group, any or the
  shop's country and currency are read, and when several overlap the one PrestaShop itself would
  apply is used (its own priority order). Dates are compared in the shop's time zone.
- **Fix: a product that needs more than five texts typed by the buyer is not listed** (sudemi can
  ask five; required texts come first). Before, a required sixth text was left out and the order
  was taken without it.
- **Fix: if the text the buyer typed cannot be stored**, the order is not created and is declined,
  instead of an order without the text.

## 1.4.3

- **Fix: a buyer's name with letters such as "ë", "Ł" or "ó" is split into first and last name
  correctly.** The split at the last space counted bytes instead of characters, so with such
  letters before it the first name took part of the surname and the surname lost its first
  letters (for example "Wiśniewska" became "niewska"). Nothing else changes.

## 1.4.2

- **Fix: a buyer's name or address with characters PrestaShop does not accept no longer stops
  the order.** PrestaShop refuses digits and some symbols in names (for example "Jan (office)")
  and some symbols in street lines, city and phone, and then threw an error that stopped
  accepting and recording the paid order. The module now cleans each field to what PrestaShop
  accepts (the buyer's exact address stays on sudemi). If PrestaShop still refuses the address,
  the order is kept and a note says to check the address in your sudemi account.
- **Ready for PrestaShop Addons.** A module logo (`logo.png`, 32x32, the sudemi mark), the licence
  header with author, copyright and licence in every file, the `_PS_VERSION_` guard in every PHP
  file (also the translation files), and the code formatted to the PrestaShop coding standard
  (php-cs-fixer with the prestashop/php-dev-tools rules).
- Small type fixes found by PHPStan (level 5, against PrestaShop 9.2): yes/no fields are set as
  true/false instead of 1/0, and a few code comments describe the values more exactly. Nothing
  changes in how the module works with sudemi, your orders, the statistics or the payment bar.

## 1.4.1

- **Checkout mode on every sudemi page**, under the sudemi menu, as sudemi reports it for the
  company (GET /integration/v1/shop, `checkout_mode`):
  - Stripe not connected (the shop's own checkout): a red banner "Stripe is not connected. Your
    products are listed on sudemi, Connect Stripe" with a **Connect Stripe** button that opens
    the seller portal's payout page in a new tab. When Stripe only needs more information, one
    more line says so.
  - Stripe connected (payment through sudemi): a slim green "Connect Stripe is done".
  - Paused while sudemi reviews a payment provider restriction: a red banner with a link to the
    Help and support page.
  Nothing is shown when sudemi cannot be reached or does not report a mode, and the page works as
  before. The answer is kept for 60 seconds (the Shop profile page reuses the same call), so the
  banner adds at most one call a minute.
- All new texts in the 12 languages of the module.

## 1.4.0

- **A sudemi menu of its own in the left sidebar** (Sell section): Dashboard, Products on sudemi,
  Orders, Shipping costs, Payouts to you, Shop profile, Help and support, Settings. Every page has
  the same header: the shop, whether sudemi shows its products, and the sudemi pages.
- **Fixed: "The controller AdminSudemiOrders is missing or invalid"** (and AdminSudemiShipping).
  On a shop whose 1.3.0 upgrade stopped at its first step (the order table repair), the Orders and
  Shipping pages and the tracking hooks were never added, while the version was recorded. The
  module now checks its menu and hooks once per version on a back-office page and adds what is
  missing; upgrade-1.4.0.php does the same.
- **Dashboard (statistics from sudemi):** sales, orders, average order, what is left after refunds
  and commission, how often AI assistants showed the products, product views, cart additions and
  the share of views that became orders, for the last 7, 30 or 90 days; two daily charts; top
  products; orders by status; buyer countries; the latest orders.
- **Products on sudemi:** every product as sudemi holds it, whether buyers see it and why not (out
  of stock, no shipping price, payout account not active, ...), how often it was shown, viewed and
  ordered in 30 days, and a switch to hide or show it on sudemi only. A catalogue sync does not
  undo the switch.
- **Shop profile:** the description, support e-mail and returns window buyers see, saved on sudemi.
  The name is changed through a support ticket ("Ask to rename" opens one ready to send).
  Fixed: every catalogue sync sent the shop name as the description and the shop's e-mail as the
  support e-mail, overwriting what was set on sudemi; it now sends what the Shop profile saved.
- **Payouts** and **Help and support** have pages of their own (before on the Orders page and the
  module page).
- All new texts in the 12 languages of the module. Includes 1.3.3 (each combination lists only its
  own photos).

## 1.3.3

- **Each combination shows its own photos on sudemi.** A combination with photos assigned to it in
  PrestaShop (Catalog > Products > Combinations > images) is now listed on sudemi with only those
  photos, as the shop's own product page shows it. Before, every combination carried all of the
  product's photos, so a black pot could be shown with the white pot's photo. A combination without
  photos of its own keeps all of the product's photos, as before.

## 1.3.2

- **Translations reviewed.** Every text in the 11 other languages was checked against the English:
  money words (payout versus the buyer's payment), one form of address per language, plain wording.
- **The currency note names the right party.** The conversion fee of about 2 percent is taken by the
  payment provider Stripe, not by a "card company".

## 1.3.1

- **A sudemi order can no longer become two PrestaShop orders.** Before, two accepts at the same
  moment (a double click on Accept, a bulk accept, or an accept by hand while automatic
  confirmation was answering) could each build the order and take the stock twice. Now the sudemi
  order is claimed in the database (table `sudemi_order_claim`, made by the module on its own) before
  the PrestaShop order is built, and only the one that claims it builds it.

## 1.3.0

Orders, shipping and payouts managed from the PrestaShop back office (protocol 4d, core
2026-11-09). sudemi stays the source of truth: the pages read from sudemi, every action is sent to
sudemi, and the PrestaShop order follows sudemi's answer.

- **Orders > sudemi orders.** The shop's orders as the seller portal shows them: a paged table with
  the portal's filters (status with counts, dates, search by order or product, sort), what the
  buyer paid, what the shop receives, refunds, tracking, payout state and the linked PrestaShop
  order. Bulk actions: accept, decline (one reason for all, shown to the buyers), mark shipped
  (carrier, a tracking number per order) and mark delivered. CSV export in any of the 12 portal
  languages, with a decimal comma on request, made by sudemi and downloaded through the page.
- **One order's page:** lines with the shop's own product ids, money (goods, shipping, commission,
  what the shop receives, refunded), tracking, the history, the payout (state, expected, paid out,
  due date), an open cancellation or return request with Accept / Reject, and the actions sudemi
  allows now: accept, decline, ship with carrier and tracking, delivered, part refund (sent once
  even when the form is posted twice), cancel with a full refund.
- **Accepting by hand.** A switch on the module page turns automatic confirmation off; waiting
  orders are then accepted or declined on the sudemi orders page. An accepted order is booked in
  PrestaShop before sudemi is told, as on the heartbeat; an order the shop cannot supply is not
  accepted and nothing is sent.
- **Shipping > sudemi shipping.** The shop's shipping prices on sudemi (the shop's own carrier
  prices, or its own price per country), filled in from the shop's carriers and zones on request,
  with what buyers pay per country now.
- **Payouts.** The payout account state and this shop's payouts per currency (paid out, due once
  shipped, scheduled with the next date, on its way, held) on the sudemi orders page.
- **Changes made anywhere reach the shop.** The heartbeat carries sudemi's change feed: an order
  accepted, shipped, delivered, refunded or cancelled on the seller portal (or by sudemi support,
  the buyer, a deadline) is applied to the PrestaShop order (state, tracking number, a note per
  refund), only when sudemi's revision is newer than the one applied, without e-mails and without
  sending the change back. An order accepted on sudemi that has no PrestaShop order is booked. A
  daily check of the orders since yesterday catches anything the feed missed.
- **Send tracking to sudemi** from PrestaShop's own order page, so a tracking number typed after
  the order was marked shipped here still reaches the buyer: while sudemi has the order as paid it
  is reported shipped with the tracking, while sudemi has it as shipped the tracking is corrected
  (`POST /orders/{id}/tracking`, core 2026-11-09). The sudemi block on the order page also shows the
  order's state on sudemi.
- **Tracking added or changed after shipping goes to sudemi by itself.** When the shipping number of
  an order already reported shipped is added or changed (the order page's shipping form, or anything
  else that saves the shipment line), the module sends it to sudemi, which e-mails the buyer the new
  number. A number that came from sudemi, or that sudemi already has, is not sent; nothing is sent
  for an order delivered, cancelled or refunded on sudemi. A send that does not get through is
  retried on the next heartbeats like a shipped report.
- **Change tracking** on the sudemi order page of a shipped order (when sudemi allows it).
- **The cancel note says who cancelled.** An order cancelled on sudemi gets a note naming the
  buyer, the shop or sudemi (`cancelled_by`, core 2026-11-09), instead of always the buyer; an
  older core gets a neutral note. Notes are written in the shop's language.
- **The decline note says who declined.** A waiting order declined on sudemi gets a note naming the
  shop, sudemi (declined automatically, for example not answered in time) or the buyer (cancelled
  before the order was confirmed), always with "the buyer was not charged"; also when the
  heartbeat's re-check cancelled the order before the change feed said who (written once).
- **Change feed entries that cannot be applied are retried.** The cursor moves on, and the order
  goes on a retry list: fetched again by itself (`GET /orders/{id}`) on the next heartbeats and
  applied; given up with an error in the log after 10 tries, 3 days, or when sudemi has no such
  order.
- **Tracking is not sent again after a final answer.** Once sudemi answers that the order is
  delivered, cancelled or refunded, or refuses a number, saving the order does not send it again
  (`tracking_stop` on the order table). A tracking number longer than PrestaShop's 64 characters
  is compared as PrestaShop holds it, so it is neither written (with a note) on every feed entry
  nor sent back cut short.
- **The tables bring themselves up to date.** The module checks a schema number when it loads and
  adds what is missing (idempotent: tables created if absent, columns added only when missing), so
  a fresh install, an upgrade from 1.2.x and a shop whose upgrade step did not run (a same-version
  package replaced, an upgrade that stopped halfway) all get every column. A failure is logged and
  tried again ten minutes later.
- **Connecting again starts a fresh catalogue sync.** A full sync an earlier connection left
  unfinished is dropped when the shop connects (and by the sync itself when it finds one), and a
  new one is asked for. Before, the first cron run after connecting tried to continue the old
  sync, which sudemi refuses, and sent no catalogue until the run after.
- **Out-of-stock decline reasons name the product.** The reason sent to sudemi (and read by the
  buyer) said '"Array" is out of stock'; it now uses the item's title.
- Module changes made by the module itself (a state that came from sudemi) are never reported back
  to sudemi by the status hook.
- All new texts in the 12 languages of the module.

## 1.2.13

- **Invoice VAT rows match the order lines.** sudemi orders are saved with the shop's own
  rounding settings; before, PrestaShop read the missing setting as "round up" and the invoice's
  VAT rows could be one cent off per rate.

## 1.2.12

- **Orders are booked in the currency the buyer paid in.** A sudemi order is created in the
  currency it carries (the shop's currency on sudemi). Before, an order in a currency the shop did
  not have was quietly booked in the shop's default currency. An order in another currency than
  the shop sells in, or in a currency that is not switched on in the shop, is now declined with the
  reason (nothing is charged) and logged, instead of being booked with the wrong amounts.
- **Amounts in each currency's own minor units.** Prices, shipping prices, orders and refunds use
  the currency's decimals instead of a fixed x100 (a currency without decimals is no longer
  multiplied by 100).
- **Refunds name their currency.** A refund (credit slip) is sent to sudemi with the order's
  currency. A refund in another currency than the buyer paid in is not sent: the module log and a
  note on the order say so, and the buyer has not been paid back until it is refunded in the
  right currency. The currency of each sudemi order is recorded from this version on (upgrade adds
  the column); older orders are refunded in their order currency as before.
- **The module page shows the shop currency sudemi has**, with what it means for buyers and
  payouts (payouts are in euros; for another currency the card company takes about 2 percent), a
  warning when sudemi does not take payments in the shop's currency (EUR and every
  ECB currency except ISK), and a warning when sudemi still has another currency than the
  shop now sells in.
- The order history on the module page shows what the buyer paid, with its currency, next to what
  the shop receives.
- New texts in all 12 languages.

## 1.2.11

- **A confirmed connection is collected by cron.** While a connection is started and not yet
  collected, every run of the module's cron URL (and, for shops without cron, a back-office page
  load, after the page was sent) asks sudemi once whether the shop owner has confirmed it: at most
  once a minute for the first half hour, then every twenty minutes (within the 100 polls a pairing
  allows), and never sooner than a 429 Retry-After says. When it has, the module stores the
  connection exactly as the "Check again" button does, and the same cron run sends the first
  heartbeat and the catalogue. Before, the shop only connected when someone pressed "Check again".
- A connection attempt older than 24 hours (the pairing lifetime) is given up, with one line in
  the module log; start it again.
- The cron URL works right after "Connect" (the token is made then, not only when the module page
  is shown), and it stays the same after Disconnect and a new Connect, so the crontab line keeps
  working. Only uninstalling the module removes it.
- **Descriptions are sent as plain text.** Product and category descriptions lost their tags
  before, but kept the editor's entities, so buyers could read "Salt &amp;amp; Pepper" or
  "&amp;nbsp;". The entities are now decoded too. Names were already sent as typed. What is already
  on sudemi is corrected by the next full sync.

## 1.2.10

- **A sudemi order is booked at what the buyer paid.** Each order line gets the price the buyer
  paid on sudemi (not the shop's current price, which may have changed since the last sync), and
  the shipping the buyer paid is the order's shipping, with a shipment line for the carrier (where
  the tracking number goes). Before, the products total held the whole amount, shipping included,
  the lines had the catalogue price and the order had no shipping, so the shop's books missed the
  shipping. The order total is still exactly what the buyer paid; the payment method is sudemi.
- The VAT is taken out of the paid amounts (at the rate PrestaShop uses for the product and for the
  carrier), never added on top.
- With a sudemi core that does not send the paid amounts yet, orders are built as before.
- PROTOCOL.md: current copy (shipping_minor and unit_price_minor on pending orders).

## 1.2.9

- **No full catalogue sync inside any page request.** In 1.2.8 the module page's "Send the
  catalogue" button and saving the delivery times still ran the whole sync inside that page
  request. Both now only ask for it ("The catalogue sync has started and runs in the background",
  in all 12 languages); the cron URL sends it, or without cron the small steps after back-office
  pages. Storefront pages never ran or start a full sync.
- PROTOCOL.md: current copy (a full sync never runs inside a page request).

## 1.2.8

- **A full catalogue sync never runs inside a back-office page load any more.** Before, a heartbeat
  sent from a back-office page load (the fallback for shops without a cron entry) ran the whole
  sync inline when sudemi asked for one, which on a large catalogue held the employee's screen for
  minutes. Now the heartbeat only asks for the sync. The module's cron URL runs it to the end; a
  back-office page load sends at most a small step (25 products, about two seconds) after the page
  was produced (after it was sent, on PHP-FPM), and later page loads continue where it stopped.
  A database lock keeps two requests from sending the sync at once; a sync stopped halfway (a time
  limit, sudemi unreachable) resumes where it stopped; one older than 5.5 hours starts again.
- Editing a product with combinations (the product, or one combination on its own form) sends
  every combination's whole listing in one push, with the shop's catalogue revision computed after
  the save, so such an edit no longer costs a full sync. New hooks for combinations edited, added
  and deleted (registered by upgrade-1.2.8.php on existing installs).
- The revision is sent only when no price change is queued, the category tree sudemi holds is
  current, every request of the push was accepted whole, and no listing removed in the shop (a
  product deleted or switched off, a combination deleted) is still waiting for a full sync to take
  it off sudemi. Before, editing another product after such a removal could make sudemi agree with
  the shop while the removed listing stayed listed.
- Product changes are pushed once per product at the end of the request, instead of once per hook.

## 1.2.7

- The full sync's commit carries the catalogue revision the shop had when the sync started.
  sudemi adopts it, so a product changed or switched off while the sync ran is caught by the
  next heartbeat and synced. The heartbeat right after the commit is still sent.
- Saving a product without combinations sends its whole listing (title, description, price,
  stock, categories, images, shipping) instead of price and stock only, with the shop's catalogue
  revision computed after the save when nothing else is waiting to be sent. sudemi adopts it when
  every item applied, so a product edit no longer costs a full catalogue sync. A product with
  combinations, an inactive product and a push while queued price changes wait still go without
  the revision (a full sync follows, as before). When the category tree changed since it was
  last sent, it is sent first; if that fails, the push goes without the revision.
- A newer push for a product drops its older queued price, which could otherwise be sent after it
  and put the old price back.
- A product saved outside the back office or a shop request (a script, an import), where
  PrestaShop cannot price a full product, still sends its price and stock.

## 1.2.6

- After a full catalogue sync the module tells sudemi at once which catalogue state the sync
  described (a heartbeat with the revision taken when the sync started). Before, sudemi adopted
  whatever the next heartbeat reported, so a product switched off in the minutes after a sync
  could stay listed on sudemi.
- **Order safety: only a definite answer from sudemi decides a local order.** Before, when the
  acceptance of an order came back as anything but "ok" (already answered, a server error, a
  429, a 409 `site_mismatch`, sudemi unreachable halfway), the module cancelled the local order
  and put the stock back, although the buyer might already have been charged: the order was PAID
  on sudemi and never shipped. Now `already_resolved` is read by its `order_status` (PAID,
  SHIPPED, DELIVERED: the order is kept and moves to Payment accepted with the address; ACCEPTED:
  still waiting for the other shops; DECLINED: cancelled and restocked; CANCELLED/REFUNDED:
  cancelled, do not ship), a 404 `no_such_order` releases it, and everything else (5xx, 429,
  401, 403, any 409, unreachable) leaves the order and its stock exactly as they are and asks
  again on the next heartbeat.
- Every heartbeat re-checks the shop's sudemi orders still waiting for payment (lost answers,
  orders released while sudemi could not be reached), up to 25 per beat; one still without a
  definite answer after 3 days is closed with a reject, which also returns the final status.
- **A locally cancelled order is never accepted again.** If the merchant cancels a sudemi order
  that sudemi still asks about, the module now sends a reject instead of accepting it on the next
  heartbeat.
- **Cancelling an order that is not paid yet** (accepted while other shops in the same payment
  still had to answer) now sends a reject, which releases the buyer's hold; before it sent a
  cancel, which sudemi refuses before payment, so the money was taken later anyway. If the order
  was paid meanwhile, it is cancelled with a full refund.
- **Shipped and delivered reports that fail are retried** on the next heartbeats (for up to 14
  days) instead of being logged as sent; a refusal is logged as an error.
- **Full sync in batches of 500 listings.** Products with combinations are one listing per
  combination, so a batch of 100 products could exceed sudemi's 500-per-request limit; sudemi
  refused it and the full sync never completed. Batches are now cut at 500 listings (or the
  smaller maximum sudemi names).
- A sync commit that sudemi holds (it would remove a large share of the listed products) is no
  longer logged as synced; the log says nothing was changed and what to do.
- The price retry queue no longer drops a newer price queued for the same product while an older
  one was being sent, and a batch sudemi refuses for good (400, 403, 413, 422) is dropped instead
  of being re-sent forever; a full sync then carries the current prices.
- Text that is not valid UTF-8 (an old product description) no longer makes a whole call fail;
  invalid bytes are replaced.

## 1.2.5

- Buyers' **return requests**. After delivery a buyer may ask to return an order; the shop has
  7 days to accept, or to reject with a reason the buyer is shown (without an answer, sudemi
  decides). The open requests arrive with every heartbeat and are shown on the PrestaShop order
  page (a block on that order) and in a new **Return requests** list on the module page: the
  local order, the buyer's reason, the answer-by date, and Accept / Reject (a reason is required
  to reject). Answers are signed calls to sudemi, checked for the employee's permission and the
  CSRF token like every other action; the outcome is shown, and the order's private note gets a
  line. After accepting, refund the order the usual way once the item is back (status Refunded,
  or a credit slip): that refund closes the request. All 12 languages.
- A **buyer's cancellation** of a paid, not yet shipped order now reaches the PrestaShop order:
  when sudemi reports it cancelled (and refunded in full), the local order moves to Canceled
  with its stock restored and a note in the order's private note, and nothing is sent back to
  sudemi for it. Before, only an order still waiting for payment was touched, so a paid order
  stayed "Payment accepted" and could be shipped. An order already cancelled, refunded or
  shipped is left alone.
- Fix: moving an order to **Delivered** now tells sudemi it was delivered. PrestaShop's Shipped
  and Delivered states carry the same flags, so a delivery used to be reported as another
  shipment (and Processing in progress, which has a delivery slip, could be taken for a
  delivery). Delivered is now recognised by the shop's Delivered state itself; this is what
  starts the buyer's 14-day return window.
- A signed call with no body now sends `{}` instead of `[]` (an endpoint taking an optional
  object, like accepting a return, refused the array).
- `upgrade/upgrade-1.2.5.php` registers the order-page hooks (`displayAdminOrderMain`, and
  `displayAdminOrder` for PrestaShop before 1.7.7).

## 1.2.4

- Every signed call now says which site it comes from: the `Sudemi-Site` header, the shop's own
  base URL (the address pairing announced). It is not part of the signature. A staging copy or a
  restored backup of the shop holds the same install id and key, and sudemi now refuses its calls
  (409 `site_mismatch`), so a copy can no longer push its catalogue or answer orders as the live
  shop.
- When sudemi refuses this site because the shop is connected under another address, the module
  page shows it as not connected and says what to do: if this site is a staging copy or a
  restored backup, disconnect sudemi there; if the shop moved, connect it again. The support
  section says the same instead of a generic error. All 12 languages.
- `upgrade/upgrade-1.2.4.php`: nothing to migrate.

## 1.2.3

- New **Support** section on the module page (only while the shop is connected): this shop's
  tickets with sudemi support (number, subject, status, last update), a form to open a ticket
  (category, subject, message, optional sudemi order -- the full sudemi order id or the
  PrestaShop order ID of a sudemi order), each ticket's conversation, and a reply form. A reply
  reopens a closed ticket. Calls go to `/integration/v1/support/tickets`, signed with the shop's
  key like every other call; the employee's back-office language is passed so sudemi answers in
  it (en, nl, tr, de, fr, es, it, pl, ru, zh, ar, he). The module sends no e-mail itself: sudemi
  mails the shop's contact address when support answers. All 12 languages.
- `upgrade/upgrade-1.2.3.php`: nothing to migrate.

## 1.2.2

- New per-product setting on the product page (Options tab): **Right of withdrawal**. For
  products that legally fall under an exception of the EU right of withdrawal (Directive
  2011/83/EU, art. 16): sealed for hygiene reasons, made to the buyer's specifications or
  personalised, perishable, sealed audio/video/software, newspapers and magazines, inseparably
  mixed after delivery, or alcohol with a market-dependent price delivered after 30+ days. sudemi
  shows the exception to the buyer before payment. Default: none (the normal right of withdrawal
  applies). Combinations follow their product. A change re-sends the catalogue on the next
  heartbeat. Requires the PrestaShop 8.1+/9 product page.
- Stored in a new table `sudemi_product`; `upgrade/upgrade-1.2.2.php` creates it and registers
  the product-page hooks on existing installs.

## 1.2.1

- Refunds and cancellations made in the back office reach sudemi (which holds the buyer's payment).
