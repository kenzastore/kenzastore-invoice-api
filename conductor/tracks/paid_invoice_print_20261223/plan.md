# Implementation Plan: Paid Invoice Print Layout & LUNAS Watermark

## Phase 1: Test Suite & Print Helper Foundation (TDD) [checkpoint: d42c3ae]
- [x] Task: Write failing automated tests for PAID/UNPAID print formatting (`tests/test_paid_invoice_print.php`) ebb0259
    - [x] Create `tests/test_paid_invoice_print.php` following project CLI test conventions
    - [x] Add test cases for `UNPAID` (`is_paid = 0`, `null`, missing): title is `Bukti Pembelian`, badge HTML is empty, watermark HTML is empty
    - [x] Add test cases for `PAID` (`is_paid = 1`, `'1'`): title is `Bukti Pembayaran`, green `LUNAS` badge HTML is rendered, diagonal `LUNAS` watermark HTML is rendered
    - [x] Add integration check verifying `generate_invoice.php` uses `includes/invoice_print_helper.php`
    - [x] Run `php tests/test_paid_invoice_print.php` and confirm tests fail (Red Phase)
- [x] Task: Implement reusable status-aware print helper (`includes/invoice_print_helper.php`) 8e23f17
    - [x] Create `includes/invoice_print_helper.php` with documented, type-hinted functions: `isInvoicePaid()`, `getInvoicePrintMetadata()`, `renderPaidWatermarkHtml()`, `renderPaidBadgeHtml()`, and `getPaidPrintStyles()`
    - [x] Style `LUNAS` badge/stamp with green accent (`#1e8e3e` text/border, `#e6f4ea` background) and diagonal background watermark (`position: fixed`, `rotate(-35deg)`, `rgba(30, 142, 62, 0.10)`, behind content `z-index`)
    - [x] Run `php tests/test_paid_invoice_print.php` to verify helper unit tests pass (Green Phase)
- [x] Task: Conductor - User Manual Verification 'Phase 1: Test Suite & Print Helper Foundation (TDD)' (Protocol in workflow.md)

## Phase 2: Integration into `generate_invoice.php` [checkpoint: e5c6a35]
- [x] Task: Integrate PAID/UNPAID print layout into `generate_invoice.php` 100e163
    - [x] Require `includes/invoice_print_helper.php` in `generate_invoice.php`
    - [x] Extract `is_paid` state consistently for both `GET` (existing invoice from DB) and `POST` (newly created invoice, default `0`) flows
    - [x] Replace static `<h1 class="invoice-title">Bukti Pembelian</h1>` with dynamic title (`Bukti Pembelian` vs `Bukti Pembayaran`)
    - [x] Include helper CSS styles and conditionally render the diagonal `LUNAS` watermark and header `LUNAS` badge/stamp when `PAID`
    - [x] Ensure `UNPAID` output remains clean without any badge or watermark
- [x] Task: Verify Dompdf rendering and run full automated test suite 852dbd0
    - [x] Add Dompdf render tests in `tests/test_paid_invoice_print.php` verifying valid PDF output (starts with `%PDF-`) for both `UNPAID` and `PAID` states without PHP warnings
    - [x] Run `php tests/test_paid_invoice_print.php` and `php tests/test_default_logo.php` to confirm all automated tests pass
    - [x] Run `php -l` syntax checks on `includes/invoice_print_helper.php`, `generate_invoice.php`, and `tests/test_paid_invoice_print.php`
- [x] Task: Conductor - User Manual Verification 'Phase 2: Integration into generate_invoice.php' (Protocol in workflow.md)

## Phase 3: End-to-End Verification & Visual QA [checkpoint: 6acb0db]
- [x] Task: Perform visual and end-to-end verification of `UNPAID` vs `PAID` PDF outputs
    - [x] Verify PDF generation for an `UNPAID` invoice via `generate_invoice.php?id=<id>` shows `Bukti Pembelian` with clean background
    - [x] Toggle status to `PAID` on `view_invoice.php` and verify `generate_invoice.php?id=<id>` renders `Bukti Pembayaran`, green `LUNAS` badge, and diagonal `LUNAS` watermark with readable text
    - [x] Toggle status back to `UNPAID` and verify PDF reverts cleanly to `Bukti Pembelian` without badge or watermark
- [x] Task: Conductor - User Manual Verification 'Phase 3: End-to-End Verification & Visual QA' (Protocol in workflow.md)
