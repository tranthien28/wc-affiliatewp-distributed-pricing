<?php
$search_name = isset($_GET['_name']) ? sanitize_text_field($_GET['_name']) : '';

$affiliates = affiliate_wp()->affiliates->get_affiliates(array(
    'number' => -1,
    'order' => 'DESC',
    'orderby' => 'affiliate_id',
    'fields' => 'all',
));

if (!empty($search_name)) {
    $affiliates = array_filter($affiliates, function ($affiliate) use ($search_name) {
        $user_info = get_userdata($affiliate->user_id);
        return stripos($user_info->display_name, $search_name) !== false
            || stripos($user_info->user_email, $search_name) !== false;
    });
}

?>
<div id="aff-admin-table">
    <div class="dashboard-table show-mb">
        <div class="dashboard-table-header">
            <span>Người dùng</span>
            <a href="#import" class="open-lightbox withdraw-btn btn btn-accept btn-md">Nhập file</a>
            <form action="" method="GET" class="dashboard-table-search">
                <input type="text" placeholder="Tìm tên người dùng" name="_name"
                    value="<?= isset($_GET['_name']) ? esc_attr($_GET['_name']) : ''; ?>">
                <button class="search" type="submit">
                    <img src="<?= THEME_URL ?>/assets/icon/search.svg" alt="icon">
                </button>
            </form>
        </div>
        <div class="dashboard-table-wrapper">
            <div class="dashboard-table-container">
                <table cellspacing="0" cellpadding="10" style="border-collapse: collapse; width: 100%;">
                    <thead>
                        <tr>
                            <th style="width: 40px;"><input type="checkbox" id="select-all-users"></th>
                            <th>Tài khoản</th>
                            <th style="text-align: center;">Nhóm</th>
                            <th style="text-align: center;">Quyền</th>
                            <th style="text-align: right;">Hành động</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        if ($affiliates) {
                            $stt = [
                                'active' => 'Đang hoạt động',
                                'pending' => 'Đang chờ duyệt',
                                'inactive' => 'Ngưng hoạt động'
                            ];
                            foreach ($affiliates as $affiliate): ?>
                                <?php
                                $affiliate_id = $affiliate->affiliate_id;
                                $user_id = $affiliate->user_id;
                                $user_info = get_userdata($user_id);
                                $affiliate_status = $affiliate->status;
                                $user_groups = wp_get_object_terms($user_id, 'user_group');
                                $group_id = $user_groups[0]->term_id;
                                $group_name = $user_groups[0]->name ?? "Chưa cài";
                                $group_product = get_product_group($group_id);
                                $group_product_ids = array_keys($group_product);
                                $allow_product_list = get_allow_product_list($user_id);
                                $categories_with_permission = get_category_commission($user_id);
                                ?>
                                <tr>
                                    <td>
                                        <input type="checkbox" class="user-checkbox" data-aff-status="<?= $affiliate_status; ?>" data-group-id="<?= $group_id ?? 0; ?>" data-name="<?= esc_html($user_info->display_name); ?>"
                                            data-email="<?= esc_html($user_info->user_email); ?>" data-user-id="<?= esc_attr($affiliate_id); ?>">
                                    </td>
                                    <td>
                                        <div class="c-flex-col user-info">
                                            <span class="display-name">
                                                #(<?= $affiliate_id; ?>) <?= esc_html($user_info->display_name); ?>
                                            </span>
                                            <span class="caption ue">
                                                <?= esc_html($user_info->user_email); ?>
                                            </span>
                                            <div class="permissions-status permissions-status-<?= $affiliate_status; ?>">
                                                <span><?= $stt[$affiliate_status]; ?></span>
                                            </div>
                                    </td>
                                    <td style="text-align: center;"
                                        class="group <?= sanitize_title($affiliate_status); ?>">
                                        <span>
                                            <?= $group_name; ?>
                                        </span>
                                    </td>
                                    <td style="text-align: center;">
                                        <p>Cấp riêng: <strong><?= count($allow_product_list); ?></strong></p>
                                        <p>Danh mục <strong><?= count($categories_with_permission); ?></strong></p>
                                    </td>
                                    <td style="text-align: right;">
                                        <div class="permissions-action">
                                            <a class="btn btn-info btn-sm" href="?user_id=<?= $user_id; ?>">Cấp quyền</a>
                                            <form method="post">
                                                <input type="hidden" name="user_id" value="<?= esc_attr($user_id); ?>">
                                                <?php if ($affiliate_status === 'active'): ?>
                                                    <input type="hidden" name="action" value="inactive">
                                                    <button type="submit" class="btn btn-inactive btn-sm">Dừng</button>
                                                <?php else: ?>
                                                    <input type="hidden" name="action" value="active">
                                                    <button type="submit" class="btn btn-accept btn-sm">Duyệt</button>
                                                <?php endif; ?>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php } else {
                            echo '<tr><td colspan="4">Không tìm thấy.</td></tr>';
                        } ?>
                    </tbody>
                </table>
                <ul class="user-list">
                    <?php
                    $stt = [
                        'active' => 'Đang hoạt động',
                        'pending' => 'Đang chờ duyệt',
                        'inactive' => 'Dừng'
                    ];
                    foreach ($affiliates as $affiliate): ?>
                        <?php
                        $affiliate_id = $affiliate->affiliate_id;
                        $user_id = $affiliate->user_id;
                        $user_info = get_userdata($user_id);
                        $affiliate_status = $affiliate->status;
                        ?>
                        <li>
                            <div class="c-flex-row">
                                <div class="c-flex-col user-info">
                                    <span>
                                        #(<?= $affiliate_id; ?>) <?= esc_html($user_info->display_name); ?>
                                    </span>
                                    <span class="caption">
                                        <?= esc_html($user_info->user_email); ?>
                                    </span>
                                </div>
                                <div class="permissions-status permissions-status-<?= $affiliate_status; ?>">
                                    <span><?= $stt[$affiliate_status]; ?></span>
                                </div>
                            </div>
                            <div class="permissions-action">
                                <?php if ($affiliate_status === 'active'): ?>
                                    <a class="btn btn-info btn-sm" href="?user_id=<?= $user_id; ?>">Cấp quyền</a>
                                    <a class="btn btn-inactive btn-sm" href="?user_id=<?= $user_id; ?>&action=inactive">Dừng
                                        hoạt động</a>
                                <?php else: ?>
                                    <a class="btn btn-accept btn-sm" href="?user_id=<?= $user_id; ?>&action=active">Duyệt</a>
                                <?php endif; ?>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    </div>
