<?php
require 'config.php';
need('user', 'admin');

$taxRate = 0.18;
$msg = '';
$err = '';

if ($_SESSION['role'] === 'admin' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $rid = (int)($_POST['request_id'] ?? 0);
    $serviceInput = $_POST['service_charge'] ?? '';
    $partsInput = $_POST['parts_charge'] ?? '';
    $notes = trim((string)($_POST['notes'] ?? ''));
    $validCharges = is_numeric($serviceInput) && is_numeric($partsInput);
    $service = $validCharges ? round((float)$serviceInput, 2) : 0;
    $parts = $validCharges ? round((float)$partsInput, 2) : 0;
    $subtotal = round($service + $parts, 2);
    $tax = round($subtotal * $taxRate, 2);
    $total = round($subtotal + $tax, 2);
    $request = rows(q("SELECT * FROM requests WHERE id=? AND status='Completed'", 'i', $rid))[0] ?? null;

    if (!$request || !$validCharges || $service < 0 || $parts < 0 || $subtotal <= 0) {
        $err = 'Select a completed service and enter valid non-negative charges.';
    } else {
        try {
            q(
                "INSERT INTO invoices(request_id,user_id,mechanic_id,service_charge,parts_charge,tax,total,notes) VALUES(?,?,?,?,?,?,?,?)",
                'iiidddds',
                $rid,
                $request['user_id'],
                $request['mechanic_id'],
                $service,
                $parts,
                $tax,
                $total,
                $notes
            );
            notify_user((int)$request['user_id'], 'Service invoice generated', 'Invoice for completed repair request #' . $rid . ' is ready.', 'billing.php');
            $msg = 'Invoice created successfully.';
        } catch (Throwable $e) {
            $err = 'An invoice already exists for this request, or the invoice could not be saved.';
        }
    }
}

if ($_SESSION['role'] === 'admin') {
    $pending = rows(q("SELECT r.id,r.issue,r.created,u.name AS customer,m.name AS mechanic FROM requests r JOIN users u ON u.id=r.user_id JOIN users m ON m.id=r.mechanic_id LEFT JOIN invoices i ON i.request_id=r.id WHERE r.status='Completed' AND i.id IS NULL ORDER BY r.id DESC"));
    $invoices = rows(q("SELECT i.*,u.name AS customer,u.phone AS customer_phone,u.email AS customer_email,m.name AS mechanic,m.phone AS mechanic_phone,r.issue AS issue FROM invoices i JOIN users u ON u.id=i.user_id JOIN users m ON m.id=i.mechanic_id JOIN requests r ON r.id=i.request_id ORDER BY i.id DESC"));
} else {
    $pending = [];
    $invoices = rows(q("SELECT i.*,u.name AS customer,u.phone AS customer_phone,u.email AS customer_email,m.name AS mechanic,m.phone AS mechanic_phone,r.issue AS issue FROM invoices i JOIN users u ON u.id=i.user_id JOIN users m ON m.id=i.mechanic_id JOIN requests r ON r.id=i.request_id WHERE i.user_id=? ORDER BY i.id DESC", 'i', (int)$_SESSION['uid']));
}

