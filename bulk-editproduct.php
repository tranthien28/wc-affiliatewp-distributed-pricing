<?php
$mobile = wp_is_mobile();
$current_cat = $_GET['cat'] ?? '';

$args = [
    'post_status'    => 'publish',
    'post_type'      => ['product', 'product_variation'],
    'posts_per_page' => 10,
    'facetwp'         => true,
];

if ($current_cat) {
    if ($current_cat === 'allow') {
        $args['post__in'] = $all_product_ids; // Lọc các sản phẩm đã được cấp
        $heading = "Được cấp riêng ( " . count($all_product_ids) . ' ) ';
    } else {
        // Nếu có danh mục cụ thể, lọc theo danh mục đó
        $commission = isset($categories_with_permission[$current_cat]) ? $categories_with_permission[$current_cat] : 0;
        if ($commission > 0) {
            $category = get_term($current_cat, 'product_cat');
            $args['tax_query'] = [
                [
                    'taxonomy' => 'product_cat',
                    'field'     => 'id',
                    'terms'     => $current_cat,
                    'operator'  => 'IN',
                    'include_children' => true, // Không bao gồm các sản phẩm con của danh mục
                ],
            ];
            $heading = "Danh mục: " . esc_html($category->name) . ' (' . esc_html($commission . '%') . ')';
        }
    }
}

$query = new WP_Query($args);

