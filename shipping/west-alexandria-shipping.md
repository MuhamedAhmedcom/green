---
cursor:
  subagentId: "bc-7a47543c-8962-5313-928a-e27e5ce04444"
---

# West Alexandria shipping (governorate UX)

**Site:** [yourgreen.shop](https://yourgreen.shop)  
**Task:** GRN-14  
**When:** 15 Dec 2026 (Africa/Cairo)  
**Status:** Live — checkout uses governorate options; optional منطقة text field removed

## Current product UX

Governorate (state) dropdown offers:

| Option | Code | Shipping |
|--------|------|----------|
| **الإسكندرية** | `EGALX` | Normal Alex flat rate **60 EGP** (`flat_rate:2`) |
| **الإسكندرية - غرب** | `EGALX_WEST` | CSF west price **120 EGP** (first enabled `alex_district_shipping` row) |

- The earlier optional **منطقة** text field is **removed/hidden** (was confusing next to المدينة / المنطقة).
- Other governorates unchanged.
- Zone **76** still unused as source of truth (U2 follow-up).

## How it works

1. `woocommerce_states` adds `EGALX_WEST` → «الإسكندرية - غرب» immediately after `EGALX`.
2. `woocommerce_cart_shipping_packages` remaps package destination `EGALX_WEST` → `EGALX` so zone 2 still matches, and sets package flag `grn_west_alex`.
3. `woocommerce_package_rates` sees that flag and sets Alexandria `flat_rate` cost to `grn_west_alex_get_west_price()` (CSF).
4. Order address still stores `EGALX_WEST` when the customer chose west.

## CSF admin (price config preserved)

Option key: `_prowpsite_options['alex_district_shipping']`  
Seed rows (enabled @ 120): العامريه، العجمى، الورديان.

Runtime uses the **first enabled row’s price** as the flat west rate (still 120 with current seed). District names in the group are admin reference only; checkout no longer matches free-text منطقة.

CSF section still registered from the child theme (`CSF::createSection( '_prowpsite_options', … )`) because privileged Codestar plugin file tools remain off.

## Deploy location

`wp-content/themes/shoptimizer-child-theme/functions.php` (String Locator)

Store copies:

- `/cursor/stores/bc-2ace36e9-8513-415e-8c21-d50842b50ce0/internal/grn-west-alex-functions.php`
- Repo follow-up: `shipping/` on branch `cursor/west-alex-governorate-ux-6b06`

## Verification (15 Dec 2026)

Admin REST `GET /wp-json/grn/v1/west-alex-shipping?state=…`:

| State | `flat_rate:2` cost |
|-------|--------------------|
| `EGALX_WEST` | **120** |
| `EGALX` | **60** |

Countries API lists `EGALX_WEST` / «الإسكندرية - غرب» directly after الإسكندرية.

## History

- **v1:** منطقة text field + district name match → 120 (worked in calc; UX rejected on checkout).
- **v2 (this):** governorate dropdown الإسكندرية vs الإسكندرية - غرب; text field removed.

## Follow-ups

- **U2:** Remove overlapping `EG:EGALX` from zone 76 when owners confirm.
- Confirm CSF panel section visibility under `prowpsite_panel` in wp-admin.
- If a third-party city/المنطقة plugin still shows a redundant Alexandria-only dropdown, that is outside this override (report separately if still confusing).
