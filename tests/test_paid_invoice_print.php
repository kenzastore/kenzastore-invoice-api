<?php
/**
 * Test Suite for Paid Invoice Print Layout & LUNAS Watermark
 *
 * Usage:
 *   php tests/test_paid_invoice_print.php         # Run all tests (unit + integration)
 *   php tests/test_paid_invoice_print.php --unit  # Run helper unit tests only
 */

$unitOnly = in_array('--unit', $argv ?? [], true);

$allPassed = true;
$testCount = 0;
$passedCount = 0;

function assertCondition(string $name, bool $condition, string $message = ''): void
{
    global $allPassed, $testCount, $passedCount;
    $testCount++;
    if ($condition) {
        $passedCount++;
        echo "[PASS] {$name}\n";
    } else {
        $allPassed = false;
        echo "[FAIL] {$name}" . ($message !== '' ? " - {$message}" : "") . "\n";
    }
}

echo "=== Running Paid Invoice Print Layout Tests ===\n\n";

$helperPath = dirname(__DIR__) . '/includes/invoice_print_helper.php';
$helperExists = is_file($helperPath);

assertCondition(
    'Helper file includes/invoice_print_helper.php exists',
    $helperExists,
    'Expected includes/invoice_print_helper.php to exist'
);

if ($helperExists) {
    require_once $helperPath;
}

$functionsExist = function_exists('isInvoicePaid')
    && function_exists('getInvoicePrintMetadata')
    && function_exists('renderPaidWatermarkHtml')
    && function_exists('renderPaidBadgeHtml')
    && function_exists('getPaidPrintStyles');

assertCondition(
    'Helper defines required print formatting functions',
    $functionsExist,
    'Expected isInvoicePaid, getInvoicePrintMetadata, renderPaidWatermarkHtml, renderPaidBadgeHtml, getPaidPrintStyles'
);

if ($functionsExist) {
    // --- UNPAID Status Cases ---
    assertCondition(
        'UNPAID: isInvoicePaid returns false for is_paid = 0',
        isInvoicePaid(['is_paid' => 0]) === false
    );

    assertCondition(
        'UNPAID: isInvoicePaid returns false for is_paid = null',
        isInvoicePaid(['is_paid' => null]) === false
    );

    assertCondition(
        'UNPAID: isInvoicePaid returns false when is_paid key is missing',
        isInvoicePaid([]) === false
    );

    $unpaidMeta = getInvoicePrintMetadata(['is_paid' => 0]);
    assertCondition(
        'UNPAID: document title is "Bukti Pembelian"',
        ($unpaidMeta['title'] ?? '') === 'Bukti Pembelian',
        'Got: ' . var_export($unpaidMeta['title'] ?? null, true)
    );

    assertCondition(
        'UNPAID: watermark HTML is empty',
        ($unpaidMeta['watermark_html'] ?? null) === '',
        'Expected empty watermark HTML for UNPAID invoice'
    );

    assertCondition(
        'UNPAID: status badge HTML is empty',
        ($unpaidMeta['badge_html'] ?? null) === '',
        'Expected empty badge HTML for UNPAID invoice'
    );

    // --- PAID Status Cases ---
    assertCondition(
        'PAID: isInvoicePaid returns true for is_paid = 1',
        isInvoicePaid(['is_paid' => 1]) === true
    );

    assertCondition(
        'PAID: isInvoicePaid returns true for is_paid = "1"',
        isInvoicePaid(['is_paid' => '1']) === true
    );

    $paidMeta = getInvoicePrintMetadata(['is_paid' => 1]);
    assertCondition(
        'PAID: document title changes to "Bukti Pembayaran"',
        ($paidMeta['title'] ?? '') === 'Bukti Pembayaran',
        'Got: ' . var_export($paidMeta['title'] ?? null, true)
    );

    assertCondition(
        'PAID: watermark HTML renders LUNAS watermark element',
        strpos($paidMeta['watermark_html'] ?? '', 'paid-watermark') !== false
            && strpos($paidMeta['watermark_html'] ?? '', 'LUNAS') !== false,
        'Expected paid-watermark container with LUNAS text'
    );

    assertCondition(
        'PAID: status badge HTML renders LUNAS badge element',
        strpos($paidMeta['badge_html'] ?? '', 'paid-status-badge') !== false
            && strpos($paidMeta['badge_html'] ?? '', 'LUNAS') !== false,
        'Expected paid-status-badge element with LUNAS text'
    );

    // --- CSS Styles Assertions ---
    $styles = getPaidPrintStyles();
    assertCondition(
        'Print styles define diagonal LUNAS watermark CSS (.paid-watermark)',
        strpos($styles, '.paid-watermark') !== false
            && strpos($styles, 'position: fixed') !== false
            && strpos($styles, 'rotate(-35deg)') !== false
            && strpos($styles, 'rgba(30, 142, 62') !== false,
        'Missing expected Dompdf-compatible watermark CSS rules'
    );

    assertCondition(
        'Print styles define green LUNAS badge CSS (.paid-status-badge)',
        strpos($styles, '.paid-status-badge') !== false
            && strpos($styles, '#1e8e3e') !== false
            && strpos($styles, '#e6f4ea') !== false,
        'Missing expected green accent badge CSS rules'
    );
} else {
    // Record pending assertions as failures in Red Phase
    assertCondition('UNPAID metadata assertions (blocked: helper missing)', false);
    assertCondition('PAID metadata assertions (blocked: helper missing)', false);
    assertCondition('Print CSS style assertions (blocked: helper missing)', false);
}

// --- Integration Check with generate_invoice.php ---
if (!$unitOnly) {
    $generateInvoicePath = dirname(__DIR__) . '/generate_invoice.php';
    $generateInvoiceContent = is_file($generateInvoicePath) ? (string) file_get_contents($generateInvoicePath) : '';

    assertCondition(
        'generate_invoice.php requires includes/invoice_print_helper.php',
        strpos($generateInvoiceContent, 'invoice_print_helper.php') !== false,
        'generate_invoice.php does not include invoice_print_helper.php yet'
    );

    assertCondition(
        'generate_invoice.php uses dynamic invoice title instead of hardcoded "Bukti Pembelian"',
        strpos($generateInvoiceContent, '<h1 class="invoice-title">Bukti Pembelian</h1>') === false,
        'generate_invoice.php still hardcodes static "Bukti Pembelian" heading'
    );
}

echo "\nSummary: {$passedCount}/{$testCount} tests passed.\n";

exit($allPassed ? 0 : 1);
