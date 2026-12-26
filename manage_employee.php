<?php require_once('system/header.php'); ?>
<?php require_once('system/menu.php'); ?>

<style>
    .emp_photo {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        object-fit: cover;
        border: 2px solid #3b82f6;
    }

    .dt-buttons {
        margin-bottom: 10px;
    }

    .employee-table td {
        vertical-align: middle !important;
    }

    .toggle-wrapper {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        white-space: nowrap;
    }

    .emp-switch {
        position: relative;
        display: inline-block;
        width: 42px;
        height: 24px;
        margin: 0;
        flex-shrink: 0;
    }

    .emp-switch input {
        position: absolute;
        opacity: 0;
        width: 100%;
        height: 100%;
        margin: 0;
    }

    .emp-slider {
        position: absolute;
        cursor: pointer;
        inset: 0;
        background-color: #cbd5e1;
        transition: .25s;
        border-radius: 30px;
    }

    .emp-slider:before {
        position: absolute;
        content: "";
        height: 18px;
        width: 18px;
        left: 3px;
        bottom: 3px;
        background-color: #fff;
        border-radius: 50%;
        transition: .25s;
        box-shadow: 0 1px 4px rgba(0, 0, 0, .15);
    }

    .emp-switch input:checked+.emp-slider {
        background-color: #16a34a;
    }

    .emp-switch input:checked+.emp-slider:before {
        transform: translateX(18px);
    }

    .emp-switch input:disabled+.emp-slider {
        opacity: .5;
        cursor: wait;
    }

    .emp-switch input:focus-visible+.emp-slider {
        outline: 2px solid #3b82f6;
        outline-offset: 3px;
    }

    .toggle-text {
        font-size: 11px;
        font-weight: 700;
    }

    .toggle-on {
        color: #16a34a;
    }

    .toggle-off {
        color: #dc2626;
    }

    .operation-btns {
        display: flex;
        align-items: center;
        gap: 4px;
        white-space: nowrap;
    }

    #emp-notification {
        position: fixed;
        top: 75px;
        right: 20px;
        z-index: 99999;
        min-width: 250px;
        max-width: 350px;
        padding: 12px 18px;
        border-radius: 6px;
        color: #fff;
        box-shadow: 0 4px 15px rgba(0, 0, 0, .15);
        display: none;
    }
</style>

<?php
if (empty($_SESSION['emp_toggle_token'])) {
    $_SESSION['emp_toggle_token'] = bin2hex(random_bytes(32));
}

