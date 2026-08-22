# Store Panel database update

This package contains only files added or changed from the supplied `database` archive.

## Deployment

1. Take a verified database backup and deploy to staging first.
2. Use PHP 8+ with MySQL 8 or MariaDB 10.4+.
3. Set `ADMIN_EMAIL` and a unique `ADMIN_PASSWORD` of at least 12 characters before running `AdminSeeder`.
4. Run the normal Laravel migration command. The four `2026_08_22_*` migrations must run in filename order.
5. Expect all current OAuth access tokens and password-reset tokens to be invalidated once; users must sign in again.
6. Refresh cryptocurrency exchange rates from the application's trusted rate provider before enabling crypto currencies.

## What the database update resolves

- Removes hard-coded admin/demo passwords and prevents bulk demo seeding outside local/testing.
- Repairs factories so generated rows use existing stores, modules, items, orders, and users.
- Merges duplicate module types and makes module type unique.
- Backfills canonical store categories and correct module store counts.
- Creates missing store configuration, seven-day schedules, default warehouses, document sequences, chart of accounts, accounting mappings, and Store Owner RBAC records.
- Backfills retail, cost, B2B, reseller, pro-user, and Noyyamulyo prices and creates quantity-one price tiers.
- Makes warehouse stock the item stock projection and blocks cross-store inventory writes.
- Repairs amount/currency precision, the pharmacy temporary-product brand key, purchase warehouse type, campaign stock precision, and Restaurant order type extensibility.
- Adds core primary keys, tenant-scoped unique keys, foreign keys, financial checks, and composite tenant constraints.
- Reconciles duplicate alias columns used by ecommerce orders, POS sessions, and stock variants.
- Keeps journal totals/account balances and item stock synchronized through database projections.
- Repairs Restaurant settings tenancy, base menu price, completed kitchen state, and false stock-posting flags.
- Repairs partial supplier-payment FIFO allocation backfills.
- Clears cached settings, reset tokens, and revokes exposed access tokens.
- Adds correctly spelled compatibility columns while retaining legacy typo columns for the existing application.

## Application source still required

The supplied archive contains no controllers, models, services, jobs, routes, Blade templates, CSS, JavaScript, or automated tests. Database files cannot repair or verify those layers. A second patch from the full Laravel project is still required for:

- end-to-end Store Panel workflow tests for Grocery, Pharmacy, B2B, Restaurant, Ecommerce, Food, Parcel, and Courier;
- a single application-level order and purchase source-of-truth service;
- the failed loyalty-point release job and retry/idempotency behavior;
- application-level warehouse stock writes and double-entry journal posting transactions;
- encrypting secret settings at the application boundary and rotating every exposed third-party credential;
- Store Panel responsive design, navigation, empty states, validation messages, accessibility, and module-specific screens;
- module-specific setup data that cannot be safely invented, including Pharmacy products, B2B contracts, Courier branches/services, and Restaurant recipes.

Do not mark those application/UI items complete until the full Laravel source and rendered Store Panel are supplied and tested.
