<?php

if (isset($_POST['submit_new_group']) && !empty($_POST['new_group_name'])) {
    if (is_admin() && ! defined('DOING_AJAX'))
        return;
    if (!current_user_can('manage_options')) {
        wp_die("Bạn không có quyền thực hiện thao tác này.");
    }
    $group_name = sanitize_text_field($_POST['new_group_name']);
    $result = wp_insert_term($group_name, 'user_group');
    if (is_wp_error($result)) {
        echo '<script>alert("Lỗi: ' . esc_js($result->get_error_message()) . '");</script>';
    } else {
        echo '<script>alert("Nhóm đã được thêm thành công!");</script>';
    }
}

?>
<div id="aff-admin-group">
    <a href="#add_group" class="open-lightbox withdraw-btn btn btn-accept btn-md">Thêm nhóm mới</a>
    <div id="add_group" class="lightbox-by-id lightbox-content lightbox-white mfp-hide">
        <div id="acf_form_wrapper" class="form-withdraw">
            <h3>Thêm Nhóm Mới</h3>
            <form method="POST">
                <input type="text" name="new_group_name" placeholder="Nhập tên nhóm" required>
                <button type="submit" name="submit_new_group" class="btn btn-primary">Tạo Nhóm</button>
            </form>
        </div>
    </div>
    <div class="dashboard-table">
        <div class="dashboard-table-wrapper">
            <div class="dashboard-table-container">
                <table cellspacing="0" cellpadding="10" style="border-collapse: collapse; width: 100%;">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nhóm</th>
                            <th style="text-align: center;">Số thành viên</th>
                            <th style="text-align: center;">Số sản phẩm</th>
                            <th style="text-align: right;">Hành động</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $groups = get_terms([
                            'taxonomy'   => 'user_group',
                            'hide_empty' => false
                        ]);
                        foreach ($groups as $group) :
                            $users_in_group = get_objects_in_term($group->term_id, 'user_group');
                            $member_count = !is_wp_error($users_in_group) ? count($users_in_group) : 0;
                            $product_group = get_product_group($group->term_id);
                        ?>
                            <tr>
                                <td><?= $group->term_id; ?></td>
                                <td>
                                    <div class="c-flex-col user-info">
                                        <span><?= esc_html($group->name); ?></span>
                                    </div>
                                </td>
                                <td style="text-align: center;" class="permissions-status">
                                    <span><?= esc_html($member_count); ?></span>
                                </td>
                                <td style="text-align: center;" class="group">
                                    <span><?= esc_html(count($product_group)); ?></span>
                                </td>
                                <td style="text-align: right;">
                                    <div class="permissions-action">
                                        <a class="btn btn-info btn-sm"
                                            href="/affiliate-admin?tab=group&group_id=<?= esc_attr($group->term_id); ?>">Chỉnh
                                            sản phẩm</a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<script>
    jQuery(document).ready(function($) {
        $('.open-lightbox').lazyMagnificPopup({
            type: 'inline',
            midClick: true,
            closeBtnInside: true
        });

        $(document).on("click", ".withdraw-btn", function() {

        });
    });
</script>
<style>
    #acf_form_wrapper {
        max-width: 600px;
        margin: 0 auto;
        padding: 20px;
        background: white;
        border-radius: 10px;
    }
</style>