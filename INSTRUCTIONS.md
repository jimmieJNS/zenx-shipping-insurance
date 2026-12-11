# zenX Shipping Insurance — Instructions

Version v1.0.0 · Requires Zen Cart 2.2.0, 2.2.1 or 2.2.2 · Author: zenX

## What it does

Optional shipping insurance at checkout. The customer can add insurance to a shipped order; the premium is a percentage of the merchandise subtotal or a flat amount, with optional minimum/maximum premium and minimum order subtotal settings. It is an order-total module (`ot_insurance`).

## Requirements

Zen Cart 2.2.x only. No other plugin required. Only applies to shipped orders — pickup shipping methods can be excluded.

## Install

1. In your Zen Cart admin, go to **Modules > Plugin Manager**.
2. If the plugin is already listed, skip to step 4. Otherwise, upload the
   plugin folder (`JnsShippingInsurance`) into your store's
   `zc_plugins/` directory, keeping the version folder inside it
   (`zc_plugins/JnsShippingInsurance/v1.0.0/`).
3. In **Modules > Plugin Manager**, find the plugin in the list and click
   **Install**. The installer creates the tables and settings it needs.
4. If your admin profile does not see the new menu item, go to
   **Admin > Admins > Admin Profiles**, edit your profile, and tick the
   new page.
5. Test on a copy of your store first if you can, and take a backup
   (files + database) before installing any plugin.

## Uninstall

Go to **Modules > Plugin Manager**, select the plugin and click
**Uninstall**. Uninstalling removes the plugin's files from the store
and its admin pages. Check the plugin's own notes below for anything
it stores in the database that uninstalling does or does not remove.

## Configure

After installing the plugin, the module is installed as an order total. Its settings live in **Modules > Order Total > Shipping Insurance**:
- **Status** — enable or disable it.
- **Sort Order** — where it appears among the order totals.
- **Type** — `percent` or `flat`.
- **Percent / Flat amount** — the premium.
- **Minimum Premium** and **Maximum Premium**.
- **Minimum Order** — only offer insurance when the merchandise subtotal is at least this amount (0 = offer it on every shipped order).
- **Default Selected** — whether the insurance checkbox starts checked (default unchecked, opt-in).
- **Tax Class** — the tax class on the premium.
- **Excluded Shipping** — comma-separated shipping module codes that never offer insurance (pickup methods by default).

## How to use it

1. Enable and set the premium in **Modules > Order Total > Shipping Insurance**.
2. At checkout the customer sees the insurance checkbox with the premium and can tick or untick it.
3. The premium appears as its own line in the order totals.

Day to day: there is nothing to do per order. If you change your shipping methods, check the excluded-shipping list still matches.

## Notes and conflicts

The premium is calculated on the merchandise subtotal (before shipping and tax). Test a checkout after changing the type or percentage.
## Tested on a clean store

Test-installed Dec 11, 2026 on a fresh Zen Cart 2.2.2 store with only the demo catalog. The order-total module originally called `zen_config()`, a helper that only exists when the One-Page Checkout plugin is installed; on a stock store the whole Modules > Order Total page crashed. Fixed: the plugin now defines the same tiny helper itself when it is missing. Verified end to end: the insurance checkbox appears at checkout and charges 1% of the merchandise subtotal (for example $3.00 on a $299.99 order).

---
*zenX plugin for Zen Cart. Install on a test copy of your store first, and keep a backup.*
