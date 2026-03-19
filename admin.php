<?php
$user = isset($_GET['user_id']) ? sanitize_text_field($_GET['user_id']) : '';

if (!current_user_can('manage_affiliates'))
    return 'Bạn không có quyền truy cập nội dung này.';

if ($user && $user != 0 && !$_GET['action']) {
    $user_info = get_userdata($user);
    $affiliate_id = affwp_get_affiliate_id($user_info->ID);
    $referral_code =  esc_url(home_url('?ref=' . $user_info->user_login));
?>
    <div id="aff-admin">
        <div class="affiliate-header affiliate-header-admin">
            <div class="c-flex-row tab-container back-action">
                <a href="/affiliate-admin" class="btn btn-back">
                    <img src="<?= THEME_URL ?>/assets/icon/chevron-left-2.svg" alt="icon-back">
                    Trở lại
                </a>
                <div class="user-info">
                    <div class="c-flex-col">
                        <span class="user-name">Tên người dùng: <?= esc_html($user_info->display_name) ?></span>
                        <span class="user-email">Email: <?= esc_html($user_info->user_email) ?></span>
                    </div>
                    <div class="referral-link">
                        <span>
                            <?= esc_html($referral_code); ?>
                        </span>
                        <img src="<?= THEME_URL ?>/assets/icon/copy-2.svg" alt="edit"
                            data-copy="<?= esc_html($referral_code); ?>" class="copy-link">

                    </div>
                </div>
            </div>

            <div class="tab-container c-flex-col p-10">
                <div class="card-body card-body-row">
                    <?php
                    $qrCodeUrl = "https://api.qrserver.com/v1/create-qr-code/?size=1000x1000&data=" . urlencode($referral_code);
                    echo "<img src='$qrCodeUrl' id='qr-code' alt='QR Code'>";
                    ?>
                    <div class="card-actions">
                        <ul class="actions">
                            <li class="download-qr-admin">
                                <a href="javascript:void(0);">
                                    Tải QR
                                </a>
                            </li>
                        </ul>
                    </div>

                </div>
            </div>
        </div>
        <?php $saved_commissions = get_user_meta($user, 'category_commissions', true);
        $saved_commissions = !empty($saved_commissions) ? json_decode($saved_commissions, true) : [];
        $navs = [
            '' => 'Danh mục',
            'products' => 'Sản phẩm',
        ];
        $current_url = esc_url(remove_query_arg('tab'));
        ?>
        <div class="affiliate-header">
            <div class="tab-container">
                <ul class="tab">
                    <?php foreach ($navs as $key => $nav) {
                        $url = ($key === '') ? $current_url : esc_url(add_query_arg('tab', $key, $current_url));
                    ?>
                        <li
                            class="<?= (!isset($_GET['tab']) && $key === '') || (isset($_GET['tab']) && $_GET['tab'] === $key) ? 'active' : ""; ?>">
                            <a href="<?= $url; ?>"><?= $nav; ?></a>
                        </li>
                    <?php } ?>
                </ul>
            </div>
        </div>
        <?php
        12312
        if ($_GET['tab'] === 'products') {
            $user_prices = get_user_meta($user, 'product_prices', true);
            $args = array(
                'post_type'      => ['product', 'product_variation'],
                'posts_per_page' => 10,
                'orderby'        => 'date',
                'order'          => 'DESC',
                // 'meta_query'     => array(
                //     array(
                //         'key'     => '_price',
                //         'value'   => 0,
                //         'compare' => '>',
                //         'type'    => 'NUMERIC',
                //     ),
                // ),
                'facetwp' => true, // Nếu bạn sử dụng FacetWP
            );
            $query = new WP_Query($args);
            if ($query->have_posts()) {
        ?>
                <div class="dashboard-table">
                    <div class="dashboard-table-header">
                        <span>
                            Cấp theo sản phẩm
                        </span>
                        <div class="dashboard-table-search">
                            <?= facetwp_display('facet', 'search'); ?>
                        </div>
                    </div>
                    <div>
                        <?= facetwp_display('facet', 'categories'); ?>
                    </div>
                    <table cellpadding="10" cellspacing="0">
                        <thead>
                            <tr>
                                <th style="width:40px;"><input type="checkbox" id="select-all-products"></th>
                                <th>Tên sản phẩm</th>
                                <th>Giá Gốc</th>
                                <th>Giá cấp cho AFF</th>
                            </tr>
                        </thead>
                        <tbody class="facetwp-template">
                            <?php while ($query->have_posts()) { ?>
                                <?php $query->the_post();
                                $product_id = get_the_ID();
                                $product = wc_get_product($product_id);
                                $saved_price = isset($user_prices[$product_id]) ? $user_prices[$product_id] : null;
                                $product_price = $product->get_price() ?? 0;
                                // $discounted_price_formatted = wc_price($discounted_price);
                                $sku = $product->get_sku();
                                $product_url = get_permalink($product_id);
                                ?>
                                <tr>
                                    <td>
                                        <input type="checkbox" class="product-checkbox" data-product-id="<?= esc_attr($product_id); ?>">
                                    </td>
                                    <td class="product-info-col">
                                        <a class="product-info" target="_blank" href="<?= esc_url($product_url); ?>">
                                            <img src="<?= esc_url(get_the_post_thumbnail_url($product_id, 'thumbnail')); ?>"
                                                alt="<?= esc_attr(get_the_title()); ?>" width="72" height="72">
                                            <div>
                                                <p><?= get_the_title(); ?></p>
                                                <small>SKU: <?= esc_html($sku); ?></small>
                                            </div>
                                        </a>
                                    </td>
                                    <td><?= wc_price($product_price); ?></td>
                                    <td>
                                        <div class="action <?= $saved_price > 0 ? "has-value" : "" ?>">
                                            <input type="text" placeholder="Nhập giá mới ..." name="product_<?= esc_attr($product_id) ?>"
                                                value="<?= esc_attr($saved_price) ?>"
                                                data-currentValue="<?= esc_attr($saved_price) ?>" min="0" max="" class="update-price-input" />
                                            <button class="update-percentage action-update"
                                                data-product-id="<?= esc_attr($product_id) ?>">
                                                <img src="<?= THEME_URL ?><?= false ? "/assets/icon/check-white.svg" : "/assets/icon/action-edit.svg" ?>"
                                                    alt="icon">
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                    <ul class="statistic-list-mb">
                        <?php while ($query->have_posts()) { ?>
                            <?php $query->the_post();
                            $product_id = get_the_ID();
                            $product = wc_get_product($product_id);
                            $saved_price = isset($user_prices[$product_id]) ? $user_prices[$product_id] : null;
                            $product_price = $product->get_price() ?? 0;
                            // $discounted_price_formatted = wc_price($discounted_price);
                            $sku = $product->get_sku();
                            $product_url = get_permalink($product_id);
                            ?>
                            <li>
                                <div class="product-info">
                                    <img src="<?= esc_url(get_the_post_thumbnail_url($product_id, 'thumbnail')); ?>"
                                        alt="<?= esc_attr(get_the_title()); ?>" width="72" height="72">
                                    <div>
                                        <p><?= get_the_title(); ?></p>
                                        <small>SKU: <?= esc_html($sku); ?></small>
                                    </div>
                                </div>
                                <div class="statistic-action">
                                    <div class="statistic-update-price">
                                        <span class="label">Giảm (%)</span>
                                    </div>
                                    <div class="action <?= $saved_price > 0 ? "has-value" : "" ?>">
                                        <input type="text" placeholder="Nhập % ..." name="product_<?= esc_attr($product_id) ?>"
                                            value="<?= esc_attr($saved_price) ?>"
                                            data-currentValue="<?= esc_attr($saved_price) ?>" min="0" max="100" />
                                        <button class="update-percentage action-update" data-product-id="<?= esc_attr($product_id) ?>">
                                            <img src="<?= THEME_URL ?><?= false ? "/assets/icon/check-white.svg" : "/assets/icon/action-edit.svg" ?>"
                                                alt="icon">
                                        </button>
                                    </div>
                                </div>
                            </li>
                        <?php
                        }
                        ?>
                    </ul>
                </div>
            <?php
                wp_reset_postdata();
                echo facetwp_display('facet', 'pagination');
            }
            ?>
            <div id="bulk-price-toolbox" style="display: none;padding:24px; position: fixed; left: 10%; top: 600px; background: white; padding: 15px; box-shadow: 0px 0px 10px rgba(0,0,0,0.1);">
                <h4>Cập nhật giá hàng loạt</h4>
                <label><input type="radio" name="bulk-price-option" value="100000"> 100,000đ</label>
                <label><input type="radio" name="bulk-price-option" value="150000"> 150,000đ</label>
                <label><input type="radio" name="bulk-price-option" value="200000"> 200,000đ</label>
                <label><input type="radio" name="bulk-price-option" value="250000"> 250,000đ</label>
                <label><input type="radio" name="bulk-price-option" value="custom"> Tùy chỉnh</label>
                <input type="text" id="custom-price-input" style="display:none;" placeholder="Nhập giá mới">
                <button id="apply-bulk-price" class="button button-secondary">Áp dụng</button>
            </div>
            <script>
                jQuery(document).ready(function($) {
                    function save_new_price(productId) {
                        const newPirce = $('input[name="product_' + productId + '"]').val();
                        $.ajax({
                            url: woocommerce_params.ajax_url,
                            type: 'POST',
                            dataType: 'json',
                            data: {
                                action: 'update_product_price',
                                product_id: productId,
                                new_price: newPirce,
                                user_id: <?php echo esc_js($user); ?>
                            },
                            success: function(response) {
                                if (response.success) {
                                    alert('Đã cập nhật giá cho CTV');
                                } else {
                                    alert('Đã xảy ra lỗi: ' + response.message);
                                }
                            },
                            error: function(xhr, status, error) {
                                console.error('Error:', error);
                                alert('Đã xảy ra lỗi khi lưu dữ liệu.');
                            }
                        });
                    }
                    $(document).on('click', 'button.update-percentage', function() {
                        const productId = $(this).data('product-id');
                        save_new_price(productId);
                    });
                });
            </script>
            <?php
        } else {
            $number = 10;
            $paged = get_query_var('paged') ? absint(get_query_var('paged')) : 1;
            $offset = ($paged - 1) * $number;
            $categories = get_terms(array(
                'taxonomy' => 'product_cat',
                'hide_empty' => true,
                'number'     => $number,
                'offset'     => $offset,
            ));
            if (!empty($categories) && !is_wp_error($categories)) { ?>
                <div id="aff-admin-table">
                    <div class="dashboard-table show-mb">
                        <table style="width: 100%; border-collapse: collapse;">
                            <thead>
                                <tr>
                                    <th style=" text-align: left;">Tên danh mục</th>
                                    <th style=" text-align: right;">Hoa hồng (%)</th>
                                    <!-- <th style=" text-align: right;">Hành động</th> -->
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($categories as $category) {
                                    $category_id = $category->term_id;
                                    $commission_value = isset($saved_commissions[$category_id]) ? $saved_commissions[$category_id] : 0; ?>
                                    <tr>
                                        <td>
                                            <a href="<?php echo esc_url(get_term_link($category->term_id, 'product_cat')); ?>"
                                                target="_blank">
                                                <?php echo esc_html($category->name); ?>
                                            </a>
                                        </td>
                                        <!-- <td style="">
                                        <input placeholder="Nhập % ..." type="text" id="commission_<?= esc_attr($category_id) ?>" value="<?= esc_attr($commission_value) ?>" min="0" max="100" style="width: 100px;">
                                    </td> -->
                                        <td style="">
                                            <div class="action <?= $commission_value > 0 ? "has-value" : "" ?>">
                                                <?php
                                                $saved_percentage = isset($user_percentages[$product_id]) ? $user_percentages[$product_id] : ''; // lấy phần trăm hoa hồng nếu có
                                                ?>
                                                <input placeholder="Nhập % ..." type="text"
                                                    data-currentValue="<?= esc_attr($commission_value) ?>"
                                                    id="commission_<?= esc_attr($category_id) ?>"
                                                    value="<?= esc_attr($commission_value) ?>" min="0" max="100" style="width: 100px;">
                                                <!-- <input type="text" placeholder="Nhập % ..." name="product_<?= esc_attr($product_id) ?>"
                                            value="<?= esc_attr($saved_percentage) ?>"
                                            data-currentValue="<?= esc_attr($saved_percentage) ?>" min="0" max="100" /> -->
                                                <button class="save-button action-update"
                                                    data-category-id="<?= esc_attr($category_id) ?>">
                                                    <img src="<?= THEME_URL ?><?= false ? "/assets/icon/check-white.svg" : "/assets/icon/action-edit.svg" ?>"
                                                        alt="icon">
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php } ?>
                            </tbody>
                        </table>
                    </div>
                </div>
    </div>
<?php } else {
                echo  'Không có danh mục sản phẩm nào.';
            }
            $total_categories = wp_count_terms(array(
                'taxonomy'   => 'product_cat',
                'hide_empty' => true,
            ));
            $total_pages = ceil($total_categories / $number);
            if ($total_pages > 1) {
                echo '<div class="pagination">';
                for ($i = 1; $i <= $total_pages; $i++) {
                    echo '<a href="' . esc_url(get_pagenum_link($i)) . '" ' . ($i == $paged ? 'class="current"' : '') . '>' . $i . '</a> ';
                }
                echo '</div>';
            }
        }

?>
<script>
    jQuery(document).ready(function($) {
        function saveCommission(categoryId) {
            const commissionValue = $('#commission_' + categoryId).val();
            $.ajax({
                url: woocommerce_params.ajax_url,
                type: 'POST',
                dataType: 'json',
                data: {
                    action: 'save_commission',
                    category_id: categoryId,
                    commission: commissionValue,
                    user_id: <?php echo esc_js($user); ?>
                },
                success: function(response) {
                    if (response.success) {
                        alert('Hoa hồng đã được lưu thành công!');
                    } else {
                        alert('Đã xảy ra lỗi: ' + response.message);
                    }
                },
                error: function(xhr, status, error) {
                    console.error('Error:', error);
                    alert('Đã xảy ra lỗi khi lưu dữ liệu.');
                }
            });
        }
        $(document).on('click', 'button.save-button', function() {
            const categoryId = $(this).data('category-id');
            saveCommission(categoryId);
        });
    });
</script>
<?php
}

if (isset($_GET['user_id'], $_GET['action']) && current_user_can('manage_affiliates')) {
    $user_id = intval($_GET['user_id']);
    $action = sanitize_text_field($_GET['action']);
    $affiliate_id = affwp_get_affiliate_id($user_id);
    if ($affiliate_id) {
        if ($action === 'active') {
            affwp_set_affiliate_status($affiliate_id, 'active');
        } elseif ($action === 'inactive') {
            affwp_set_affiliate_status($affiliate_id, 'inactive');
        }
        wp_redirect(remove_query_arg(['user_id', 'action']));
        exit;
    } else {
        wp_die('Affiliate không tồn tại hoặc không hợp lệ.');
    }
}

if (!$user && !$_GET['action']) {
    $search_name = isset($_GET['_name']) ? sanitize_text_field($_GET['_name']) : '';
    $affiliates = affiliate_wp()->affiliates->get_affiliates(array(
        'number' => -1,
        'order' => 'DESC',
        'orderby' => 'affiliate_id',
        'fields' => 'all',
    ));

    if (!empty($search_name)) {
        $affiliates = array_filter($affiliates, function ($affiliate) use ($search_name) {
            $user_info = get_userdata($affiliate->user_id); // Lấy thông tin người dùng
            return stripos($user_info->display_name, $search_name) !== false; // Tìm kiếm theo tên gần đúng
        });
    }

    if (empty($affiliates))
        return 'Không có Affiliate nào trong hệ thống.';

?>
    <div id="aff-admin-table">
        <div class="dashboard-table show-mb">
            <div class="dashboard-table-header">
                <span>Người dùng</span>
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
                                <th style="text-align: center;">Trạng thái</th>
                                <th style="text-align: right;">Hành động</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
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
                                ?>
                                <tr>
                                    <td>
                                        <input type="checkbox" class="user-checkbox" data-user-id="<?= esc_attr($user_id); ?>">
                                    </td>
                                    <td>
                                        <div class="c-flex-col user-info">
                                            <span>
                                                #(<?= $affiliate_id; ?>) <?php echo esc_html($user_info->display_name); ?>
                                            </span>
                                            <span class="caption">
                                                <?php echo esc_html($user_info->user_email); ?>
                                            </span>
                                        </div>
                                    </td>
                                    <td style="text-align: center;"
                                        class="permissions-status permissions-status-<?= $affiliate_status; ?>">
                                        <span><?= $stt[$affiliate_status]; ?></span>

                                    </td>
                                    <td style="text-align: right;">
                                        <div class="permissions-action">
                                            <?php if ($affiliate_status === 'active'): ?>
                                                <a class="btn btn-info btn-sm" href="?user_id=<?= $user_id; ?>">Cấp quyền</a>
                                                <a class="btn btn-inactive btn-sm"
                                                    href="?user_id=<?= $user_id; ?>&action=inactive">Dừng hoạt động</a>
                                            <?php else: ?>
                                                <a class="btn btn-accept btn-sm"
                                                    href="?user_id=<?= $user_id; ?>&action=active">Duyệt</a>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <ul class="user-list">
                        <?php
                        $stt = [
                            'active' => 'Đang hoạt động',
                            'pending' => 'Đang chờ duyệt',
                            'inactive' => 'Dừng hoạt động'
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
                                            #(<?= $affiliate_id; ?>) <?php echo esc_html($user_info->display_name); ?>
                                        </span>
                                        <span class="caption">
                                            <?php echo esc_html($user_info->user_email); ?>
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
        <script>
            jQuery(document).ready(function($) {
                const STORAGE_KEY = "selected_users";

                function getSelectedUsers() {
                    let storedData = localStorage.getItem(STORAGE_KEY);
                    return storedData ? JSON.parse(storedData) : [];
                }

                function saveSelectedUsers(selectedUsers) {
                    localStorage.setItem(STORAGE_KEY, JSON.stringify(selectedUsers));
                }

                function restoreCheckedUsers() {
                    let selectedUsers = getSelectedUsers();
                    $(".user-checkbox").each(function() {
                        let userId = $(this).data("user-id");
                        if (selectedUsers.includes(userId)) {
                            $(this).prop("checked", true);
                        }
                    });

                    let allChecked = $(".user-checkbox").length === $(".user-checkbox:checked").length;
                    $("#select-all-users").prop("checked", allChecked);
                    toggleBulkPermissionToolbox();
                }

                function toggleBulkPermissionToolbox() {
                    let isAnyChecked = $(".user-checkbox:checked").length > 0;
                    $("#bulk-permission-toolbox").toggle(isAnyChecked);
                }

                $(document).on("change", ".user-checkbox", function() {
                    let selectedUsers = getSelectedUsers();
                    let userId = $(this).data("user-id");

                    if ($(this).is(":checked")) {
                        if (!selectedUsers.includes(userId)) {
                            selectedUsers.push(userId);
                        }
                    } else {
                        selectedUsers = selectedUsers.filter(id => id !== userId);
                    }

                    saveSelectedUsers(selectedUsers);
                    toggleBulkPermissionToolbox();
                });

                $(document).on("change", "#select-all-users", function() {
                    let selectedUsers = getSelectedUsers();

                    $(".user-checkbox").each(function() {
                        let userId = $(this).data("user-id");

                        if ($("#select-all-users").is(":checked")) {
                            if (!selectedUsers.includes(userId)) {
                                selectedUsers.push(userId);
                            }
                        } else {
                            selectedUsers = selectedUsers.filter(id => id !== userId);
                        }

                        $(this).prop("checked", $("#select-all-users").is(":checked"));
                    });

                    saveSelectedUsers(selectedUsers);
                    toggleBulkPermissionToolbox();
                });

                function processUserAction(actionType) {
                    let selectedUsers = getSelectedUsers();

                    if (selectedUsers.length === 0) {
                        alert("Vui lòng chọn ít nhất một người dùng!");
                        return;
                    }

                    $.ajax({
                        url: woocommerce_params.ajax_url,
                        type: "POST",
                        data: {
                            action: "bulk_user_permission",
                            action_type: actionType,
                            user_ids: selectedUsers
                        },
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
                            localStorage.removeItem(STORAGE_KEY); // Xóa danh sách sau khi thao tác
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

                // Khôi phục trạng thái checkbox sau khi tìm kiếm hoặc phân trang
                restoreCheckedUsers();
            });
        </script>
        <div id="bulk-permission-toolbox" style="display: none; position: fixed; left: 10%; top: 600px; background: white; padding: 15px; border: 1px solid #ccc; box-shadow: 0px 0px 10px rgba(0,0,0,0.1);">
            <h4>Quản lý quyền hàng loạt</h4>
            <div>Chọn hành động</div>
            <label><input type="radio" name="bulk-permission-option" value="approve"> Duyệt tài khoản</label>
            <label><input type="radio" name="bulk-permission-option" value="reject"> Hủy quyền</label>
            <button id="apply-bulk-permission" class="button button-secondary">Áp dụng</button>
        </div>

    <?php
}
    ?>
    <script>
        jQuery(document).ready(function($) {
            function updatePrices(extraPrice) {
                $(".product-checkbox:checked").each(function() {
                    let priceInput = $(this).closest("tr").find("input.update-price-input"),
                        basePrice = parseInt(priceInput.attr("min")) || 0,
                        maxPrice = parseInt(priceInput.attr("max")) || Number.MAX_SAFE_INTEGER,
                        finalPrice = basePrice + extraPrice;
                    if (finalPrice > maxPrice) {
                        finalPrice = maxPrice;
                    }
                    priceInput.val(formatNumber(finalPrice));
                    priceInput.data("raw", finalPrice);
                });
            }

            $(document).on("change", "#select-all-products", function() {
                $(".product-checkbox").prop("checked", this.checked);
                $("#bulk-price-toolbox").slideToggle(this.checked);
            });

            $(document).on("change", "input[name='bulk-price-option']", function() {
                let selectedValue = $(this).val();
                let extraPrice = selectedValue === "custom" ? parseInt($("#custom-price-input").val()) || 0 : parseInt(selectedValue);
                if (selectedValue !== "custom") {
                    $("#custom-price-input").slideUp();
                } else {
                    $("#custom-price-input").slideDown();
                }
                console.log(selectedValue);
                updatePrices(extraPrice);
            });

            // Khi nhập số tiền tuỳ chỉnh
            $(document).on("input", "#custom-price-input", function() {
                let extraPrice = parseInt($(this).val()) || 0;
                $("input[name='bulk-price-option'][value='custom']").prop("checked", true);
                updatePrices(extraPrice);
            });

            $(document).on("click", ".update-price", function() {
                let product_id = $(this).data("product-id"),
                    price_input = $(this).prev("input[name='discounted_price_" + product_id + "']"),
                    new_price = price_input.data("raw"),
                    min_price = parseFloat(price_input.attr("min")) || 0,
                    max_price = parseFloat(price_input.attr("max")) || Number.MAX_SAFE_INTEGER;

                if (!new_price) {
                    alert("Giá không được để trống.");
                    return;
                }

                if (new_price < min_price || new_price > max_price) {
                    alert("Giá phải nằm trong khoảng từ " + formatNumber(min_price) + " đến " + formatNumber(max_price) + ".");
                    return;
                }

                $.ajax({
                    url: woocommerce_params.ajax_url,
                    method: "POST",
                    data: {
                        action: "update_product_price",
                        product_id,
                        new_price
                    },
                    success: function(response) {
                        alert(response.success ? "Giá đã được cập nhật thành công!" : response.data.message);
                    },
                    error: function() {
                        alert("Có lỗi xảy ra khi gửi yêu cầu.");
                    }
                });

            });

            $(document).on("click", ".remove-product", function(e) {
                e.preventDefault();
                let button = $(this),
                    productId = button.data("product-id");

                if (confirm("Bạn có chắc chắn muốn xóa sản phẩm này?")) {
                    $.ajax({
                        url: woocommerce_params.ajax_url,
                        type: "POST",
                        data: {
                            action: "remove_user_product",
                            product_id: productId
                        },
                        beforeSend: function() {
                            button.text("Đang xóa...");
                        },
                        success: function(response) {
                            if (response.success) {
                                button.closest("tr").remove();
                            }
                        },
                        error: function() {
                            alert("Có lỗi xảy ra. Vui lòng thử lại!");
                        },
                        complete: function() {
                            button.text("Xóa");
                        }
                    });
                }
            });

            $(document).on("click", "#apply-bulk-price", function() {
                let updatedPrices = [];
                $(".product-checkbox:checked").each(function() {
                    let productId = $(this).data("product-id"),
                        priceInput = $(this).closest("tr").find("input.update-price-input"),
                        newPrice = parseInt(removeFormatting(priceInput.val())) || 0;

                    updatedPrices.push({
                        product_id: productId,
                        new_price: newPrice
                    });
                });

                if (updatedPrices.length === 0) {
                    alert("Vui lòng chọn ít nhất một sản phẩm!");
                    return;
                }

                $.ajax({
                    url: woocommerce_params.ajax_url,
                    type: "POST",
                    data: {
                        action: "bulk_update_prices",
                        prices: updatedPrices
                    },
                    beforeSend: function() {
                        $("#main").block({
                            message: null,
                            overlayCSS: {
                                background: "#fff",
                                opacity: 0.6
                            }
                        });
                        $("#apply-bulk-price").text("Đang cập nhật...").prop("disabled", true);
                    },
                    success: function(response) {
                        alert(response.success ? "Cập nhật giá thành công!" : "Lỗi cập nhật giá: " + response.data);
                    },
                    complete: function() {
                        $("#main").unblock();
                        $("#apply-bulk-price").text("Áp dụng").prop("disabled", false);
                    }
                });
            });

            function formatNumber(value) {
                return new Intl.NumberFormat("vi-VN").format(value);
            }

            function removeFormatting(value) {
                return value.replace(/\D/g, "");
            }

            function updatePriceInput(input) {
                let rawValue = removeFormatting(input.val());
                input.val(formatNumber(rawValue));
                input.data("raw", parseInt(rawValue, 10) || 0);
            }

            function formatAllPrices() {
                $("input.update-price-input").each(function() {
                    updatePriceInput($(this));
                });
            }

            formatAllPrices();

            $(document).on("input", "input.update-price-input", function() {
                $(this).val(removeFormatting($(this).val()));
            });

            $(document).on("blur", "input.update-price-input", function() {
                updatePriceInput($(this));
            });

            $(document).on("focus", "input.update-price-input", function() {
                $(this).val(removeFormatting($(this).val()));
            });

        });
    </script>