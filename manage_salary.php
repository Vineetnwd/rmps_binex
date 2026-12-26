<?php require_once('system/header.php'); ?>
<?php require_once('system/menu.php');
extract(post_clean($_GET));
$sel_month = $_GET['att_month'] ?? '';
$branch_id = $_SESSION['branch_id'];
?>

<!-- Content Wrapper. Contains page content -->
<div class="content-wrapper">
    <!-- Content Header (Page header) -->
    <section class="content-header">
        <h1>Manage Salary</h1>
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="dashboard"><i class="fa fa-dashboard"></i> Home</a></li>
            <li class="breadcrumb-item">Employee Management</li>
            <li class="breadcrumb-item active">Manage Salary</li>
        </ol>
    </section>

    <!-- Main content -->
    <section class="content">
        <div class="row">
            <div class="col-12">
                <div class="box">
                    <div class="box-header with-border">
                        <h3 class="box-title">Salary Details</h3>
                        <div class="box-tools pull-right">
                            <form style="display: inline;" method="get">
                                <input type="month" name="att_month" value="<?= htmlspecialchars($sel_month) ?>">
                                <button type="submit" class="btn btn-orange btn-sm">Filter</button>
                                <?php if ($sel_month != '') { ?>
                                    <a href="manage_salary" class="btn btn-default btn-sm">Reset</a>
                                <?php } ?>
                            </form>
                            <a class="btn btn-success btn-sm" title="Generate Salary" href="add_salary<?= $sel_month != '' ? '?att_month=' . urlencode($sel_month) : '' ?>" style="margin-left: 6px;">
                                <i class="fa fa-plus"></i> Generate Salary
                            </a>
                            <a class="btn btn-primary btn-sm" title="Pay Salary" href="pay_salary<?= $sel_month != '' ? '?att_month=' . urlencode($sel_month) : '' ?>" style="margin-left: 4px;">
                                <i class="fa fa-money"></i> Pay Salary
                            </a>
                        </div>
                    </div>
                    <!-- /.box-header -->
                    <div class="box-body">
                        <div class="table-responsive">
                            <table id="example1" class="table table-bordered table-striped">
                                <thead>
                                    <tr class="op-thead">
                                        <th>Emp. Code</th>
                                        <th>Employee Name</th>
                                        <th>Month</th>
                                        <th>Basic Salary</th>
                                        <th>Payable / Balance</th>
                                        <th>Paid Amount</th>
                                        <th>Payment Date</th>
                                        <th>Payment Status</th>
                                        <th class="text-right">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $where = ['branch_id' => $branch_id, 'status' => 'ACTIVE'];
                                    if ($sel_month != '') {
                                        $where['month'] = $sel_month;
                                    }
                                    $res = get_all("salary", "*", $where, "id DESC");
                                    if ($res['count'] > 0) {
                                        foreach ($res['data'] as $row) {
                                            $id = $row['id'];
                                            $emp_id = $row['emp_id'];
                                            $emp_data = get_data('employee', $emp_id)['data'] ?? [];
                                            $name = $emp_data['name'] ?? '';
                                            $emp_code = $emp_data['emp_code'] ?? $emp_id;
                                            $txn_summary = get_salary_month_payment_summary($emp_id, $row['month'], $branch_id);
                                            $paid_amt = (isset($row['paid_amount']) && floatval($row['paid_amount']) > 0)
                                                ? floatval($row['paid_amount'])
                                                : $txn_summary['total_paid'];
                                            $raw_pdate = (!empty($row['payment_date']) && $row['payment_date'] !== '0000-00-00')
                                                ? $row['payment_date']
                                                : $txn_summary['last_pay_date'];
                                            $pay_date = (!empty($raw_pdate) && $raw_pdate !== '0000-00-00')
                                                ? date('d M Y', strtotime($raw_pdate))
                                                : '-';
                                            $remaining_val = floatval($row['payable_amount'] ?? 0);
                                            $pay_status = strtoupper(trim((string)($row['payment_status'] ?? '')));
                                            if ($pay_status === '') {
                                                if ($paid_amt > 0 || $pay_date !== '-') {
                                                    $pay_status = ($remaining_val <= 0) ? 'PAID' : 'PARTIAL';
                                                } else {
                                                    $pay_status = 'UNPAID';
                                                }
                                            }
                                            $slip_link = 'salary_slip?link=' . urlencode(encode('id=' . $id));
                                    ?>
                                            <tr>
                                                <td><?= htmlspecialchars((string)$emp_code) ?></td>
                                                <td><?= htmlspecialchars((string)$name) ?></td>
                                                <td><?= htmlspecialchars((string)$row['month']) ?></td>
                                                <td><?= number_format(floatval($row['basic_salary'] ?? 0), 2) ?></td>
                                                <td><?= number_format(floatval($row['payable_amount'] ?? 0), 2) ?></td>
                                                <td><?= number_format($paid_amt, 2) ?></td>
                                                <td><?= $pay_date ?></td>
                                                <td>
                                                    <?php if ($pay_status === 'PAID') { ?>
                                                        <span class="label label-success">PAID</span>
                                                    <?php } elseif ($pay_status === 'PARTIAL') { ?>
                                                        <span class="label label-warning">PARTIAL</span>
                                                    <?php } else { ?>
                                                        <span class="label label-danger">UNPAID</span>
                                                    <?php } ?>
                                                </td>
                                                <td class="text-right" style="white-space: nowrap;">
                                                    <a href="<?= $slip_link ?>" target="_blank" class="btn btn-primary btn-xs" title="Salary Slip">
                                                        <i class="fa fa-print"></i> Slip
                                                    </a>
                                                    <a href="pay_salary?att_month=<?= urlencode((string)$row['month']) ?>" class="btn btn-success btn-xs" title="Pay Salary">
                                                        <i class="fa fa-money"></i>
                                                    </a>
                                                    <?php echo btn_view('salary', $id, $name); ?>
                                                    <?php echo btn_delete('salary', $id); ?>
                                                </td>
                                            </tr>
                                    <?php }
                                    } ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <!-- /.box-body -->
                </div>
                <!-- /.box -->
            </div>
            <!-- /.col -->
        </div>
        <!-- /.row -->
    </section>
    <!-- /.content -->
</div>
<!-- /.content-wrapper -->

<?php require_once('system/footer2.php'); ?>
