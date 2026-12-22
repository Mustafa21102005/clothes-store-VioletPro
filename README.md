# Clothes Store

An online clothing store (menswear) built as an internship project. Customers can browse products, save favorites, fill a cart, check out with cash on delivery or by card, track their orders, earn reward coupons and leave reviews. The store owner manages everything from an admin area: products, orders, customers, coupons, reviews and the texts shown on the site.

Prices are shown in USD. The store's time zone is `Asia/Riyadh`.

---

## Tech stack

| Part                 | What was used                                                                                       |
| -------------------- | --------------------------------------------------------------------------------------------------- |
| Backend              | Laravel 13 (PHP), MySQL                                                                             |
| Front end            | Vue 3.5 + TypeScript, Inertia 3 (no separate API)                                                   |
| Starter kit          | Laravel Vue starter kit (login, registration, email verification, two-factor, settings via Fortify) |
| Styling              | Tailwind CSS v4, shadcn-vue (reka-ui), `@lucide/vue` icons                                          |
| Routes in TypeScript | Laravel Wayfinder (generated files under `resources/js/actions` and `resources/js/routes`)          |
| Payments             | Stripe Checkout (hosted page) + webhook, test mode                                                  |
| Tests                | Pest                                                                                                |
| Package managers     | Composer, pnpm                                                                                      |
| Local environment    | Windows + Laragon (`http://clothes-store.test`)                                                     |

The theme is "Burgundy & Cream", in light and dark mode (colors are variables in `resources/css/app.css`).

---

## What the store does

### Customers