require 'includes/header.php';
?>
<div class="container my-4 billing-page" style="max-width:1000px">
    <h3 class="fw-bold no-print">Billing &amp; invoices</h3>
    <p class="text-muted no-print">Invoices are generated for completed repair requests.</p>

    <?php if ($msg): ?><div class="alert alert-success no-print"><?= h($msg) ?></div><?php endif; ?>
    <?php if ($err): ?><div class="alert alert-danger no-print"><?= h($err) ?></div><?php endif; ?>

    <?php if ($_SESSION['role'] === 'admin'): ?>
        <div class="card p-3 mb-4 no-print">
            <h5>Create service invoice</h5>
            <?php if (!$pending): ?>
                <p class="mb-0 text-muted">No completed requests are waiting for an invoice.</p>
            <?php else: ?>
                <form method="post" class="row g-2" id="invoice-form">
                    <div class="col-12">
                        <label class="form-label">Completed service request</label>
                        <select class="form-select" name="request_id" required>
                            <?php foreach ($pending as $request): ?>
                                <option value="<?= (int)$request['id'] ?>">#<?= (int)$request['id'] ?> · <?= h($request['customer']) ?> · <?= h($request['mechanic']) ?> · <?= h($request['issue']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Service charge (₹)</label>
                        <input class="form-control" type="number" min="0" step="0.01" name="service_charge" id="service-charge" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Parts charge (₹)</label>
                        <input class="form-control" type="number" min="0" step="0.01" name="parts_charge" id="parts-charge" value="0" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">GST (fixed 18%)</label>
                        <input class="form-control" type="text" id="tax-preview" value="₹0.00" readonly aria-live="polite">
                    </div>
                    <div class="col-12">
                        <div class="small text-muted">GST is automatically calculated on service + parts. Estimated total: <strong id="total-preview">₹0.00</strong></div>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Notes</label>
                        <input class="form-control" name="notes" maxlength="500" placeholder="Optional work details">
                    </div>
                    <div class="col-12"><button class="btn btn-amber">Generate invoice</button></div>
                </form>
                <script>
                    const invoiceForm = document.getElementById('invoice-form');
                    function updateInvoicePreview() {
                        const service = Number(document.getElementById('service-charge').value) || 0;
                        const parts = Number(document.getElementById('parts-charge').value) || 0;
                        const subtotal = Math.round((service + parts) * 100) / 100;
                        const tax = Math.round(subtotal * 18) / 100;
                        document.getElementById('tax-preview').value = '₹' + tax.toFixed(2);
                        document.getElementById('total-preview').textContent = '₹' + (subtotal + tax).toFixed(2);
                    }
                    invoiceForm.addEventListener('input', updateInvoicePreview);
                    updateInvoicePreview();
                </script>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <h5 class="fw-bold no-print">Saved invoices</h5>
    <?php if (!$invoices): ?><div class="card p-3 no-print">No invoices available yet.</div><?php endif; ?>
    <?php foreach ($invoices as $invoice): ?>
        <?php $subtotal = round((float)$invoice['service_charge'] + (float)$invoice['parts_charge'], 2); ?>
        <article class="card p-3 mb-3 invoice-card">
            <div class="invoice-list-summary no-print">
                <div>
                    <div class="invoice-list-title">Invoice #<?= (int)$invoice['id'] ?> · Repair #<?= (int)$invoice['request_id'] ?></div>
                    <div class="small text-muted"><?= h($invoice['created_at']) ?> · <?= h($invoice['customer']) ?> · <?= h($invoice['mechanic']) ?></div>
                </div>
                <div class="invoice-list-actions">
                    <strong class="invoice-list-total"><?= money($invoice['total']) ?></strong>
                    <a class="btn btn-sm btn-amber" href="invoice_download.php?id=<?= (int)$invoice['id'] ?>">Generate bill</a>
                </div>
            </div>

            <div class="invoice-details">
                <div class="invoice-print-header">
                    <div>
                        <div class="invoice-brand">OnWay <span>Assist</span></div>
                        <div class="invoice-tagline">VEHICLE CARE · ON THE WAY</div>
                    </div>
                    <div class="invoice-header-meta text-end">
                        <div class="invoice-heading">SERVICE INVOICE</div>
                        <div class="invoice-reference"><span>Invoice No.</span><strong>INV-<?= str_pad((string)(int)$invoice['id'], 4, '0', STR_PAD_LEFT) ?></strong></div>
                        <div class="invoice-date">ISSUED <?= h($invoice['created_at']) ?></div>
                    </div>
                </div>

                <div class="row g-3 invoice-parties mb-3">
                    <div class="col-md-6">
                        <div class="invoice-party">
                            <div class="invoice-section-label">Billed to</div>
                            <strong><?= h($invoice['customer']) ?></strong>
                            <?php if ($invoice['customer_phone']): ?><div><?= h($invoice['customer_phone']) ?></div><?php endif; ?>
                            <?php if ($invoice['customer_email']): ?><div class="invoice-contact"><?= h($invoice['customer_email']) ?></div><?php endif; ?>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="invoice-party">
                            <div class="invoice-section-label">Service provider</div>
                            <strong><?= h($invoice['mechanic']) ?></strong>
                            <?php if ($invoice['mechanic_phone']): ?><div><?= h($invoice['mechanic_phone']) ?></div><?php endif; ?>
                            <div class="invoice-repair-ref">REPAIR #<?= (int)$invoice['request_id'] ?> <span>· <?= h($invoice['issue']) ?></span></div>
                        </div>
                    </div>
                </div>

                <div class="table-responsive invoice-table-wrap">
                    <table class="table table-bordered align-middle invoice-table mb-0">
                        <thead>
                            <tr><th>Description</th><th class="text-end">Amount</th></tr>
                        </thead>
                        <tbody>
                            <tr><td>Service charge</td><td class="text-end"><?= money($invoice['service_charge']) ?></td></tr>
                            <tr><td>Parts charge</td><td class="text-end"><?= money($invoice['parts_charge']) ?></td></tr>
                            <tr class="invoice-subtotal"><th>Subtotal</th><th class="text-end"><?= money($subtotal) ?></th></tr>
                            <tr><td>GST (18%)</td><td class="text-end"><?= money($invoice['tax']) ?></td></tr>
                            <tr class="invoice-total"><th>Total payable</th><th class="text-end"><?= money($invoice['total']) ?></th></tr>
                        </tbody>
                    </table>
                </div>

                <?php if ($invoice['notes']): ?>
                    <div class="invoice-notes mt-3"><strong>Notes:</strong> <?= h($invoice['notes']) ?></div>
                <?php endif; ?>
                <div class="invoice-thank-you">Thank you for choosing OnWay Assist.</div>
            </div>
        </article>
    <?php endforeach; ?>
</div>

