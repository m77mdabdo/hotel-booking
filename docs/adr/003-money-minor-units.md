# ADR-003 · Money stored as integers in minor units

**Status:** accepted

## Decision
All amounts (`base_price`, `total_amount`, `payments.amount`) are `INT UNSIGNED` in the currency's minor unit (halalas for SAR, cents for USD), wrapped in the `Money` value object. Formatting happens only in views.

## Consequences
* ✅ No float rounding (`0.1 + 0.2`) in totals or refunds.
* ✅ Gateways receive exact decimal strings built from integers.
* ⚠️ Every input field converts `"450.50"` → `45050` through `Money::fromDecimal()`.
