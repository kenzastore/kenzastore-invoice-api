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

    // --- Dompdf Rendering Assertions ---
    $autoloadPath = dirname(__DIR__) . '/vendor/autoload.php';
    if ($functionsExist && is_file($autoloadPath)) {
        require_once $autoloadPath;

        $renderSamplePdf = static function (array $invoiceData): string {
            $meta = getInvoicePrintMetadata($invoiceData);
            $title = htmlspecialchars($meta['title'], ENT_QUOTES, 'UTF-8');
            $styles = getPaidPrintStyles();
            $watermark = $meta['watermark_html'];
            $badge = $meta['badge_html'];

            $html = <<<HTML
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<style>
@page { size: A4; margin: 18mm 14mm 20mm 14mm; }
body { margin:0; font-family: Helvetica, Arial, sans-serif; color:#202124; font-size:12.5px; }
.invoice-page { max-width:760px; margin:0 auto; }
.invoice-title { margin:0; font-size:28px; font-weight:600; }
{$styles}
</style>
</head>
<body>
{$watermark}
<div class="invoice-page">
  <h1 class="invoice-title">{$title}</h1>
  <p># INV-TEST-001</p>
  {$badge}
  <p>Total Keseluruhan: IDR 1,000,000.00</p>
</div>
</body>
</html>
HTML;

            $options = new \Dompdf\Options();
            $options->set('defaultFont', 'Helvetica');
            $dompdf = new \Dompdf\Dompdf($options);
            $dompdf->loadHtml($html);
            $dompdf->setPaper('A4', 'portrait');
            $dompdf->render();
            return (string) $dompdf->output();
        };

        $unpaidPdf = $renderSamplePdf(['is_paid' => 0]);
        $paidPdf = $renderSamplePdf(['is_paid' => 1]);

        assertCondition(
            'Dompdf renders valid PDF binary for UNPAID invoice',
            strncmp($unpaidPdf, '%PDF-', 5) === 0 && strlen($unpaidPdf) > 500,
            'Expected valid PDF output starting with %PDF-'
        );

        assertCondition(
            'Dompdf renders valid PDF binary for PAID invoice with LUNAS badge and watermark',
            strncmp($paidPdf, '%PDF-', 5) === 0 && strlen($paidPdf) > 500,
            'Expected valid PDF output starting with %PDF-'
        );

        assertCondition(
            'Dompdf PAID PDF output differs from UNPAID PDF output',
            $paidPdf !== $unpaidPdf,
            'Expected PAID and UNPAID PDF binaries to differ'
        );
    }
}

echo "\nSummary: {$passedCount}/{$testCount} tests passed.\n";

exit($allPassed ? 0 : 1);
