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
    <h1>Pay Salary</h1>
    <ol class="breadcrumb">
      <li class="breadcrumb-item"><a href="dashboard"><i class="fa fa-dashboard"></i> Home</a></li>
      <li class="breadcrumb-item">Employee Management</li>
      <li class="breadcrumb-item active">Pay Salary</li>
    </ol>
  </section>

  <!-- Main content -->
  <section class="content">
    <div class="row">
      <div class="col-12">
        <div class="box">
          <div class="box-header with-border">
            <h3 class="box-title">Pay Monthly Salary</h3>
            <div class="box-tools pull-right">
              <form style="display: inline;" method="get">
                <input type="month" name="att_month" value="<?= htmlspecialchars($sel_month) ?>" required>
                <button type="submit" class="btn btn-orange btn-sm">Show</button>
              </form>
              <?php if ($sel_month != '') { ?>
                <button type="button" class="btn btn-success btn-sm" id="insert_btn" title="Save Data" style="margin-left: 6px;">
                  <i class="fa fa-save"></i> Save Payment
                </button>
              <?php } ?>
              <a href="manage_salary<?= $sel_month != '' ? '?att_month=' . urlencode($sel_month) : '' ?>" class="btn btn-info btn-sm" style="margin-left: 4px;">
                <i class="fa fa-list"></i> Salary History
              </a>
            </div>
          </div>
          <!-- /.box-header -->
          <div class="box-body">
            <?php if ($sel_month == '') { ?>
              <div class="alert alert-info">Please select a month and click <strong>Show</strong> to pay salary.</div>
            <?php } else { ?>
            <div class="table-responsive">
              <form action="pay_salary" method="post" id="insert_frm">
                <table id="example1" class="table table-bordered table-striped">
                  <thead>
                    <tr class="op-thead">
                      <th>Emp. Code</th>
                      <th>Name</th>
                      <th>Emp. Type</th>
                      <th>Basic Salary</th>
                      <th>Payable Amount</th>
                      <th>Pay Amount</th>
                      <th>Remaining</th>
                      <th>Status</th>
                      <th>Slip</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php 
                    $res = get_all('salary', '*', [
                      'month' => $sel_month,
                      'branch_id' => $branch_id,
                      'status' => 'ACTIVE'
                    ]);
                    if ($res['count'] > 0) { 
                      foreach ($res['data'] as $row) {  
                        $emp_data = get_data('employee', $row['emp_id'], null)['data'] ?? [];
                        if (empty($emp_data)) {
                          continue;
                        }
                        $txn_summary = get_salary_month_payment_summary($row['emp_id'], $sel_month, $branch_id);
                        $has_txn_paid = ($txn_summary['total_paid'] > 0);
                        $has_pay_date = (!empty($row['payment_date']) && $row['payment_date'] !== '0000-00-00') || !empty($txn_summary['last_pay_date']);
                        $pay_status = strtoupper(trim((string)($row['payment_status'] ?? '')));
                        $remaining_val = floatval($row['payable_amount'] ?? 0);
                        if ($pay_status === '') {
                          if ($has_txn_paid || $has_pay_date) {
                            $pay_status = ($remaining_val <= 0) ? 'PAID' : 'PARTIAL';
                          } else {
                            $pay_status = 'UNPAID';
                          }
                        }

                        if ($pay_status === 'PAID' || $pay_status === 'PARTIAL' || $has_pay_date || $has_txn_paid) {
                          $balance = $remaining_val;
                        } else {
                          $balance = floatval($emp_data['balance'] ?? 0) + $remaining_val;
                        }
                        $slip_link = 'salary_slip?link=' . urlencode(encode('id=' . $row['id']));
                    ?>
                      <tr>
                        <td><?= htmlspecialchars((string)($emp_data['emp_code'] ?? $row['emp_id'])) ?></td>
                        <td><?= htmlspecialchars((string)($emp_data['name'] ?? '')) ?></td>
                        <td><?= htmlspecialchars((string)($emp_data['emp_type'] ?? '')) ?></td>
                        <td><?= number_format(floatval($row['basic_salary'] ?? 0), 2) ?></td>
                        <td class="font-weight-bold"><?= number_format($balance, 2) ?></td>
                        <td>
                          <input 
                            type="number"
                            step="0.01"
                            min="0"
                            class="form-control input-sm pay-amount-input"
                            name="paid_amount[]" 
                            value="<?= $pay_status === 'PAID' ? '0.00' : number_format($balance, 2, '.', '') ?>" 
                            data-balance="<?= number_format($balance, 2, '.', '') ?>"
                            style="width: 105px;"
                            <?= $balance <= 0 && $pay_status === 'PAID' ? 'readonly' : '' ?>
                          >
                          <input type="hidden" name="month[]" value="<?= htmlspecialchars($sel_month) ?>">
                          <input type="hidden" name="id[]" value="<?= $row['id'] ?>">
                          <input type="hidden" name="emp_id[]" value="<?= $row['emp_id'] ?>">
                          <input type="hidden" name="balance[]" value="<?= number_format($balance, 2, '.', '') ?>">
                        </td>
                        <td class="remaining-cell"><?= $pay_status === 'PAID' ? number_format($balance, 2) : '0.00' ?></td>
                        <td>
                          <?php if ($pay_status === 'PAID') { ?>
                            <span class="label label-success">PAID</span>
                          <?php } elseif ($pay_status === 'PARTIAL') { ?>
                            <span class="label label-warning">PARTIAL</span>
                          <?php } else { ?>
                            <span class="label label-danger">UNPAID</span>
                          <?php } ?>
                        </td>
                        <td>
                          <a href="<?= $slip_link ?>" target="_blank" class="btn btn-default btn-xs" title="Print Salary Slip">
                            <i class="fa fa-print"></i> Slip
                          </a>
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
  $(document).on('input', '.pay-amount-input', function () {
    const payable = parseFloat($(this).data('balance') || 0);
    const paid = parseFloat($(this).val() || 0);
    const remaining = payable - paid;
    $(this).closest('tr').find('.remaining-cell').text(remaining.toFixed(2));
  });
});
</script>