- **Home page:** promo banner (admin-chosen), hero, perks strip, best sellers, rewards program, products on sale (biggest discount first), one section per category, "Our history" timeline that appears step by step while scrolling, scrollable customer testimonials, footer with contact details.
- **Products:** category pages, collapsible filters (category, fabric, fit, season, occasion, color, size, price, on sale), sorting, pagination, and a search modal (Ctrl + K).
- **Product page:** several photos per color, color and size pickers, stock messages, a size guide drawer, related products and reviews.
- **Cart:** works for guests (stored on the server, linked to the browser session) and is merged into the customer's own cart on login. Maximum 10 per item, and never more than the stock.
- **Wishlist and addresses:** one address per category (Home, Work, or the customer's own), up to 10 per customer. The same address can't be saved under two categories. The address form can fill itself from the browser's location (needs HTTPS).
- **Checkout:** cash on delivery or card (Stripe's hosted page), coupon codes, free shipping from $75, otherwise a flat $5.
- **Orders:** timeline of the order's status, cancelling while the order is still pending, and email updates at every step.
- **Coupons:** reward coupons earned after a delivered order (by order size), gifts sent by the admin, and public promo codes. Customers see theirs on "My coupons".
- **Reviews:** product reviews and an overall experience review, only after a delivered order. Good experience reviews (4 stars or more, with text) feed the home page testimonials.
- **Emails:** order confirmation, status changes, coupon emails and an abandoned-cart reminder (one email per abandonment, with an unsubscribe link).

### Admin (`/admin`, other users get a 404)

- Dashboard (sales, pending orders, low stock, top sellers).
- Orders: tabs by status, search (name, email, phone or order number like `ORD-12`), date filters, status buttons with a note for the customer.
- Customers: list with search, sorting and totals, and a page for each customer with their orders, addresses and coupons.
- Products: full editor (details, prices, attributes, searchable category, colors, photos, sizes and stock), best-seller and visibility switches.
- Categories, attributes (fabric, fit, occasion), seasons (which season's products are shown).
- Coupons: send a gift coupon (with an optional custom code), create public promo codes, choose which promo is shown in the home page banner, edit the reward tiers.
- Reviews and testimonials moderation.
- **Settings:** footer contact details and the "Our history" section (title, text, photo, milestones).

---

## Important business rules

- Order statuses: `pending` → `processing` → `shipped` → `delivered`. Cancelling is allowed from pending or processing, and customers can cancel only while pending.
- Stock goes down when the order is placed (inside a transaction that locks the cart and the variants, so a double click can't place two orders) and comes back when it is cancelled. Prices always come from the database, never from the browser.
- Shipping is free when the subtotal (before any discount) is **$75 or more**, otherwise $5. Both amounts are in `config/store.php`.
- Cancelling an order gives its coupon back. A cancelled paid card order is refunded through Stripe. If the refund fails, the order stays marked "Paid" on purpose, which is the signal to refund it by hand in the Stripe Dashboard.
- Cash on delivery orders are marked as paid when they are delivered. Card orders are marked as paid by the Stripe webhook, never by the customer returning to the site.
- Unpaid card orders are cancelled automatically when their Stripe payment page expires (about 30 minutes), which returns the stock.
- If Stripe can't be reached at checkout, the order is cancelled, the items go back in the cart and the applied coupon stays applied.
- Reward coupons are issued when an order is delivered, based on its subtotal after discount (tiers are editable in the admin).
- Products are visible only when they are active and not hidden by the season rule. The cart refuses hidden and out-of-season products too.
- A product always starts hidden. It can go live only after it has a color with a size, and it can be a best seller only after it has a photo. A best seller can't lose its last photo.

---

## Getting started

### Requirements

- PHP (the version required by Laravel 13, see `composer.json`) and Composer
- Node.js and pnpm
- MySQL (Laragon includes it)
- Optional: Mailpit (to read the emails the site sends), Stripe CLI (for card payments)

### Installation

```bash
git clone https://github.com/Mustafa21102005/clothes-store-VioletPro.git clothes-store
cd clothes-store

composer install
pnpm install

cp .env.example .env
php artisan key:generate
```

Create an empty MySQL database named `clothes_store`, then set the database values in `.env`:

```dotenv
APP_URL=http://clothes-store.test
DB_CONNECTION=mysql
DB_DATABASE=clothes_store
DB_USERNAME=root
DB_PASSWORD=
```

`APP_URL` matters: links inside queued emails are built from it.

```bash
php artisan migrate --seed      # builds the tables and the demo catalog (23 products, categories, tiers...)
php artisan storage:link        # makes uploaded photos reachable
composer run dev                # web server + queue worker + Vite, all in one
```

Register an account on the site, then make it an admin:

```bash
php artisan admin:make you@email.com
```

### Mail (local)

The default `.env` sends mail to `127.0.0.1:1025`, which is where Mailpit listens (web page on port 8025). Without Mailpit, set `MAIL_MAILER=log` and the emails are written to `storage/logs/laravel.log`.

### Card payments (Stripe, test mode)

1. Create a free Stripe account and stay in test mode.
2. Add the keys to `.env`:

    ```dotenv
    STRIPE_SECRET_KEY=sk_test_...
    STRIPE_WEBHOOK_SECRET=whsec_...
    ```

3. Keep this running in its own terminal while testing (the webhook is how an order becomes "Paid"):

    ```bash
    stripe listen --events checkout.session.completed --events checkout.session.expired --forward-to http://clothes-store.test/stripe/webhook
    ```

    If your CLI version rejects `--events`, use `--all-snapshot` instead. It prints the `whsec_...` value for `.env`.

4. Pay with the test card `4242 4242 4242 4242`, any future date, any CVC. `4000 0000 0000 0002` is declined.

Never commit real keys. `.env` must stay out of git.

### Settings in `config/store.php`

| Setting                          | Default | Meaning                                                                                   |
| -------------------------------- | ------- | ----------------------------------------------------------------------------------------- |
| `shipping.flat_rate`             | 5.00    | Shipping price below the free threshold                                                   |
| `shipping.free_over`             | 75.00   | Subtotal at or above which shipping is free                                               |
| `coupons.valid_days`             | 120     | How long a reward coupon works after it is issued                                         |
| `abandoned_cart.after_hours`     | 24      | How long a cart sits untouched before a reminder (`ABANDONED_CART_AFTER_HOURS` in `.env`) |
| `abandoned_cart.max_age_days`    | 30      | Carts untouched for longer than this get no reminder                                      |
| `abandoned_cart.guest_cart_days` | 30      | `carts:prune` deletes guest carts older than this                                         |
| `abandoned_cart.user_cart_days`  | 90      | `carts:prune` deletes customer carts older than this                                      |

### Scheduled jobs

The scheduler runs two commands (see `routes/console.php`):

- `carts:remind`: every hour between 9 AM and 9 PM store time, emails customers who left items in their cart (once per abandonment).
- `carts:prune`: every night, deletes carts nobody can use any more.

Locally, run `php artisan schedule:work` in a terminal, or call the commands by hand.

---

## Useful commands

| Command                                      | What it does                                                                            |
| -------------------------------------------- | --------------------------------------------------------------------------------------- |
| `composer run dev`                           | Server, queue worker and Vite together                                                  |
| `php artisan admin:make email`               | Makes a user an admin                                                                   |
| `php artisan orders:status ID shipped`       | Changes an order's status from the terminal                                             |
| `php artisan coupons:send`                   | Sends coupons by email                                                                  |
| `php artisan carts:remind --dry`             | Shows who would get a cart reminder, sends nothing                                      |
| `php artisan carts:prune --dry`              | Shows how many old carts would be deleted                                               |
| `php artisan wayfinder:generate --with-form` | Regenerates the TypeScript route files (run it after adding routes or controllers)      |
| `php artisan test`                           | Runs the test suite                                                                     |
| `pnpm build`                                 | Builds the front end (the tests don't check the Vue code, so run this before deploying) |

---

## Where things are

- Store controllers: `app/Http/Controllers`. Admin controllers: `app/Http/Controllers/Admin`. Admin routes: `routes/admin.php`.
- Business logic lives in `app/Actions` (`PlaceOrder`, `ChangeOrderStatus`, `ResolveCoupon`, `IssueCoupon`, `GrantOrderReward`, `CreateStripeCheckoutSession`) and `app/Support` (`CartManager`, presenters, `Pricing`, `Sizes`).
- The guest cart is merged on login by the `MergeGuestCart` listener (`app/Listeners`), which must stay registered for the `Login` event.
- Emails: `app/Mail` and `resources/views/mail`. The email colors are in `resources/views/vendor/mail/html/themes/default.css`.
- Front end: `resources/js/pages` (store pages and `admin/...`), `components/store`, `components/admin`, `layouts`, `types/store.ts` and `types/admin.ts`.
- Settings editable by the admin (footer contact, Our history) are stored in the `site_settings` table.
- Toasts: controllers call `Inertia::flash('toast', ['type' => ..., 'message' => ...])`.

---

## Tests

Tests use Pest and a **separate MySQL database**, `clothes_store_testing_db`, set in `phpunit.xml`. The tests wipe that database on every run, so never point them at the real one.

```bash
php artisan test
php artisan test --filter="Stripe"     # a single group
```

Test helpers (a customer, a buyable variant, a cart, an order, a coupon, signed Stripe events) are in `tests/Support/Store.php`.

What is covered:

- **Orders and checkout:** placing an order (stock, prices from the database, rollback on failure), shipping prices, coupons, the checkout page and controller (cash on delivery, card, Stripe failure, someone else's address), order status rules and changes (restock, coupons, emails, rewards, cancelling).
- **Payments:** the Stripe webhook, refunds on cancelling, closing an unpaid payment page. Stripe is always faked, so no keys or network are needed.
- **Cart:** limits, stock, hidden products, guest carts, merging on login, the cart buttons and their ownership checks.
- **Catalog:** the season rule, filters, sorting, search results, and the home page sections (best sellers, sale, categories, promo banner, testimonials).
- **Customer account:** addresses, reviews, testimonials, wishlist, cancelling orders.
- **Admin:** access to every admin route, products (flags, colors, photos, sizes), categories, attributes, seasons, coupons and reward tiers, the Customers and Settings pages, and the dashboard.
- **Commands and emails:** cart reminders and cleanup, email rendering, and a smoke test of the store pages.

---

## Credits

Built as an internship project, following the requirements given by the supervising teacher (home page, products, product page with size guide, cart, checkout with Stripe and cash on delivery, addresses, variants, wishlist, order tracking, coupons, ratings, and admin control of best sellers and seasons).

## License

This project is open-sourced under the [MIT License](LICENSE).

## Author

**Mustafa Azmi Khalil** — © 2026
