<?php 
require_once('system/header.php');
require_once('system/menu.php'); 

extract(post_clean($_GET));
$sel_month = $_GET['att_month'] ?? '';
$branch_id = $_SESSION['branch_id'];
?>

<!-- Content Wrapper. Contains page content -->
<div class="content-wrapper">
  <!-- Content Header (Page header) -->
  <section class="content-header">
    <h1>Generate Salary</h1>
    <ol class="breadcrumb">
      <li class="breadcrumb-item"><a href="dashboard"><i class="fa fa-dashboard"></i> Home</a></li>
      <li class="breadcrumb-item">Employee Management</li>
      <li class="breadcrumb-item active">Generate Salary</li>
    </ol>
  </section>

  <!-- Main content -->
  <section class="content">
    <div class="row">
      <div class="col-12">
        <div class="box">
          <div class="box-header with-border">
            <h3 class="box-title">Generate Monthly Salary</h3>
            <div class="box-tools pull-right">
              <form style="display: inline;" method="get">
                <input type="month" name="att_month" value="<?= htmlspecialchars($sel_month) ?>" required>
                <button type="submit" class="btn btn-orange btn-sm">Show</button>
              </form>
              <?php if ($sel_month != '') { ?>
                <button type="button" class="btn btn-success btn-sm" id="insert_btn" style="margin-left: 6px;">
                  <i class="fa fa-save"></i> Save Salary
                </button>
              <?php } ?>
              <a href="pay_salary<?= $sel_month != '' ? '?att_month=' . urlencode($sel_month) : '' ?>" class="btn btn-primary btn-sm" style="margin-left: 4px;">
                <i class="fa fa-money"></i> Pay Salary
              </a>
            </div>
          </div>
          <!-- /.box-header -->
          <div class="box-body">
            <?php if ($sel_month == '') { ?>
              <div class="alert alert-info">Please select a month and click <strong>Show</strong> to generate salary.</div>
            <?php } else { 
              $days_in_month = (int) date('t', strtotime($sel_month . '-01'));
            ?>
            <div class="table-responsive">
              <form id="insert_frm" action="update_salary" method="post">
                <input type="hidden" name="month" value="<?= htmlspecialchars($sel_month) ?>">
                <input type="hidden" name="branch_id" value="<?= htmlspecialchars((string)$branch_id) ?>">
                <table id="example1" class="table table-bordered table-striped">
                  <thead>
                    <tr class="op-thead">
                      <th>Emp. Code</th>
                      <th>Name</th>
                      <th>Emp. Type</th>
                      <th>Prev. Balance</th>
                      <th>Basic Salary</th>
                      <th>Absent</th>
                      <th>Leave</th>
                      <th>Present</th>
                      <th>Earned Salary</th>
                      <th>Status</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php 
                    $res = get_all('employee', '*', ['status' => 'ACTIVE', 'branch_id' => $branch_id]);
                    if ($res['count'] > 0) {
                      foreach ($res['data'] as $row) {
                        $emp_id = $row['id'];
                        $existing = get_all('salary', '*', [
                          'month' => $sel_month,
                          'emp_id' => $emp_id,
                          'branch_id' => $branch_id
                        ]);
                        $existing_row = ($existing['count'] > 0) ? $existing['data'][0] : null;
                        $txn_summary = get_salary_month_payment_summary($emp_id, $sel_month, $branch_id);
                        $pay_status = strtoupper(trim((string)($existing_row['payment_status'] ?? '')));
                        $has_pay_date = (!empty($existing_row['payment_date']) && $existing_row['payment_date'] !== '0000-00-00') || !empty($txn_summary['last_pay_date']);
                        $has_txn_paid = ($txn_summary['total_paid'] > 0);
                        if ($pay_status === '' && $existing_row && ($has_txn_paid || $has_pay_date)) {
                          $pay_status = (floatval($existing_row['payable_amount'] ?? 0) <= 0) ? 'PAID' : 'PARTIAL';
                        }
                        $is_locked = ($pay_status === 'PAID' || $pay_status === 'PARTIAL' || $has_pay_date || $has_txn_paid);

                        $basic_salary = floatval($row['salary'] ?? 0);
                        $prev_balance = floatval($row['balance'] ?? 0);
                        $abs_days = $existing_row ? intval($existing_row['total_absent']) : intval(get_emp_abs_attendance($emp_id, $sel_month));
                        $leave_days = $existing_row ? intval($existing_row['total_leave']) : intval(get_emp_leave_attendance($emp_id, $sel_month));
                        $present_days = $existing_row ? intval($existing_row['total_present']) : max(0, $days_in_month - $abs_days);
                        $earned_salary = $existing_row
                          ? floatval($existing_row['payable_amount'])
                          : round(($basic_salary / max(1, $days_in_month)) * $present_days, 2);
                    ?>
                      <tr>
                        <td><?= htmlspecialchars((string)$row['emp_code']) ?></td>
                        <td><?= htmlspecialchars((string)$row['name']) ?></td>
                        <td><?= htmlspecialchars((string)$row['emp_type']) ?></td>
                        <td>
                          <input type="text" class="form-control input-sm" name="balance[]" value="<?= number_format($prev_balance, 2, '.', '') ?>" style="width: 85px; background: #f8fafc;" readonly>
                        </td>
                        <td>
                          <input type="text" class="form-control input-sm" name="salary[]" value="<?= number_format($basic_salary, 2, '.', '') ?>" style="width: 90px; background: #f8fafc;" readonly>
                        </td>
                        <td>
                          <input type="text" class="form-control input-sm text-danger" name="total_absent[]" value="<?= $abs_days ?>" style="width: 65px; background: #f8fafc;" readonly>
                        </td>
                        <td>
                          <input type="text" class="form-control input-sm" name="total_leave[]" value="<?= $leave_days ?>" style="width: 65px; background: #f8fafc;" readonly>
                        </td>
                        <td>
                          <input type="number" class="form-control input-sm" min="0" max="<?= $days_in_month ?>" name="total_present[]" value="<?= $present_days ?>" style="width: 75px;" <?= $is_locked ? 'readonly' : '' ?>>
                        </td>
                        <td>
                          <input type="number" step="0.01" min="0" class="form-control input-sm" name="payable_amount[]" value="<?= number_format($earned_salary, 2, '.', '') ?>" style="width: 100px;" <?= $is_locked ? 'readonly' : '' ?>>
                        </td>
                        <td>
                          <?php if ($pay_status === 'PAID') { ?>
                            <span class="label label-success">PAID</span>
                          <?php } elseif ($pay_status === 'PARTIAL') { ?>
                            <span class="label label-warning">PARTIAL</span>
                          <?php } elseif ($existing_row) { ?>
                            <span class="label label-danger">UNPAID</span>
                          <?php } else { ?>
                            <span class="label label-default">NEW</span>
                          <?php } ?>
                          <input type="hidden" name="emp_id[]" value="<?= $emp_id ?>">
                        </td>
                      </tr>
                    <?php
                      } 
                    }
                    ?>
                  </tbody>
                </table>
              </form>
            </div>
            <?php } ?>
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

<script>
$(document).ready(function () {
  $('input[name="total_present[]"]').on('input', function () {
    const $row = $(this).closest('tr');
    const salary = parseFloat($row.find('input[name="salary[]"]').val() || 0);
    const $absentInput = $row.find('input[name="total_absent[]"]');
    const $amountInput = $row.find('input[name="payable_amount[]"]');
    const selMonth = $('input[name="att_month"]').val();
    const totalDaysInMonth = selMonth ? new Date(selMonth.split("-")[0], selMonth.split("-")[1], 0).getDate() : 30;

    let totalPresent = parseInt($(this).val(), 10);
    if (isNaN(totalPresent)) totalPresent = 0;
    if (totalPresent < 0 || totalPresent > totalDaysInMonth) {
      totalPresent = Math.max(0, Math.min(totalPresent, totalDaysInMonth));
      $(this).val(totalPresent);
    }

    $absentInput.val(totalDaysInMonth - totalPresent);
    const payableAmount = (salary / totalDaysInMonth) * totalPresent;
    $amountInput.val(payableAmount.toFixed(2));
  });
});
</script>
