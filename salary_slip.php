<?php
require_once('system/function.php');
if (!isset($_SESSION['initiated'])) {
    echo "<script> window.location = '{$base_url}system/master_process?task=logout' </script>";
    exit;
}

$b_config = branch_config();
if (is_array($b_config)) {
    extract($b_config);
}

$sal_id = '';
if (isset($_GET['link']) && $_GET['link'] !== '') {
    $data = decode($_GET['link']);
    $sal_id = $data['id'] ?? '';
} elseif (isset($_GET['id']) && $_GET['id'] !== '') {
    $sal_id = intval($_GET['id']);
}

$salary = [];
if ($sal_id !== '') {
    $sal_res = get_data('salary', $sal_id);
    if (($sal_res['count'] ?? 0) > 0) {
        $salary = $sal_res['data'];
    }
}

if (empty($salary)) {
    echo "<div style='font-family:sans-serif;padding:30px;text-align:center;'><h3>Salary record not found.</h3><a href='manage_salary'>Back to Manage Salary</a></div>";
    exit;
}

$emp_id = $salary['emp_id'] ?? 0;
$emp = get_data('employee', $emp_id)['data'] ?? [];
$branch_id = $_SESSION['branch_id'] ?? ($salary['branch_id'] ?? 1);

$month_raw = $salary['month'] ?? '';
$month_label = $month_raw ? date('F Y', strtotime($month_raw . '-01')) : '-';
$txn_summary = get_salary_month_payment_summary($emp_id, $month_raw, $branch_id);
$raw_pdate = (!empty($salary['payment_date']) && $salary['payment_date'] !== '0000-00-00')
    ? $salary['payment_date']
    : $txn_summary['last_pay_date'];
$pay_date = (!empty($raw_pdate) && $raw_pdate !== '0000-00-00')
    ? date('d M Y', strtotime($raw_pdate))
    : '-';

$basic_salary = floatval($salary['basic_salary'] ?? 0);
$remaining_payable = floatval($salary['payable_amount'] ?? 0);
$paid_amount = (isset($salary['paid_amount']) && floatval($salary['paid_amount']) > 0)
    ? floatval($salary['paid_amount'])
    : $txn_summary['total_paid'];
$emp_balance = floatval($emp['balance'] ?? $remaining_payable);

$pay_status = strtoupper(trim((string)($salary['payment_status'] ?? '')));
if ($pay_status === '') {
    if ($paid_amount > 0 || $pay_date !== '-') {
        $pay_status = ($remaining_payable <= 0) ? 'PAID' : 'PARTIAL';
    } else {
        $pay_status = 'UNPAID';
    }
}

