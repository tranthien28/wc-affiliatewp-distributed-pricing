<tr>
    <td>
        <input type="checkbox" class="product-checkbox" data-product-id="<?= esc_attr($product_id); ?>">
    </td>
    <td class="product-info-col has-copy">
        <a title="<?= $title; ?>" class="product-info" target="_blank" href="<?= esc_url($product_url); ?>">
            <img src="<?= esc_url($image_url); ?>" alt="<?= esc_attr($title); ?>"
                width="72" height="72">
            <div>
                <p><?= $title; ?></p>
                <small>SKU: <?= esc_html($sku); ?></small>
            </div>
        </a>
        <img src="<?= THEME_URL ?>/assets/icon/copy-2.svg" alt="edit" data-copy="<?= $product_url . '?ref=' . $affiliate_id ?>" class="copy-link">
    </td>
    <td style="text-align: center;">
        <span><?= wc_price($product_price); ?></span>
    </td>
    <td style="text-align: center;">
        <span><?= wc_price($aff_price); ?></span>
    </td>
    <td style="text-align: center;">
        <div class="action">
            <input class="update-price-input" type="text" placeholder="Nhập giá mới..."
                name="discounted_price_<?= esc_attr($product_id); ?>"
                value="<?= esc_attr($saved_price); ?>" min="<?= esc_attr($aff_price); ?>"
                max="<?= esc_attr($product_price); ?>"
                data-currentValue="<?= $saved_price ?? $aff_price; ?>"
                data-group="<?= esc_attr($data_group); ?>" />
            <button class="action-update update-price" data-product-id="<?= esc_attr($product_id); ?>">
                <img src="<?= THEME_URL ?>/assets/icon/action-edit.svg" alt="icon">
            </button>
        </div>
        <?php
        $profit = isset($saved_price) ? floatval($saved_price) : floatval($product_price);
        $aff_price = floatval($aff_price);
        ?>
        <div style="text-align:left" class="profit" data-profit="<?= esc_attr($profit) ?>">
            Nhận: <span><?= wc_price($profit - $aff_price); ?></span>
        </div>
    </td>
</tr>