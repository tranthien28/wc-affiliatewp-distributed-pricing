<ul class="statistic-list-mb">
    <?php
    if ($query->have_posts()) {
        while ($query->have_posts()) {
            $query->the_post();
            $product_id = get_the_ID();
            $product = wc_get_product($product_id);

            if (!$product) continue;

            $items = $product->is_type('variable')
                ? array_map('wc_get_product', $product->get_children())
                : [$product];

            foreach ($items as $item) {
                if (!$item) continue;

                $is_variation = $item->is_type('variation');
                $parent_id = $is_variation ? $item->get_parent_id() : $product_id;
                $current_id = $item->get_id();

                $image_url = wp_get_attachment_url($item->get_image_id()) ?: get_the_post_thumbnail_url($parent_id, 'thumbnail');
                $product_url = get_permalink($current_id);
                $sku = $item->get_sku() ?: wc_get_product($parent_id)->get_sku();
                $product_price = (int) $item->get_price();
                $title = $item->get_name();

                if ($current_cat) {
                    $data_group = 'allow';
                    $commission_percentage = $categories_with_permission[$current_cat] ?? 0;
                    $aff_price = $product_price * (1 - ($commission_percentage / 100));
                } else {
                    $aff_price = $allow_product_list[$current_id] ?? ($group_product[$current_id] ?? 0);
                    $data_group = isset($allow_product_list[$current_id]) ? 'allow' : $group_id;
                }

                $saved_price = $group_prices[$current_id] ?? ($allow_product_price[$current_id] ?? '');
                $profit = floatval($saved_price ?: $product_price) - floatval($aff_price);
    ?>
                <li>
                    <div class="product-info">
                        <img src="<?= esc_url($image_url); ?>" alt="<?= esc_attr($title); ?>" width="72" height="72">
                        <div>
                            <p><?= esc_html($title); ?></p>
                            <small>SKU: <?= esc_html($sku); ?></small>
                        </div>
                        <img src="<?= THEME_URL ?>/assets/icon/copy-2.svg" alt="edit"
                            data-copy="<?= esc_url($product_url . '?ref=' . $affiliate_id); ?>" class="copy-link">
                    </div>
                    <div class="statistic-details">
                        <div class="statistic-block">
                            <span>Giá gốc</span>
                            <p><?= wc_price($product_price); ?></p>
                        </div>
                        <div class="divider"></div>
                        <div class="statistic-block">
                            <span>Giá được cấp</span>
                            <p><?= wc_price($aff_price); ?></p>
                        </div>
                    </div>
                    <div class="statistic-action">
                        <div class="action <?= $saved_price ? "save-price" : ""; ?>">
                            <input class="update-price-input" type="text" placeholder="Nhập giá mới..."
                                name="discounted_price_<?= esc_attr($current_id); ?>"
                                value="<?= esc_attr($saved_price); ?>"
                                min="<?= esc_attr($aff_price); ?>"
                                max="<?= esc_attr($product_price); ?>"
                                data-currentValue="<?= esc_attr($saved_price ?: $aff_price); ?>"
                                data-group="<?= esc_attr($data_group); ?>" />
                            <button class="action-update update-price" data-product-id="<?= esc_attr($current_id); ?>">
                                <img src="<?= THEME_URL ?>/assets/icon/action-edit.svg" alt="icon">
                            </button>
                        </div>
                        <div style="text-align:left" class="profit" data-profit="<?= esc_attr($profit); ?>">
                            Nhận: <span><?= wc_price($profit); ?></span>
                        </div>
                    </div>
                </li>
    <?php
            }
            wp_reset_postdata();
        }
        facetwp_display('facet', 'pagination');
    } else {
        echo '<li style="text-align: center;">Không có sản phẩm nào.</li>';
    }
    ?>
</ul>