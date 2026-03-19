<table>
    <thead>
        <tr>
            <th><input type="checkbox" id="select-all-products"></th>
            <th class="product-info-row"><span>Sản phẩm</span></th>
            <th style="text-align: center;"><span>Giá niêm yết</span></th>
            <th style="text-align: center;"><span>Giá được cấp</span></th>
            <th style="text-align: left; width: 180px;"><span>Giá bạn muốn bán</span></th>
        </tr>
    </thead>
    <tbody class="facetwp-template">
        <?php if ($query && $query->have_posts()) {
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

                    $title = $item->get_name();
                    $sku = $item->get_sku() ?: wc_get_product($parent_id)->get_sku();
                    $product_price = (int) $item->get_price();
                    $image_url = wp_get_attachment_url($item->get_image_id()) ?: get_the_post_thumbnail_url($parent_id, 'thumbnail');

                    $product_url = get_permalink($current_id);
                    $share_url = add_query_arg('ref', $affiliate_id, $product_url);

                    if (isset($allow_product_list[$current_id])) {
                        $data_group = 'allow';
                        $aff_price = $allow_product_list[$current_id];
                        $lable = "<span class='each'>Cấp riêng</span>";
                    } elseif (isset($group_product[$current_id])) {
                        $aff_price = $group_product[$current_id];
                        $data_group = $group_id;
                        $lable = "<span class='each'>Cấp riêng</span>";
                    } else {
                        $data_group = 'allow';
                        $commission_percentage = $categories_with_permission[$current_cat] ?? 0;
                        $aff_price = $product_price * (1 - ($commission_percentage / 100));
                    }

                    $saved_price = $group_prices[$current_id] ?? ($allow_product_price[$current_id] ?? '');
                    $profit = floatval($saved_price ?: $product_price) - floatval($aff_price);

        ?>
                    <tr>
                        <td><input type="checkbox" class="product-checkbox" data-product-id="<?= esc_attr($current_id); ?>"></td>
                        <td class="product-info-col has-copy">
                            <a title="<?= esc_attr($title); ?>" class="product-info" target="_blank" href="<?= esc_url($product_url); ?>">
                                <img src="<?= esc_url($image_url); ?>" alt="<?= esc_attr($title); ?>" width="72" height="72">
                                <div style="position:relative">
                                    <p><?= esc_html($title); ?></p>
                                    <small>SKU: <?= esc_html($sku); ?></small>
                                    <?= $lable; ?>
                                </div>
                            </a>
                            <img src="<?= THEME_URL ?>/assets/icon/copy-2.svg" alt="copy" data-copy="<?= esc_url($share_url); ?>" class="copy-link">
                        </td>
                        <td style="text-align: center;">
                            <span><?= wc_price($product_price); ?></span>
                        </td>
                        <td style="text-align: center;">
                            <span><?= wc_price($aff_price); ?></span>
                        </td>
                        <td style="text-align: center;">
                            <div class="action <?= $saved_price ? 'save-price' : ''; ?>">
                                <input class="update-price-input" type="text" placeholder="Nhập giá mới..."
                                    name="discounted_price_<?= esc_attr($current_id); ?>"
                                    value="<?= esc_attr($saved_price); ?>"
                                    min="<?= esc_attr($aff_price); ?>"
                                    max="<?= esc_attr($product_price); ?>"
                                    data-currentValue="<?= esc_attr($saved_price ?: $aff_price); ?>"
                                    data-group="<?= esc_attr($data_group); ?>" />
                                <button class="action-update update-price" data-product-id="<?= esc_attr($current_id); ?>">
                                    <img src="<?= THEME_URL ?>/assets/icon/action-edit.svg" alt="edit">
                                </button>
                            </div>
                            <div style="text-align:left" class="profit" data-profit="<?= esc_attr($profit); ?>">
                                Nhận: <span><?= wc_price($profit); ?></span>
                            </div>
                        </td>
                    </tr>
        <?php }
            }
            wp_reset_postdata();
        } else {
            echo '<tr><td colspan="5" style="text-align: center;">Không có sản phẩm nào</td></tr>';
        } ?>
    </tbody>
</table>
<?php if ($has_product) echo facetwp_display('facet', 'pagination'); ?>