<style>
    .invoice-card { border: 1px solid #e3e8ef; border-top: 4px solid #f59e0b; border-radius: 14px; box-shadow: 0 8px 24px rgba(15, 35, 60, .07); }
    .invoice-list-summary { align-items: center; display: flex; gap: 1rem; justify-content: space-between; }
    .invoice-list-title { color: #10213a; font-size: 1.05rem; font-weight: 750; }
    .invoice-list-actions { align-items: center; display: flex; gap: 1rem; }
    .invoice-list-total { color: #10213a; font-size: 1.15rem; white-space: nowrap; }
    .invoice-details { display: none; }
    .invoice-print-header { display: none; }
    .invoice-party { background: #f6f8fb; border: 1px solid #e4e9f0; border-radius: 10px; height: 100%; padding: 1rem 1.1rem; }
    .invoice-section-label { align-items: center; color: #b96c00; display: flex; font-size: .72rem; font-weight: 800; gap: .45rem; letter-spacing: .1em; margin-bottom: .5rem; text-transform: uppercase; }
    .invoice-section-label::before { background: #f59e0b; border-radius: 50%; content: ""; height: 7px; width: 7px; }
    .invoice-contact { overflow-wrap: anywhere; }
    .invoice-repair-ref { color: #64748b; font-size: .85rem; margin-top: .4rem; }
    .invoice-repair-ref span { color: #334155; text-transform: capitalize; }
    .invoice-table { border-color: #e2e8f0; }
    .invoice-table thead th { background: #10213a; border-color: #10213a; color: #fff; }
    .invoice-subtotal th { background: #f1f5f9; }
    .invoice-total th { background: #fff1d2; border-top: 2px solid #f59e0b; color: #10213a; font-size: 1.08rem; padding-bottom: .8rem; padding-top: .8rem; }
    .invoice-notes { background: #fffaf0; border-left: 3px solid #f59e0b; border-radius: 4px; padding: .7rem .9rem; }
    .invoice-thank-you { color: #64748b; font-size: .85rem; margin-top: 1.25rem; text-align: center; }
    @media (max-width: 576px) {
        .invoice-list-summary { align-items: flex-start; flex-direction: column; }
        .invoice-list-actions { justify-content: space-between; width: 100%; }
    }
    @media print {
        @page { size: A4; margin: 0; }
        * { -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }
        body.printing-invoice > * { visibility: hidden !important; }
        body.printing-invoice .invoice-card:not(.is-printing) { display: none !important; }
        body.printing-invoice .invoice-card.is-printing,
        body.printing-invoice .invoice-card.is-printing * { visibility: visible !important; }
        body.printing-invoice .invoice-card.is-printing .invoice-details { display: block !important; }
        body.printing-invoice .invoice-card.is-printing {
            background: #fff !important;
            border: 0 !important;
            border-radius: 0 !important;
            box-shadow: none !important;
            color: #111827 !important;
            left: 0;
            margin: 0 !important;
            padding: 14mm 16mm !important;
            position: absolute !important;
            top: 0;
            width: 100%;
        }
        .invoice-print-header { align-items: center; background: #10213a !important; border: 0; border-left: 6px solid #f59e0b; border-radius: 12px; color: #fff !important; display: flex !important; justify-content: space-between; margin-bottom: 1.5rem; padding: 1.25rem 1.5rem; }
        .invoice-brand { color: #fff !important; font-size: 1.65rem; font-weight: 800; letter-spacing: -.03em; }
        .invoice-brand span { color: #ffad28 !important; }
        .invoice-tagline { color: #cbd5e1 !important; font-size: .65rem; font-weight: 700; letter-spacing: .13em; margin-top: .2rem; }
        .invoice-header-meta { color: #e2e8f0 !important; }
        .invoice-heading { color: #ffad28 !important; font-size: .9rem; font-weight: 800; letter-spacing: .12em; }
        .invoice-reference { align-items: baseline; color: #cbd5e1 !important; display: flex; gap: .45rem; justify-content: flex-end; margin-top: .2rem; }
        .invoice-reference span { font-size: .68rem; }
        .invoice-reference strong { color: #fff !important; font-size: 1.2rem; letter-spacing: .03em; }
        .invoice-date { color: #cbd5e1 !important; font-size: .68rem; letter-spacing: .06em; margin-top: .1rem; }
        .invoice-party { background: #f4f7fb !important; border-color: #dbe3ee !important; padding: 1rem 1.1rem; }
        .invoice-section-label { color: #b96c00 !important; }
        .invoice-repair-ref { color: #64748b !important; }
        .invoice-repair-ref span { color: #334155 !important; }
        .invoice-table thead th { background: #10213a !important; border-color: #10213a !important; color: #fff !important; }
        .invoice-subtotal th { background: #edf2f8 !important; }
        .invoice-total th { background: #fff1d2 !important; border-top: 2px solid #f59e0b !important; color: #10213a !important; }
        .invoice-notes { background: #fffaf0 !important; border-left-color: #f59e0b !important; }
        .invoice-thank-you { border-top: 1px solid #e2e8f0; padding-top: .8rem; }
        .invoice-table-wrap { overflow: visible !important; }
        .invoice-table { width: 100% !important; }
        .invoice-table th, .invoice-table td { padding: .7rem !important; }
        .no-print { display: none !important; }
    }
</style>
<?php require 'includes/footer.php'; ?>