// Fetch salary_txn history for this employee
$txns = [];
$txn_sql = "SELECT * FROM salary_txn WHERE emp_id = '" . intval($emp_id) . "' AND branch_id = '" . intval($branch_id) . "' AND status = 'ACTIVE' ORDER BY id DESC LIMIT 15";
$txn_res = direct_sql($txn_sql, 'get', false);
if (($txn_res['status'] ?? '') === 'success' && !empty($txn_res['data'])) {
    $txns = $txn_res['data'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Salary Slip - <?= htmlspecialchars((string)($emp['name'] ?? '')) ?> (<?= htmlspecialchars($month_label) ?>)</title>
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f1f5f9;
            color: #1e293b;
            margin: 0;
            padding: 20px;
        }
        .actions {
            max-width: 820px;
            margin: 0 auto 14px;
            display: flex;
            justify-content: flex-end;
            gap: 10px;
        }
        .btn {
            display: inline-block;
            padding: 8px 16px;
            border-radius: 6px;
            text-decoration: none;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            border: 1px solid #cbd5e1;
            background: #ffffff;
            color: #1e293b;
        }
        .btn-primary {
            background: #2563eb;
            border-color: #2563eb;
            color: #ffffff;
        }
        .slip-container {
            max-width: 820px;
            margin: 0 auto;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            padding: 28px 32px;
            box-shadow: 0 4px 16px rgba(15, 23, 42, 0.06);
        }
        .slip-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 2px solid #0f172a;
            padding-bottom: 14px;
            margin-bottom: 18px;
        }
        .inst-info h1 {
            margin: 0 0 4px;
            font-size: 22px;
            color: #0f172a;
            text-transform: uppercase;
        }
        .inst-info p {
            margin: 2px 0;
            font-size: 12px;
            color: #475569;
        }
        .slip-badge {
            text-align: right;
        }
        .slip-badge h2 {
            margin: 0 0 4px;
            font-size: 18px;
            color: #2563eb;
            letter-spacing: 0.5px;
        }
        .slip-badge span {
            font-size: 13px;
            font-weight: 600;
            color: #334155;
        }
        .info-grid {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 18px;
        }
        .info-grid td {
            padding: 7px 10px;
            border: 1px solid #e2e8f0;
            font-size: 13px;
        }
        .info-grid td.lbl {
            background: #f8fafc;
            font-weight: 600;
            color: #475569;
            width: 18%;
        }
        .section-title {
            font-size: 13px;
            font-weight: 700;
            text-transform: uppercase;
            color: #0f172a;
            margin: 18px 0 8px;
            letter-spacing: 0.4px;
        }
        .summary-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 16px;
        }
        .summary-table th, .summary-table td {
            padding: 9px 12px;
            border: 1px solid #cbd5e1;
            font-size: 13px;
            text-align: left;
        }
        .summary-table th {
            background: #f1f5f9;
            color: #334155;
            font-weight: 700;
        }
        .text-right { text-align: right !important; }
        .status-pill {
            display: inline-block;
            padding: 2px 10px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 700;
        }
        .status-PAID { background: #dcfce7; color: #166534; }
        .status-PARTIAL { background: #fef9c3; color: #854d0e; }
        .status-UNPAID { background: #fee2e2; color: #991b1b; }
        .signatures {
            display: flex;
            justify-content: space-between;
            margin-top: 48px;
            padding-top: 10px;
        }
        .sig-box {
            width: 200px;
            text-align: center;
            border-top: 1px solid #64748b;
            padding-top: 6px;
            font-size: 12px;
            font-weight: 600;
            color: #475569;
        }
        @media print {
            body { background: #ffffff; padding: 0; }
            .actions { display: none; }
            .slip-container { box-shadow: none; border: 1px solid #94a3b8; }
        }
    </style>
</head>
<body>
    <div class="actions">
        <a href="manage_salary?att_month=<?= urlencode((string)$month_raw) ?>" class="btn">Back</a>
        <button type="button" class="btn btn-primary" onclick="window.print();">Print Salary Slip</button>
    </div>

    <div class="slip-container">
        <div class="slip-header">
            <div class="inst-info">
                <h1><?= htmlspecialchars((string)($inst_name ?? 'Institute Name')) ?></h1>
                <?php if (!empty($inst_address)) { ?>
                    <p><?= htmlspecialchars(is_array($inst_address) ? implode(', ', $inst_address) : (string)$inst_address) ?></p>
                <?php } ?>
                <?php if (!empty($inst_contact)) { ?>
                    <p>Contact: <?= htmlspecialchars(is_array($inst_contact) ? implode(', ', $inst_contact) : (string)$inst_contact) ?></p>
                <?php } ?>
            </div>
            <div class="slip-badge">
                <h2>SALARY SLIP</h2>
                <span>Month: <?= htmlspecialchars($month_label) ?></span>
            </div>
        </div>

        <table class="info-grid">
            <tr>
                <td class="lbl">Employee Name</td>
                <td><strong><?= htmlspecialchars((string)($emp['name'] ?? '-')) ?></strong></td>
                <td class="lbl">Emp. Code</td>
                <td><?= htmlspecialchars((string)($emp['emp_code'] ?? $emp_id)) ?></td>
            </tr>
            <tr>
                <td class="lbl">Designation / Type</td>
                <td><?= htmlspecialchars((string)($emp['emp_type'] ?? '-')) ?></td>
                <td class="lbl">Payment Date</td>
                <td><?= htmlspecialchars($pay_date) ?></td>
            </tr>
            <tr>
                <td class="lbl">Present Days</td>
                <td><?= intval($salary['total_present'] ?? 0) ?></td>
                <td class="lbl">Absent / Leave</td>
                <td><?= intval($salary['total_absent'] ?? 0) ?> / <?= intval($salary['total_leave'] ?? 0) ?></td>
            </tr>
            <tr>
                <td class="lbl">Payment Status</td>
                <td><span class="status-pill status-<?= htmlspecialchars($pay_status) ?>"><?= htmlspecialchars($pay_status) ?></span></td>
                <td class="lbl">Slip No.</td>
                <td>#SAL-<?= htmlspecialchars((string)$salary['id']) ?></td>
            </tr>
        </table>

        <div class="section-title">Salary & Payment Summary</div>
        <table class="summary-table">
            <thead>
                <tr>
                    <th>Description</th>
                    <th class="text-right">Amount (Rs.)</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>Basic Monthly Salary</td>
                    <td class="text-right"><?= number_format($basic_salary, 2) ?></td>
                </tr>
                <tr>
                    <td>Paid Amount (This Month)</td>
                    <td class="text-right"><?= number_format($paid_amount, 2) ?></td>
                </tr>
                <tr>
                    <td><strong>Remaining Payable Balance</strong></td>
                    <td class="text-right"><strong><?= number_format($remaining_payable, 2) ?></strong></td>
                </tr>
                <tr>
                    <td>Current Employee Ledger Balance</td>
                    <td class="text-right"><?= number_format($emp_balance, 2) ?></td>
                </tr>
            </tbody>
        </table>

        <?php if (!empty($txns)) { ?>
        <div class="section-title">Recent Salary Transactions</div>
        <table class="summary-table">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Description</th>
                    <th class="text-right">Credit (Rs.)</th>
                    <th class="text-right">Debit / Paid (Rs.)</th>
                    <th class="text-right">Balance (Rs.)</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($txns as $t) { ?>
                <tr>
                    <td><?= !empty($t['txn_date']) ? date('d M Y', strtotime($t['txn_date'])) : '-' ?></td>
                    <td><?= htmlspecialchars((string)($t['description'] ?? '-')) ?></td>
                    <td class="text-right"><?= number_format(floatval($t['cdt_amount'] ?? 0), 2) ?></td>
                    <td class="text-right"><?= number_format(floatval($t['dbt_amount'] ?? 0), 2) ?></td>
                    <td class="text-right"><?= number_format(floatval($t['balance'] ?? 0), 2) ?></td>
                </tr>
                <?php } ?>
            </tbody>
        </table>
        <?php } ?>

        <div class="signatures">
            <div class="sig-box">Employee Signature</div>
            <div class="sig-box">Authorized Signatory</div>
        </div>
    </div>
</body>
</html>
