<?php
$user_info = get_userdata($user);
$affiliate_id = affwp_get_affiliate_id($user);
$referral_code =  esc_url(home_url('?ref=' . $affiliate_id));
$user_groups = wp_get_object_terms($user, 'user_group');
$group_id = $user_groups[0]->term_id;

$group_product = get_product_group($group_id);
$group_product_ids = array_keys($group_product);
$allow_product_list = get_allow_product_list($user);
$all_product_ids = array_unique(array_merge(array_keys($allow_product_list), $group_product_ids));




$categories_with_permission = get_category_commission($user);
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
                    <span class="user-name">Nhóm: <?php foreach ($user_groups as $group) {
                                                        echo $group->name;
                                                    } ?></span>
                </div>
                <div class="referral-link">
                    <span>
                        <?= esc_html($referral_code); ?>
                    </span>
                    <img src="<?= THEME_URL ?>/assets/icon/copy-2.svg" alt="edit"
                        data-copy="<?= esc_html($referral_code); ?>" class="copy-link">
                </div>

            </div>
            <div class="aff-info">
                <span>Danh mục: <strong><?= count($categories_with_permission); ?></strong></span>
                <span>Cấp riêng: <strong><?= count($allow_product_list); ?></strong></span>
                <span>Nhóm: <strong><?= count($group_product_ids); ?></strong></span>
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
    <?php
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
    if ($_GET['tab'] === 'products') {
        require_once THEME_URI . '/woocommerce/myaccount/affiliate/bulk-editproduct.php';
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
                        <th style=" text-align: left;" class="no-checkbox">Tên danh mục</th>
                        <th style=" text-align: right;">Hoa hồng (%)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($categories as $category) {
                                $category_id = $category->term_id;
                                $commission_value = isset($categories_with_permission[$category_id]) ? $categories_with_permission[$category_id] : ''; ?>
                    <tr>
                        <td>
                            <a href="<?php echo esc_url(get_term_link($category->term_id, 'product_cat')); ?>"
                                target="_blank">
                                <?php echo esc_html($category->name); ?>
                            </a>
                        </td>
                        <td style="">
                            <div class="action-list">

                                <div class="action <?= $commission_value > 0 ? "has-value" : "" ?>">
                                    <?php
                                                $saved_percentage = isset($user_percentages[$product_id]) ? $user_percentages[$product_id] : '';
                                                ?>
                                    <input placeholder="Nhập % hoa hồng ..." type="text"
                                        data-currentValue="<?= esc_attr($commission_value) ?>"
                                        id="commission_<?= esc_attr($category_id) ?>"
                                        value="<?= esc_attr($commission_value) ?>" min="0" max="100"
                                        style="width: 100px;">
                                    <button class="save-button action-update"
                                        data-category-id="<?= esc_attr($category_id) ?>">
                                        <img src="<?= THEME_URL ?><?= false ? "/assets/icon/check-white.svg" : "/assets/icon/action-edit.svg" ?>"
                                            alt="icon">
                                    </button>
                                </div>
                                <span class="remove-category btn btn-sm btn-danger"
                                    data-check="<?= $commission_value >= 0 ? "yes" : ""  ?>"
                                    data-category-id="<?= esc_attr($category_id) ?>">Gỡ</span>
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
    $(document).on("click", ".remove-category", function(e) {
        e.preventDefault();
        let button = $(this),
            categoryId = button.data("category-id"),
            commissionValue = $('#commission_' + categoryId).val();

        if (!commissionValue) {
            alert("Không có dữ liệu để xóa");
            return;
        }

        if (confirm("Bạn có chắc chắn muốn gỡ danh mục này?")) {
            $.ajax({
                url: woocommerce_params.ajax_url,
                type: "POST",
                data: {
                    action: "remove_category",
                    user_id: <?= isset($user) ? esc_js($user) : ""; ?>,
                    category_id: categoryId,
                },
                beforeSend: function() {
                    $("#main").block({
                        message: null,
                        overlayCSS: {
                            background: "#fff",
                            opacity: 0.6
                        }
                    });
                    button.text("Đang xóa...");
                },
                success: function(response) {
                    if (response.success) {
                        button.closest("tr").remove();
                        alert("Đã gỡ danh mục");
                    }
                },
                error: function() {
                    alert("Có lỗi xảy ra. Vui lòng thử lại!");
                },
                complete: function() {
                    $("#main").unblock();
                    button.text("Xóa");
                }
            });
        }
    });

    function saveCommission(categoryId) {
        const commissionValue = $('#commission_' + categoryId).val();
        if (!commissionValue || commissionValue <= 0) {
            alert("Bạn chưa nhập %");
            return;
        }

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
                if (response.success) {
                    alert('Hoa hồng đã được lưu thành công!');
                } else {
                    alert('Đã xảy ra lỗi: ' + response.message);
                }
            },
            complete: function() {
                $("#main").unblock();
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