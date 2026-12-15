---
cursor:
  subagentId: "bc-7a47543c-8962-5313-928a-e27e5ce04444"
---

# West Alexandria shipping + simplified checkout

**Site:** [yourgreen.shop](https://yourgreen.shop)  
**Task:** GRN-14  
**When:** 15 Dec 2026 (Africa/Cairo)  
**Status:** Live

## Checkout fields (simplified)

Visible essentials only:

| Field | Notes |
|-------|--------|
| الاسم الأول / الأخير | Required |
| الهاتف | Required |
| رقم الواتساب | Optional (pre-existing shop field) |
| البريد الإلكتروني | Required |
| العنوان | Street / area / house number |
| **المحافظة** | Includes **الإسكندرية** and **الإسكندرية - غرب** |

Hidden / removed clutter: company, country (fixed EG), apartment, city, postcode, district/منطقة text, order notes.

WC options: `woocommerce_checkout_company_field` and `address_2` set to `hidden`.

## Shipping

| محافظة | Code | Rate |
|--------|------|------|
| الإسكندرية | `EGALX` | **60 EGP** (`flat_rate:2`) |
| الإسكندرية - غرب | `EGALX_WEST` | **120 EGP** (CSF `alex_district_shipping` first enabled price) |

Implementation: remap `EGALX_WEST` → Alex zone for matching; override cost via `woocommerce_package_rates`. CSF group kept for admin price config.

## Deploy

`wp-content/themes/shoptimizer-child-theme/functions.php`

Copies:

- `/cursor/stores/bc-2ace36e9-8513-415e-8c21-d50842b50ce0/internal/grn-west-alex-functions.php`
- Repo `shipping/` on `cursor/west-alex-governorate-ux-6b06` (PR #2)

## Verification

- Checkout UI: only essential fields; المحافظة lists الإسكندرية then الإسكندرية - غرب.
- REST: `EGALX_WEST` → 120; `EGALX` → 60.

## Follow-ups

- U2: zone 76 `EG:EGALX` overlap cleanup.
- Close PR #1 if still open (superseded by #2).
