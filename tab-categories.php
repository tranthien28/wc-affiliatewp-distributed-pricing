<?php
$categories_with_permission = get_category_commission($user_id);
$user_prices = get_group_product_price($user_id);
$allowed_categories = [];
if (!empty($categories_with_permission)) {
    foreach ($categories_with_permission as $category_id => $commission) {
        if ($commission > 0) {
            $allowed_categories[] = $category_id;
        }
    }
}
?>
<div id="category-tabs">
    <div id="categories-with-access">
        <div class="category-title">
            <span>
                Danh mục được cấp
            </span>
        </div>
        <?php if (!empty($allowed_categories)): ?>
            <div class="table-container">
                <table style="width: 100%;">
                    <thead>
                        <tr>
                            <th style="text-align: left;" class="no-checkbox">Tên danh mục</th>
                            <th style="text-align: left;">Hoa hồng được cấp (%)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($allowed_categories as $category_id): ?>
                            <?php
                            $category = get_term($category_id, 'product_cat');
                            if ($category && !is_wp_error($category)):
                                $category_url = get_term_link($category, 'product_cat');
                                $commission = isset($categories_with_permission[$category_id]) ? $categories_with_permission[$category_id] : 0;
                            ?>
                                <tr>
                                    <td>
                                        <a href="<?php echo esc_url($category_url); ?>" target="_blank">
                                            <?php echo esc_html($category->name); ?>
                                        </a>
                                    </td>
                                    <td>
                                        <div class="action">
                                            <?php echo esc_html($commission . '%'); ?>
                                            <a href="/my-account/affiliate?tab=products&cat=<?php echo esc_attr($category_id); ?>">Chỉnh
                                                giá</a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <p style="text-align:center">Không có danh mục nào đã cấp quyền cho bạn.</p>
        <?php endif; ?>
    </div>
</div>
<?php
