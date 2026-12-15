# zenX Shipping Insurance (v1.0.0)

Optional shipping insurance at checkout as an order-total module (`ot_insurance`, the standard Zen Cart order-total naming). The customer can add insurance to a shipped order; the premium is a percentage of the merchandise subtotal or a flat amount, with optional minimum/maximum premium, minimum order subtotal, tax class, pre-select, and excluded shipping modules (default excludes `storepickup` only).

Requirements: Zen Cart 2.2.0–2.2.2, PHP 8.x. Encapsulated plugin — no core files are edited.

## Install

1. Back up your store files and database.
2. Unzip the package and copy the `JnsShippingInsurance` folder into your store so the plugin files sit at exactly `zc_plugins/JnsShippingInsurance/v1.0.0/` (i.e. `zc_plugins/JnsShippingInsurance/v1.0.0/manifest.php` must exist). Do not copy the `admin/` or `catalog/` folders into your store root — encapsulated plugins load from `zc_plugins/` only.
3. In Zen Cart admin go to **Modules > Plugin Manager**, find **zenX Shipping Insurance** (v1.0.0), and click **Install**, then make sure it shows as enabled/installed.
4. Grant the plugin's admin page (if any) to other admin profiles under Admin Access if needed; the superuser profile is granted automatically.

## Configure

Modules > Order Total > Shipping Insurance. Keys: `MODULE_ORDER_TOTAL_SHIPPING_INSURANCE_STATUS` (default true), `_SORT_ORDER` (295), `_TYPE` (percent), `_PERCENT` (1.00), `_FLAT` (4.95), `_MIN_PREMIUM`, `_MAX_PREMIUM`, `_MIN_ORDER` (0 = no limit), `_DEFAULT_SELECTED` (false), `_TAX_CLASS` (0), `_EXCLUDED_SHIPPING` (`storepickup`). Installing also adds `ot_insurance.php` to `MODULE_ORDER_TOTAL_INSTALLED` (before `ot_tax.php`); uninstalling removes it. You are responsible for actually insuring parcels with your carrier — this module only charges the premium.

## Upgrade

1. Back up files and database.
2. Copy the new version folder alongside the old one (`zc_plugins/JnsShippingInsurance/<new-version>/`), then in **Modules > Plugin Manager** install/upgrade to the new version. Do not uninstall first — uninstalling removes settings (see below).
3. After Plugin Manager shows the new version installed, the old version folder may be deleted.
4. Reinstalling this same version (v1.0.0): replace the files in `zc_plugins/JnsShippingInsurance/v1.0.0/` and re-run Install in Plugin Manager if prompted; existing data and settings are preserved (installers are idempotent and never overwrite existing configuration values).

## Uninstall

In **Modules > Plugin Manager**, click **Uninstall** for zenX Shipping Insurance, then optionally delete the `zc_plugins/JnsShippingInsurance/v1.0.0/` folder. No core files were edited, so nothing else needs reverting.

### Data retained on uninstall

No plugin tables. Past orders keep their insurance order-total lines in core order tables. All `MODULE_ORDER_TOTAL_SHIPPING_INSURANCE_*` keys are removed and `ot_insurance.php` is removed from `MODULE_ORDER_TOTAL_INSTALLED`.

## Purge (delete retained data permanently)

Only do this after uninstalling, with a fresh database backup. In the SQL below replace `<DB_PREFIX>` with your store's table prefix from `includes/configure.php` (`DB_PREFIX`, often empty — then just remove the placeholder).

```sql
-- Nothing to drop. If keys remain after a manual removal:
DELETE FROM `<DB_PREFIX>configuration` WHERE configuration_key LIKE 'MODULE_ORDER_TOTAL_SHIPPING_INSURANCE_%';
-- and remove 'ot_insurance.php;' from MODULE_ORDER_TOTAL_INSTALLED in Configuration.
```

Also remove any leftover admin-page rows if present: `DELETE FROM `<DB_PREFIX>admin_pages` WHERE page_key LIKE 'toolsJns%';` — only for this plugin's page key, and only if you are sure no other zenX plugin uses it.

## External services

None. No insurer API, rating service, or network call; the premium is calculated locally.

## Notes

Works with any shipping modules; add their codes (no spaces) to Excluded Shipping Modules for pickup/free methods you do not want insured.

## License

GPL-2.0 — see LICENSE.
