# 003 Payments (done, with gaps)

**Status**: complete locally with the fake gateway; real gateways unproven.

## Stories
- As a guardian I see one invoice per child per month (sessions shown), apply a code, choose a method, pay, and come back to an honest status.
- As the system I confirm a payment only from a verified webhook or an admin confirming a transfer, never from the browser return.
- As an admin I set plan prices, assign a plan to a circle, confirm or reject transfers, refund fully or partly, and manage codes and supported seats.
- As the system I invoice active subscriptions for the next month on the 20th; payment stays manual; auto-renew exists but is off.

## Acceptance (`tests/Feature/PaymentsTest.php`, 36 tests)
Status machine (no backwards moves) · idempotent webhooks, replays are no-ops · amount mismatch refused · unknown/other-gateway ids ignored ·
double payment flagged · Stripe signature verified offline · Mollie trusted only via API state (stub) · bank transfer confirm/reject ·
refunds (partial, full, over-refund refused) · coupon rules (expiry, uses, owner, no stacking) · authorisation (payer only, child never) ·
monthly command idempotent, skips empty months · gap-free invoice numbers.
End to end in the browser with the fake gateway: paid, seat active, one subscription.

## Not verified / carried forward
Real Stripe/Mollie checkout and refund calls (spec 007) · EU VAT (owner) · PDF invoices (printable page instead) · emails/receipts (spec 005) ·
disputes/chargebacks · auto-renewal · confidential supported-seat request flow (spec 005) · MySQL concurrency.