function emp_escape($value)
{
    return htmlspecialchars(
        (string)($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}
?>

<div id="emp-notification"></div>

<div class="content-wrapper">

    <section class="content-header">
        <h1>Manage Employee</h1>

        <ol class="breadcrumb">
            <li class="breadcrumb-item">
                <a href="#">
                    <i class="fa fa-dashboard"></i> Home
                </a>
            </li>
            <li class="breadcrumb-item active">Employee</li>
        </ol>
    </section>

    <section class="content">

        <div class="box box-default">

            <div class="box-header with-border">
                <h3 class="box-title">Employee Details</h3>

                <div class="box-tools pull-right">
                    <a class="btn btn-success btn-sm"
                        title="New Employee"
                        href="add_employee">
                        <i class="fa fa-plus"></i> Add New
                    </a>
                </div>
            </div>

            <div class="box-body">

                <div class="table-responsive">

                    <table id="example1"
                        class="table table-bordered table-striped employee-table">

                        <thead>
                            <tr class="op-thead">
                                <th>#</th>
                                <th>Emp Code</th>
                                <th>Name</th>
                                <th>Photo</th>
                                <th>Mobile</th>
                                <th>Allowed Marks Entry</th>
                                <th>Designation</th>
                                <th>Status</th>
                                <th>Operation</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php
                            $i = 1;

                            $branch_id = (int) $_SESSION['branch_id'];

                            $sql = "SELECT * FROM employee
                                WHERE branch_id = '$branch_id'
                                AND status NOT IN ('AUTO','BLOCK')";

                            $res = direct_sql($sql);

                            if ($res['count'] > 0) {
                                foreach ($res['data'] as $row) {

                                    $id = (int) $row['id'];

                                    $marks_enabled = $row['marks_entry'] === 'YES';

                                    $is_active = $row['status'] === 'ACTIVE';

                                    $photo = !empty($row['photo'])
                                        ? $row['photo']
                                        : 'no_image.jpg';
                            ?>

                                    <tr>

                                        <td><?= $i++ ?></td>

                                        <td><?= emp_escape($row['emp_code']) ?></td>

                                        <td>
                                            <strong>
                                                <?= emp_escape($row['name']) ?>
                                            </strong>
                                        </td>

                                        <td>
                                            <img
                                                src="<?= emp_escape($base_url . 'upload/' . $photo) ?>"
                                                class="emp_photo"
                                                loading="lazy"
                                                alt="Employee Photo"
                                                onerror="this.onerror=null;this.src='upload/no_image.jpg';">
                                        </td>

                                        <td><?= emp_escape($row['mobile']) ?></td>

                                        <!-- Marks Entry Toggle -->
                                        <td data-order="<?= $marks_enabled ? 'YES' : 'NO' ?>">

                                            <div class="toggle-wrapper">

                                                <label class="emp-switch">

                                                    <input type="checkbox"
                                                        class="employee-toggle"
                                                        data-id="<?= $id ?>"
                                                        data-field="marks_entry"
                                                        aria-label="Allow marks entry"
                                                        <?= $marks_enabled ? 'checked' : '' ?>>

                                                    <span class="emp-slider"></span>

                                                </label>

                                                <span class="toggle-text <?= $marks_enabled ? 'toggle-on' : 'toggle-off' ?>">
                                                    <?= $marks_enabled ? 'YES' : 'NO' ?>
                                                </span>

                                            </div>

                                        </td>

                                        <td><?= emp_escape($row['designation']) ?></td>

                                        <!-- Employee Status Toggle -->
                                        <td data-order="<?= emp_escape($row['status']) ?>">

                                            <?php if (in_array($row['status'], ['ACTIVE', 'INACTIVE'], true)) { ?>

                                                <div class="toggle-wrapper">

                                                    <label class="emp-switch">

                                                        <input type="checkbox"
                                                            class="employee-toggle"
                                                            data-id="<?= $id ?>"
                                                            data-field="status"
                                                            aria-label="Employee status"
                                                            <?= $is_active ? 'checked' : '' ?>>

                                                        <span class="emp-slider"></span>

                                                    </label>

                                                    <span class="toggle-text <?= $is_active ? 'toggle-on' : 'toggle-off' ?>">
                                                        <?= $is_active ? 'ACTIVE' : 'INACTIVE' ?>
                                                    </span>

                                                </div>

                                            <?php } else {
                                                echo show_status($row['status']);
                                            } ?>

                                        </td>

                                        <td>
                                            <div class="operation-btns">

                                                <?= btn_view('employee', $id, $row['name']) ?>

                                                <a href="add_employee.php?link=<?= emp_escape(encode('id=' . $id)) ?>"
                                                    class="btn btn-info btn-xs"
                                                    title="Edit Employee">
                                                    <i class="fa fa-edit"></i>
                                                </a>

                                                <span class="delete_btn btn btn-danger btn-xs"
                                                    data-table="employee"
                                                    data-id="<?= $id ?>"
                                                    data-pkey="id"
                                                    title="Delete Employee">
                                                    <i class="fa fa-trash"></i>
                                                </span>

                                            </div>
                                        </td>

                                    </tr>

                            <?php
                                }
                            }
                            ?>

                        </tbody>

                    </table>

                </div>

            </div>

        </div>

    </section>

</div>

<?php require_once('system/footer2.php'); ?>

<link rel="stylesheet"
    href="https://cdn.datatables.net/buttons/2.4.1/css/buttons.dataTables.min.css">

<script src="https://cdn.datatables.net/buttons/2.4.1/js/dataTables.buttons.min.js"></script>

<script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>

<script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.html5.min.js"></script>

<script>
    $(document).ready(function() {

        if ($.fn.DataTable.isDataTable('#example1')) {
            $('#example1').DataTable().destroy();
        }

        var table = $('#example1').DataTable({
            dom: 'lBfrtip',
            pageLength: 50,
            buttons: [{
                extend: 'excelHtml5',
                text: '<i class="fa fa-file-excel-o"></i> Export Excel',
                className: 'btn btn-success btn-sm',
                title: 'Employee Details',
                exportOptions: {
                    columns: [1, 2, 4, 5, 6, 7]
                }
            }],
            columnDefs: [{
                targets: [3, 8],
                orderable: false,
                searchable: false
            }]
        });

        // Notification
        function notify(message, success) {

            $('#emp-notification')
                .stop(true, true)
                .css('background-color', success ? '#16a34a' : '#dc2626')
                .text(message)
                .fadeIn(200)
                .delay(2500)
                .fadeOut(300);
        }

        // Employee Toggle Update
        $(document).on('change', '.employee-toggle', function() {

            var toggle = $(this);
            var id = toggle.data('id');
            var field = toggle.data('field');
            var checked = toggle.prop('checked');
            var previous = !checked;

            var label = toggle.closest('.toggle-wrapper')
                .find('.toggle-text');

            var cell = toggle.closest('td');

            var value;

            if (field === 'marks_entry') {
                value = checked ? 'YES' : 'NO';
            } else {
                value = checked ? 'ACTIVE' : 'INACTIVE';
            }

            toggle.prop('disabled', true);

            $.ajax({
                url: 'system/master_process.php?task=update_employee_toggle',
                type: 'POST',
                dataType: 'json',

                data: {
                    id: id,
                    field: field,
                    value: value,
                    csrf_token: <?= json_encode($_SESSION['emp_toggle_token']) ?>
                },

                success: function(res) {

                    if (res.status === 'success') {

                        label.text(value)
                            .removeClass('toggle-on toggle-off')
                            .addClass(checked ? 'toggle-on' : 'toggle-off');

                        cell.attr('data-order', value);

                        toggle.prop('disabled', false);

                        table.cell(cell[0]).invalidate('dom').draw(false);

                        notify(res.msg || 'Updated successfully', true);

                    } else {

                        toggle.prop('checked', previous);

                        notify(res.msg || 'Unable to update', false);
                    }
                },

                error: function(xhr, status, error) {

                    toggle.prop('checked', previous);

                    console.error('HTTP Status:', xhr.status);
                    console.error('Response:', xhr.responseText);

                    notify('Request failed: ' + error, false);
                },

                complete: function() {

                    toggle.prop('disabled', false);
                }
            });

        });

    });
</script>