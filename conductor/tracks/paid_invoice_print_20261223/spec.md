# Specification: Paid Invoice Print Layout & LUNAS Watermark

## 1. Overview
Enhance the web PDF invoice generator (`generate_invoice.php`) so that invoices with a `PAID` status (`is_paid == 1`) produce a visually distinct print/PDF layout compared to `UNPAID` invoices (`is_paid == 0` or `NULL`). When an invoice is marked as `PAID`, the document title dynamically changes from **"Bukti Pembelian"** to **"Bukti Pembayaran"**, accompanied by a professional green **"LUNAS"** status badge/stamp and a subtle diagonal transparent **"LUNAS"** background watermark. `UNPAID` invoices retain a clean layout without any status badge or watermark.

## 2. Functional Requirements

### 2.1 Payment Status Detection
- In `generate_invoice.php`, determine payment status from the invoice record:
  - When generating via `GET` (`generate_invoice.php?id=<id>`), read `$invoice['is_paid']` from the database (`(int)($invoice['is_paid'] ?? 0) === 1` means `PAID`; otherwise `UNPAID`).
  - When generating via `POST` (newly created invoice), treat the invoice as `UNPAID` (`is_paid = 0`) unless explicitly set to `1`.
- Encapsulate the status-aware title, badge/stamp, and watermark HTML/CSS generation in a reusable, testable helper (e.g., `includes/invoice_print_helper.php`) used by `generate_invoice.php`.

### 2.2 Dynamic Document Title
- **UNPAID (`is_paid != 1`)**: Render `<h1 class="invoice-title">Bukti Pembelian</h1>`.
- **PAID (`is_paid == 1`)**: Render `<h1 class="invoice-title">Bukti Pembayaran</h1>`.

### 2.3 PAID Visual Indicators (Badge/Stamp + Watermark)
- **Header Status Badge/Stamp (`LUNAS`)**:
  - Displayed only when status is `PAID`.
  - Positioned cleanly in the invoice header area (below the invoice number `# ...` on the right side) so it aligns with the clean minimalist visual identity without overlapping metadata or totals.
  - Styled with a professional green accent (border & text `#1e8e3e`, subtle light-green background `#e6f4ea`, uppercase bold `LUNAS`, rounded stamp/badge border).
- **Diagonal Background Watermark (`LUNAS`)**:
  - Displayed only when status is `PAID`.
  - Rendered as a centered, diagonal (`rotate(-35deg)`), semi-transparent green watermark (`LUNAS`) placed behind invoice content (`z-index` behind `.invoice-page`) using Dompdf-compatible CSS (`position: fixed`, `rgba(30, 142, 62, 0.10)`).
  - Must not obscure or interfere with the readability of line items, amounts, or notes on single-page or multi-page PDFs.

### 2.4 UNPAID Visual Behavior
- When status is `UNPAID`, render the clean standard layout:
  - Title remains **"Bukti Pembelian"**.
  - No status badge/stamp and no background watermark are rendered.

## 3. Non-Functional Requirements
- **Dompdf Compatibility**: All CSS rules (positioning, rotation, opacity/RGBA, z-index) must render accurately in the installed `dompdf/dompdf` library on A4 portrait pages without layout shifts or overlapping text.
- **Print Fidelity**: Ensure `-webkit-print-color-adjust: exact; print-color-adjust: exact;` preserves green accents cleanly when printed or exported.
- **Code Maintainability & Testability**: Keep HTML/status helper logic modular so PHP CLI unit tests can assert exact output for `PAID` vs `UNPAID` states and verify Dompdf rendering without requiring a live HTTP session.

## 4. Acceptance Criteria
1. Generating a PDF via `generate_invoice.php?id=<id>` for an `UNPAID` invoice (`is_paid = 0` or `NULL`):
   - Displays title **"Bukti Pembelian"**.
   - Contains **no** `LUNAS` badge/stamp and **no** `LUNAS` watermark.
2. Toggling the invoice status from `UNPAID` to `PAID` (e.g., via `view_invoice.php` / `toggle_invoice_status.php`) and downloading via `generate_invoice.php?id=<id>`:
   - Displays title **"Bukti Pembayaran"**.
   - Displays a professional green **"LUNAS"** badge/stamp in the header area.
   - Displays a subtle, diagonal, semi-transparent green **"LUNAS"** watermark behind the invoice content.
3. Toggling the invoice back from `PAID` to `UNPAID` and regenerating PDF reverts to **"Bukti Pembelian"** with no badge or watermark.
4. Generated PDF renders cleanly via Dompdf with readable text, proper alignment, and no PHP warnings/errors.

## 5. Out of Scope
- Updating the REST API PDF template in `api/controllers/InvoiceController.php`.
- Modifying the live form preview headings in `new_invoice.php` or `update_invoice.php`.
- Adding a `"BELUM LUNAS"` badge or watermark for `UNPAID` invoices.
- Changing database schema (uses the existing `invoices.is_paid` column).