</div>
<script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>
<script>
    jQuery(document).ready(function($) {
        let lastChecked = null;

        function toggleBulkPermissionToolbox() {
            let isAnyChecked = $(".user-checkbox:checked").length > 0;
            $("#bulk-permission-toolbox").toggle(isAnyChecked);
        }

        $(document).on("change", ".user-checkbox", function() {
            let allChecked = $(".user-checkbox").length === $(".user-checkbox:checked").length;
            $("#select-all-users").prop("checked", allChecked);
            toggleBulkPermissionToolbox();
        });

        $(document).on("change", "#select-all-users", function() {
            $(".user-checkbox").prop("checked", $(this).is(":checked"));
            toggleBulkPermissionToolbox();
        });

        $(document).on("click", ".user-checkbox", function(e) {
            if (lastChecked && e.shiftKey) {
                let checkboxes = $(".user-checkbox");
                let start = checkboxes.index(this);
                let end = checkboxes.index(lastChecked);
                let min = Math.min(start, end);
                let max = Math.max(start, end);
                let isChecked = lastChecked.checked;
                checkboxes.slice(min, max + 1).prop("checked", isChecked);
            }
            lastChecked = this;
            toggleBulkPermissionToolbox();
        });

        function processUserAction(actionType) {
            let selectedUsers = $(".user-checkbox:checked").map(function() {
                return $(this).data("user-id");
            }).get();

            if (selectedUsers.length === 0) {
                alert("Vui lòng chọn ít nhất một người dùng!");
                return;
            }

            let args = {
                action: "bulk_user_permission",
                action_type: actionType,
                user_ids: selectedUsers
            };

            if (actionType === 'change-group') {
                let selectedGroup = $("input[name='bulk-group-option']:checked").val();
                args.group = selectedGroup;
            }

            $.ajax({
                url: woocommerce_params.ajax_url,
                type: "POST",
                data: args,
                beforeSend: function() {
                    $("#main").block({
                        message: null,
                        overlayCSS: {
                            background: "#fff",
                            opacity: 0.6
                        }
                    });
                },
                success: function(response) {
                    alert(response.success ? "Thao tác thành công!" : "Lỗi: " + response.data);
                    location.reload();
                },
                complete: function() {
                    $("#main").unblock();
                }
            });
        }

        $(document).on("click", "#grant-permission", function() {
            processUserAction("grant");
        });

        $(document).on("click", "#remove-permission", function() {
            processUserAction("remove");
        });

        $(document).on("click", "#apply-bulk-permission", function() {
            let actionType = $("input[name='bulk-permission-option']:checked").val();
            if (!actionType) {
                alert("Vui lòng chọn một hành động!");
                return;
            }
            processUserAction(actionType);
        });

        $(document).on("click", "#export-excel", function() {
            let data = [];
            $(".user-checkbox:checked").each(function() {
                let userId = $(this).data("user-id");
                let userName = $(this).data("name");
                let userEmail = $(this).data("email");
                let groupId = $(this).data("group-id");
                let status = $(this).data("aff-status");
                if (userId) {
                    data.push({
                        "ID": userId,
                        "Tên": userName,
                        "Email": userEmail,
                        "GroupID": groupId,
                        "Status AFF": status
                    });
                }
            });

            if (data.length === 0) {
                alert("Không có dữ liệu để xuất!");
                return;
            }

            let ws = XLSX.utils.json_to_sheet(data);
            let wb = XLSX.utils.book_new();
            XLSX.utils.book_append_sheet(wb, ws, "Users");
            XLSX.writeFile(wb, "user_data.xlsx");
        });

        $(document).on("click", "#import-button", function(e) {
            let fileInput = $("#import-file")[0];
            let file = fileInput.files[0];
            if (!file) {
                alert("Vui lòng chọn file trước khi nhập!");
                return;
            }

            let reader = new FileReader();
            reader.onload = function(event) {
                let data = new Uint8Array(event.target.result);
                let workbook = XLSX.read(data, {
                    type: "array"
                });

                let sheetName = workbook.SheetNames[0];
                let sheet = workbook.Sheets[sheetName];
                let jsonData = XLSX.utils.sheet_to_json(sheet);

                if (jsonData.length === 0) {
                    alert("File không có dữ liệu hợp lệ!");
                    return;
                }

                let tableHtml = "<table border='1'><tr><th>ID</th><th>Tên</th><th>Email</th><th>GroupID</th><th>Status AFF</th></tr>";
                jsonData.forEach(row => {
                    tableHtml += `<tr>
                        <td>${row.ID || ''}</td>
                        <td>${row.Tên || ''}</td>
                        <td>${row.Email || ''}</td>
                        <td>${row.GroupID || ''}</td>
                        <td>${row["Status AFF"] || ''}</td>
                    </tr>`;
                });
                tableHtml += "</table>";
                console.log(JSON.stringify(jsonData));
                $("#import-table").html(tableHtml);
                $("#imported-user").val(JSON.stringify(jsonData));
                $("#import-form").show();
            };
            reader.readAsArrayBuffer(file);
        });
    });
