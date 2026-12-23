<?php
/**
 * Invoice Print Layout Helper
 *
 * Provides payment status detection and Dompdf-compatible HTML/CSS builders
 * for differentiating UNPAID ("Bukti Pembelian") and PAID ("Bukti Pembayaran"
 * with green LUNAS badge and diagonal background watermark) invoice outputs.
 */

/**
 * Determine whether an invoice record is marked as PAID.
 *
 * @param array<string, mixed> $invoiceData Invoice data array from DB or POST payload.
 * @return bool True when is_paid evaluates to 1, false otherwise.
 */
function isInvoicePaid(array $invoiceData): bool
{
    if (!array_key_exists('is_paid', $invoiceData) || $invoiceData['is_paid'] === null) {
        return false;
    }

    return (int) $invoiceData['is_paid'] === 1;
}

/**
 * Render the diagonal background watermark HTML when the invoice is PAID.
 *
 * @param bool $isPaid Whether the invoice is paid.
 * @return string Watermark HTML markup, or empty string for UNPAID invoices.
 */
function renderPaidWatermarkHtml(bool $isPaid): string
{
    if (!$isPaid) {
        return '';
    }

    return '<div class="paid-watermark" aria-hidden="true">LUNAS</div>';
}

/**
 * Render the header status badge/stamp HTML when the invoice is PAID.
 *
 * @param bool $isPaid Whether the invoice is paid.
 * @return string Badge HTML markup, or empty string for UNPAID invoices.
 */
function renderPaidBadgeHtml(bool $isPaid): string
{
    if (!$isPaid) {
        return '';
    }

    return '<div class="paid-status-wrap"><span class="paid-status-badge">LUNAS</span></div>';
}

/**
 * Resolve all status-dependent print metadata for an invoice.
 *
 * @param array<string, mixed> $invoiceData Invoice data array.
 * @return array{is_paid: bool, title: string, watermark_html: string, badge_html: string}
 */
function getInvoicePrintMetadata(array $invoiceData): array
{
    $isPaid = isInvoicePaid($invoiceData);

    return [
        'is_paid' => $isPaid,
        'title' => $isPaid ? 'Bukti Pembayaran' : 'Bukti Pembelian',
        'watermark_html' => renderPaidWatermarkHtml($isPaid),
        'badge_html' => renderPaidBadgeHtml($isPaid),
    ];
}

/**
 * Return Dompdf-compatible CSS styles for the PAID watermark and LUNAS badge.
 *
 * @return string CSS ruleset block.
 */
function getPaidPrintStyles(): string
{
    return <<<CSS
.invoice-page { position: relative; z-index: 1; }
.paid-watermark {
    position: fixed;
    top: 38%;
    left: 0;
    width: 100%;
    text-align: center;
    transform: rotate(-35deg);
    font-size: 96px;
    font-weight: 700;
    letter-spacing: 16px;
    text-transform: uppercase;
    color: rgba(30, 142, 62, 0.10);
    z-index: -1000;
    pointer-events: none;
}
.paid-status-wrap { margin-top: 10px; }
.paid-status-badge {
    display: inline-block;
    padding: 4px 14px;
    border: 2px solid #1e8e3e;
    border-radius: 6px;
    background: #e6f4ea;
    color: #1e8e3e;
    font-size: 13px;
    font-weight: 700;
    letter-spacing: 0.18em;
    text-transform: uppercase;
    line-height: 1.2;
}
CSS;
}