?>
<div class="row dashboard-product">
    <div class="large-3 col">
        <div class="dashboard-filter">
            <?php
            require_once 'admin/export.php';
            ?>
        </div>
    </div>
    <div class="large-9 col">
        <div class="dashboard-table">
            <div class="product-tab-nav">
                <div class="category <?= !$current_cat ? "active" : ""; ?>">
                    <a href="/affiliate-admin?user_id=<?= $user; ?>&tab=products">Tất cả sản phẩm</a>
                </div>
                <div class="category <?= $current_cat === "allow" ? "active" : ""; ?>">
                    <a href="<?= esc_url(add_query_arg('cat', 'allow')); ?>">Đã được cấp riêng (
                        <?= count($all_product_ids); ?> )</a>
                </div>
                <?php foreach ($categories_with_permission as $category_id => $commission): ?>
                    <?php
                    if ($commission > 0):
                        $category = get_term($category_id, 'product_cat');
                    ?>
                        <div class="category <?= (int)$current_cat === (int)$category_id ? 'active' : '' ?>">
                            <a href="<?= esc_url(add_query_arg('cat', $category_id)); ?>"><?= esc_html($category->name); ?> (
                                <?= esc_html($commission . '%'); ?> )</a>
                        </div>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
            <div class="dashboard-table-header">
                <span><?= $heading; ?></span>
                <div class="dashboard-table-search">
                    <?= facetwp_display('facet', 'search'); ?>
                </div>
            </div>
            <div class="toolbar">
                <div class="select-perpage">
                    <?= facetwp_display('facet', 'perpage'); ?>
                </div>
            </div>
            <?php if (!$mobile) { ?>
                <table cellpadding="10" cellspacing="0">
                    <thead>
                        <tr>
                            <th style="width:40px;"><input type="checkbox" id="select-all-products"></th>
                            <th>Tên sản phẩm</th>
                            <th>Giá Gốc</th>
                            <th>Loại giảm</th>
                            <th>Giá cấp cho AFF</th>
                        </tr>
                    </thead>
                    <tbody class="facetwp-template">
                        <?php if ($query->have_posts()) : ?>
                            <?php while ($query->have_posts()) : $query->the_post();

                                $parent_product_id = get_the_ID(); // Đổi tên cho rõ ràng
                                $product = wc_get_product($parent_product_id);
                                if (!$product) continue;

                                $items = $product->is_type('variable')
                                    ? array_map('wc_get_product', $product->get_children())
                                    : [$product];

                                foreach ($items as $item) :
                                    if (!$item) continue;

                                    $current_id = $item->get_id();
                                    $is_variation = $item->is_type('variation');
                                    $parent_id = $is_variation ? $item->get_parent_id() : $current_id;

                                    $sku = $item->get_sku();
                                    $price = (int) $item->get_price();
                                    $thumbnail = wp_get_attachment_url($item->get_image_id()) ?: get_the_post_thumbnail_url($parent_id, 'thumbnail');
                                    $link = get_permalink($parent_id);
                                    $title = $item->get_name();

                                    // Lấy lại danh mục và commission dựa trên parent_id
                                    $terms = wp_get_post_terms($parent_id, 'product_cat');
                                    $cat_ids = wp_list_pluck($terms, 'term_id');
                                    $term_names = wp_list_pluck($terms, 'name');
                                    $categories = implode(', ', array_map('esc_html', $term_names));

                                    $commission = 0;
                                    foreach ($cat_ids as $cat_id) {
                                        if (!empty($categories_with_permission[$cat_id])) {
                                            $commission = $categories_with_permission[$cat_id];
                                            break;
                                        }
                                    }

                                    // Xác định giá hiển thị và lý do
                                    $reason = '';
                                    $display_price = '';
                                    $group = '';

                                    if (isset($allow_product_list[$current_id])) {
                                        $reason = 'Cấp riêng';
                                        $display_price = $allow_product_list[$current_id];
                                        $group = 'allow';
                                    } elseif (!empty($group_product[$current_id])) {
                                        $reason = 'Nhóm: ' . $user_groups[0]->name;
                                        $display_price = $group_product[$current_id];
                                        $group = 'group';
                                    } elseif ($commission > 0) {
                                        $group = 'cat';
                                        $reason = "Danh mục: {$categories} ({$commission}%)";
                                        $display_price = $price * (1 - $commission / 100);
                                    }
                            ?>
                                    <tr>
                                        <td><input type="checkbox" class="product-checkbox" data-product-id="<?= esc_attr($current_id); ?>"></td>
                                        <td class="product-info-col">
                                            <a class="product-info" href="<?= esc_url($link); ?>" target="_blank" title="<?= esc_attr($title); ?>">
                                                <img src="<?= esc_url($thumbnail); ?>" alt="<?= esc_attr($title); ?>" width="72" height="72">
                                                <div>
                                                    <p><?= esc_html($title); ?></p>
                                                    <small>SKU: <?= esc_html($sku); ?></small>
                                                </div>
                                            </a>
                                        </td>
                                        <td><?= wc_price($price); ?></td>
                                        <td><?= esc_html($reason); ?></td>
                                        <td>
                                            <div class="action-list">
                                                <div class="action <?= $display_price > 0 ? 'has-value' : '' ?>">
                                                    <input type="text" name="product_<?= esc_attr($current_id) ?>" class="update-price-input"
                                                        placeholder="Nhập giá mới ..." value="<?= esc_attr($display_price) ?>"
                                                        data-currentValue="<?= esc_attr($display_price) ?>" min="0" max="<?= $price; ?>" />
                                                    <button class="update-percentage action-update" data-product-id="<?= esc_attr($current_id) ?>">
                                                        <img src="<?= THEME_URL ?>/assets/icon/action-edit.svg" alt="icon">
                                                    </button>
                                                </div>
                                                <span class="remove-product btn btn-sm btn-danger" data-group="<?= $group; ?>"
                                                    data-check="<?= $display_price ? 'yes' : '' ?>" data-product-id="<?= esc_attr($current_id); ?>">Xóa</span>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endwhile; ?>
                        <?php endif; ?>

                    </tbody>
                </table>
            <?php } else { ?>
                <ul class="statistic-list-mb">
                    <?php if ($query->have_posts()) : ?>
                        <?php while ($query->have_posts()) : $query->the_post(); ?>
                            <?php

                            $parent_product_id = get_the_ID(); // Đổi tên cho rõ ràng
                            $product = wc_get_product($parent_product_id);
                            if (!$product) continue;

                            $items = $product->is_type('variable')
                                ? array_map('wc_get_product', $product->get_children())
                                : [$product];

                            foreach ($items as $item) :
                                if (!$item) continue;

                                $current_id = $item->get_id();
                                $is_variation = $item->is_type('variation');
                                $parent_id = $is_variation ? $item->get_parent_id() : $current_id;

                                $sku = $item->get_sku();
                                $price = (int) $item->get_price();
                                $thumbnail = wp_get_attachment_url($item->get_image_id()) ?: get_the_post_thumbnail_url($parent_id, 'thumbnail');
                                $link = get_permalink($parent_id);
                                $title = $item->get_name();

                                // Lấy lại danh mục và commission dựa trên parent_id
                                $terms = wp_get_post_terms($parent_id, 'product_cat');
                                $cat_ids = wp_list_pluck($terms, 'term_id');
                                $term_names = wp_list_pluck($terms, 'name');
                                $categories = implode(', ', array_map('esc_html', $term_names));

                                $commission = 0;
                                foreach ($cat_ids as $cat_id) {
                                    if (!empty($categories_with_permission[$cat_id])) {
                                        $commission = $categories_with_permission[$cat_id];
                                        break;
                                    }
                                }

                                // Xác định giá hiển thị và lý do
                                $reason = '';
                                $display_price = '';
                                $group = '';

                                if (isset($allow_product_list[$current_id])) {
                                    $reason = 'Cấp riêng';
                                    $display_price = $allow_product_list[$current_id];
                                    $group = 'allow';
                                } elseif (!empty($group_product[$current_id])) {
                                    $reason = 'Nhóm: ' . $user_groups[0]->name;
                                    $display_price = $group_product[$current_id];
                                    $group = 'group';
                                } elseif ($commission > 0) {
                                    $group = 'cat';
                                    $reason = "Danh mục: {$categories} ({$commission}%)";
                                    $display_price = $price * (1 - $commission / 100);
                                }


                            ?>
                                <li>
                                    <div class="product-info">
                                        <img src="<?= esc_url($thumbnail); ?>" alt="<?= esc_attr($title); ?>" width="72" height="72">
                                        <div>
                                            <p><?= esc_html($title); ?></p>
                                            <small>SKU: <?= esc_html($sku); ?></small>
                                        </div>
                                    </div>
                                    <div class="statistic-action">
                                        <div class="statistic-update-price">
                                            <span class="label"><?= esc_html($reason); ?></span>
                                        </div>
                                        <div class="action <?= $display_price > 0 ? 'has-value' : '' ?>">
                                            <input type="text" placeholder="Nhập giá mới ..." name="product_<?= esc_attr($product_id) ?>"
                                                value="<?= esc_attr($display_price) ?>" data-currentValue="<?= esc_attr($display_price) ?>"
                                                min="0" max="<?= $price; ?>" />
                                            <button class="update-percentage action-update" data-product-id="<?= esc_attr($product_id) ?>">
                                                <img src="<?= THEME_URL ?>/assets/icon/action-edit.svg" alt="icon">
                                            </button>
                                        </div>
                                    </div>
                                </li>
                            <?php endforeach; ?>
                        <?php endwhile; ?>
                    <?php else : ?>
                        <li>Không tìm thấy sản phẩm</li>
                    <?php endif; ?>
                </ul>
            <?php
            }
            wp_reset_postdata();
            echo facetwp_display('facet', 'pagination');
            ?>
        </div>
    </div>
</div>
<div id="bulk-price-toolbox"
    style="display: none;padding:24px; position: fixed; left: 10%; top: 400px; background: white; padding: 15px; box-shadow: 0px 0px 10px rgba(0,0,0,0.1);">
    <h4>Cập nhật giá hàng loạt</h4>
    <label><input type="radio" name="bulk-price-option" value="100000"> 100,000đ</label>
    <label><input type="radio" name="bulk-price-option" value="150000"> 150,000đ</label>
    <label><input type="radio" name="bulk-price-option" value="200000"> 200,000đ</label>
    <label><input type="radio" name="bulk-price-option" value="250000"> 250,000đ</label>
    <label><input type="radio" name="bulk-price-option" value="custom"> Tùy chỉnh</label>
    <input type="text" id="custom-price-input" style="display:none;" placeholder="Nhập giá mới">
    <button id="apply-bulk-price" class="button button-secondary"
        data-type="<?= isset($_GET['user_id']) ? "user_id" : "group_id"; ?>"
        data-id="<?= isset($_GET['user_id']) ? $_GET['user_id'] : $_GET['group_id']; ?>">Áp dụng</button>
</div>