</script>
<div id="import" style="padding:40px;width:1400px;text-align:center" class="lightbox-by-id lightbox-content lightbox-white mfp-hide">
    <h3>Nhập file</h3>
    <input type="file" id="import-file" accept=".csv, .xlsx">
    <button class="btn-accept" id="import-button">Import</button>
    <p id="import-status"></p>
    <form method="POST" id="import-form" style="display: none;">
        <input type="hidden" id="imported-user" name="imported-user" value="" />
        <button class="btn-accept import">Nhập dữ liệu</button>
    </form>
    <div id="import-table"></div>
</div>
<div id="bulk-permission-toolbox" style="display: none; position: fixed; left: 10%; top: 600px; background: white; padding: 15px; border: 1px solid #ccc; box-shadow: 0px 0px 10px rgba(0,0,0,0.1);">
    <button id="export-excel" style="width:100%;padding:0" class="btn btn-accept btn-md">Xuất Excel</button>
    <h4>Quản lý quyền hàng loạt</h4>
    <label><input type="radio" name="bulk-permission-option" value="approve"> Duyệt tài khoản</label>
    <label><input type="radio" name="bulk-permission-option" value="reject"> Hủy quyền</label>
    <label>
        <input type="checkbox" id="change-group-checkbox" name="bulk-permission-option" value="change-group"> Đổi nhóm
    </label>
    <?php
    $groups = get_terms([
        'taxonomy'   => 'user_group',
        'hide_empty' => false,
    ]);
    ?>
    <div id="bulk-group-container" style="margin-top: 10px; display: none;">
        <?php foreach ($groups as $group) : ?>
            <label>
                <input type="radio" name="bulk-group-option" value="<?= esc_attr($group->term_id); ?>">
                <?= esc_html($group->name); ?>
            </label>
        <?php endforeach; ?>
    </div>
    <button id="apply-bulk-permission" class="button button-secondary">Áp dụng</button>
</div>