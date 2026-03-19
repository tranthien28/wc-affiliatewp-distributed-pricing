<?php
$current_cat = $_GET['cat'] ?? '';

$allow_product_list = get_allow_product_list($user_id);
$group_product = get_product_group($group_id);
$group_product_ids = array_keys($group_product);
$group_prices = get_group_product_price($user_id);
$allow_product_price = get_allow_product_price($user_id);
$all_product_ids = array_unique(array_merge(array_keys($allow_product_list), $group_product_ids));
$categories_with_permission = get_category_commission($user_id);

$allowed_categories = [];
if (!empty($categories_with_permission)) {
    foreach ($categories_with_permission as $category_id => $commission) {
        if ($commission > 0) {
            $allowed_categories[] = (int) $category_id;
        }
    }
}

$mobile = wp_is_mobile();
$has_product = false;

$args = [
    'post_status'    => 'publish',
    'post_type'      => ['product', 'product_variation'],
    'posts_per_page' => 10,
    'orderby'        => 'date',
    'order'          => 'DESC',
    'facetwp'        => true,
];

if (!empty($current_cat)) {
    $commission = $categories_with_permission[$current_cat] ?? 0;
    if ($commission > 0) {
        $args['tax_query'] = [
            [
                'taxonomy'         => 'product_cat',
                'field'            => 'id',
                'terms'            => $current_cat,
                'operator'         => 'IN',
                'include_children' => false,
            ]
        ];
        $has_product = true;
    } else {
        echo "Bạn không có quyền";
    }
} elseif (!empty($all_product_ids)) {
    $args['post__in'] = $all_product_ids;
    $has_product = true;
}
$query = $has_product ? new WP_Query($args) : null;
?>
<div class="tab-products">
    <div class="dashboard-table">
        <div class="product-tab-nav">
            <div class="category <?= $current_cat ? '' : 'active'; ?>">
                <a href="/my-account/affiliate?tab=products">Cấp riêng</a>
            </div>
            <?php foreach ($allowed_categories as $category_id): ?>
                <?php
                $category = get_term($category_id, 'product_cat');
                if ($category && !is_wp_error($category)):
                    $commission = $categories_with_permission[$category_id] ?? 0;
                ?>
                    <div class="category <?= (int)$current_cat === (int)$category_id ? 'active' : '' ?>">
                        <a href="/my-account/affiliate?tab=products&cat=<?= $category_id; ?>">
                            <?= esc_html($category->name); ?> (<?= esc_html($commission . '%'); ?>)
                        </a>
                    </div>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>
        <div class="dashboard-table-header">
            <span>Thương hiệu</span>
            <div class="dashboard-table-search">
                <?= facetwp_display('facet', 'search'); ?>
            </div>
        </div>

        <div class="toolbar">
            <div class="dashboard-filter">
                <?= facetwp_display('facet', 'brand'); ?>
            </div>
            <div class="select-perpage">
                <?= facetwp_display('facet', 'perpage'); ?>
            </div>
        </div>
        <?php
        if ($mobile)
            require_once 'tab-product-mb.php';
        else
            require_once 'tab-product-pc.php';
        ?>
    </div>
</div>