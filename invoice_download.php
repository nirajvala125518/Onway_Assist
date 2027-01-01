<?php
require 'config.php';
need('user', 'admin');

$invoiceId = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
if ($invoiceId === false || $invoiceId === null || $invoiceId < 1) {
    http_response_code(400);
    exit('A valid invoice ID is required.');
}

$sql = "SELECT i.*,u.name AS customer,u.phone AS customer_phone,u.email AS customer_email,
               m.name AS mechanic,m.phone AS mechanic_phone,r.issue AS issue
        FROM invoices i
        JOIN users u ON u.id=i.user_id
        JOIN users m ON m.id=i.mechanic_id
        JOIN requests r ON r.id=i.request_id
        WHERE i.id=?";
$types = 'i';
$params = [$invoiceId];
if ($_SESSION['role'] === 'user') {
    $sql .= ' AND i.user_id=?';
    $types .= 'i';
    $params[] = (int)$_SESSION['uid'];
}
$invoice = rows(q($sql, $types, ...$params))[0] ?? null;
if (!$invoice) {
    http_response_code(404);
    exit('Invoice not found.');
}

function pdfEscapeText($value)
{
    $text = iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', (string)$value);
    if ($text === false) {
        $text = '';
    }
    $text = preg_replace('/[^\x20-\x7E\x80-\xFF]/', ' ', $text);
    return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $text);
}

function pdfMoney($amount)
{
    return 'INR ' . number_format((float)$amount, 2);
}

$commands = [];
$text = static function ($x, $top, $value, $size = 10, $font = 'F1', $color = '0.12 0.17 0.24') use (&$commands) {
    $y = 842 - $top;
    $commands[] = "BT /$font $size Tf $color rg 1 0 0 1 $x $y Tm (" . pdfEscapeText($value) . ") Tj ET";
};
$rect = static function ($x, $top, $width, $height, $color) use (&$commands) {
    $y = 842 - $top - $height;
    $commands[] = "$color rg $x $y $width $height re f";
};

$rect(0, 0, 595, 118, '0.06 0.12 0.23');
$rect(0, 0, 7, 118, '0.96 0.61 0.04');
$text(42, 48, 'OnWay Assist', 23, 'F2', '1 1 1');
$text(43, 69, 'VEHICLE CARE - ON THE WAY', 8, 'F2', '0.81 0.86 0.92');
$text(390, 40, 'SERVICE INVOICE', 11, 'F2', '1 0.68 0.16');
$text(390, 63, 'Invoice No.  INV-' . str_pad((string)(int)$invoice['id'], 4, '0', STR_PAD_LEFT), 10, 'F2', '1 1 1');
$text(390, 84, 'Issued ' . $invoice['created_at'], 8, 'F1', '0.81 0.86 0.92');

$rect(42, 143, 247, 110, '0.96 0.97 0.99');
$rect(306, 143, 247, 110, '0.96 0.97 0.99');
$text(56, 165, 'BILLED TO', 8, 'F2', '0.72 0.42 0.02');
$text(56, 187, $invoice['customer'], 12, 'F2');
$text(56, 205, $invoice['customer_phone'] ?: 'Phone not provided', 9);
$text(56, 222, $invoice['customer_email'] ?: 'Email not provided', 9);
$text(320, 165, 'SERVICE PROVIDER', 8, 'F2', '0.72 0.42 0.02');
$text(320, 187, $invoice['mechanic'], 12, 'F2');
$text(320, 205, $invoice['mechanic_phone'] ?: 'Phone not provided', 9);
$issue = wordwrap('Repair #' . (int)$invoice['request_id'] . ' - ' . $invoice['issue'], 36, "\n", true);
$issueLines = explode("\n", $issue);
$text(320, 224, array_shift($issueLines), 8);
foreach (array_slice($issueLines, 0, 2) as $index => $line) {
    $text(320, 235 + ($index * 10), $line, 8);
}

$rect(42, 275, 511, 32, '0.06 0.12 0.23');
$text(56, 295, 'DESCRIPTION', 9, 'F2', '1 1 1');
$text(448, 295, 'AMOUNT', 9, 'F2', '1 1 1');
$rows = [
    ['Service charge', $invoice['service_charge']],
    ['Parts charge', $invoice['parts_charge']],
    ['Subtotal', (float)$invoice['service_charge'] + (float)$invoice['parts_charge']],
    ['GST (18%)', $invoice['tax']],
    ['Total payable', $invoice['total']]
];
$rowTop = 307;
foreach ($rows as $index => $row) {
    $height = $index === 4 ? 38 : 32;
    if ($index % 2 === 0 || $index === 4) {
        $rect(42, $rowTop, 511, $height, $index === 4 ? '1 0.94 0.82' : '0.96 0.97 0.99');
    }
    $font = ($index === 2 || $index === 4) ? 'F2' : 'F1';
    $size = $index === 4 ? 11 : 10;
    $text(56, $rowTop + 21, $row[0], $size, $font);
    $text(448, $rowTop + 21, pdfMoney($row[1]), $size, $font);
    $rowTop += $height;
}

if (trim((string)$invoice['notes']) !== '') {
    $text(42, 525, 'NOTES', 8, 'F2', '0.72 0.42 0.02');
    $noteLines = explode("\n", wordwrap(trim((string)$invoice['notes']), 92, "\n", true));
    foreach (array_slice($noteLines, 0, 3) as $index => $line) {
        $text(42, 545 + ($index * 15), $line, 9);
    }
}
$text(42, 790, 'Thank you for choosing OnWay Assist.', 9, 'F2', '0.39 0.45 0.53');
$text(42, 808, 'This is a computer-generated invoice.', 8, 'F1', '0.39 0.45 0.53');

$stream = implode("\n", $commands);
$objects = [
    '<< /Type /Catalog /Pages 2 0 R >>',
    '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
    '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 4 0 R /F2 5 0 R >> >> /Contents 6 0 R >>',
    '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',
    '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>',
    "<< /Length " . strlen($stream) . " >>\nstream\n$stream\nendstream"
];
$pdf = "%PDF-1.4\n";
$offsets = [0];
foreach ($objects as $index => $object) {
    $offsets[] = strlen($pdf);
    $pdf .= ($index + 1) . " 0 obj\n$object\nendobj\n";
}
$xrefOffset = strlen($pdf);
$pdf .= "xref\n0 " . (count($objects) + 1) . "\n0000000000 65535 f \n";
for ($index = 1; $index <= count($objects); $index++) {
    $pdf .= sprintf("%010d 00000 n \n", $offsets[$index]);
}
$pdf .= "trailer\n<< /Size " . (count($objects) + 1) . " /Root 1 0 R >>\nstartxref\n$xrefOffset\n%%EOF";

$filename = 'OnWay-Invoice-' . str_pad((string)(int)$invoice['id'], 4, '0', STR_PAD_LEFT) . '.pdf';
header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Content-Length: ' . strlen($pdf));
header('Cache-Control: private, no-store');
echo $pdf;
