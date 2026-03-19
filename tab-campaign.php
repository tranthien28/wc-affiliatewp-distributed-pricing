<div id="campaign">
    <?php
    if (isset($_GET['action'])) {
        if ($_GET['action'] === 'edit' && isset($_GET['id'])) {
            $post_id = intval($_GET['id']);
            $post = get_post($post_id);
            if (!$post || $post->post_author != $user_id) {
                echo '<p>Bạn không có quyền chỉnh sửa bài viết này.</p>';
                return;
            }
        } else {
            $post_id = 'new_post';
        }
    ?>
        <div class="row row-collapse" id="">
            <div id="" class="col small-12 large-7">
                <div class="col-inner">
                    <?php
                    // Lấy list được cấp riêng
                    $allow_product_list = get_allow_product_list($user_id);
                    // Lấy list của nhóm
                    $group_product = get_product_group($group_id);

                    // Lấy giá cấp riêng
                    $allow_product_price = get_allow_product_price($user_id);
                    // Lấy giá của nhóm
                    $group_prices = get_group_product_price($user_id);

                    $all_product_ids = array_unique(array_merge(array_keys($allow_product_list), array_keys($group_product)));

                    $campaign_id = $_GET['id'] ?? 0;

                    if (!empty($all_product_ids)) {
                        $args = [
                            'post_status'    => 'publish',
                            'post_type'      => ['product', 'product_variation'],
                            'posts_per_page' => 10,
                            'orderby'        => 'date',
                            'order'          => 'DESC',
                            'facetwp'        => true,
                            'post__in' =>  $all_product_ids
                        ];
                        $query = new WP_Query($args);
                    ?>
                        <div class="product">
                            <h2>Sản phẩm đã chỉnh giá</h2>
                            <div class="product-list">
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

                                            $final_price = floatval($saved_price ?: $aff_price);


                                ?>
                                            <div class="product-list-item">
                                                <div class="product-list-item-info">
                                                    <img src="<?= esc_url(get_the_post_thumbnail_url($parent_id, 'thumbnail')); ?>"
                                                        alt="<?= esc_attr(get_the_title()); ?>" width="72" height="72">
                                                    <div>
                                                        <p><?= $product->get_name(); ?></p>
                                                        <small>SKU: <?= esc_html($sku); ?></small>
                                                    </div>
                                                </div>
                                                <div class="product-list-item-price-list">
                                                    <div class="product-list-item-price">
                                                        <span>
                                                            Giá gốc
                                                        </span>
                                                        <span class="value"><?= wc_price($product_price); ?></span>
                                                    </div>
                                                    <div class="product-list-item-price">
                                                        <span>
                                                            Giá giảm
                                                        </span>
                                                        <span class="value"><?= wc_price($final_price); ?></span>
                                                    </div>
                                                </div>
                                                <button class="add-product btn btn-danger btn-sm btn-full"
                                                    data-thumbnail="<?= esc_url(get_the_post_thumbnail_url($parent_id, 'thumbnail')); ?>"
                                                    data-sku="<?= esc_html($sku); ?>" data-id="<?= $parent_id; ?>"
                                                    data-name="<?= $product->get_name(); ?>" data-save_price="<?= $final_price; ?>">
                                                    Thêm sản phẩm
                                                </button>
                                            </div>
                                <?php
                                        }
                                    }
                                    wp_reset_postdata();
                                    echo facetwp_display('facet', 'pagination');
                                } else {
                                    echo '<tr><td colspan="4" style="text-align: center;">Không có sản phẩm nào được lưu giá.</td></tr>';
                                }
                                ?>
                            </div>
                        </div>
                    <?php
                    }
                    ?>
                </div>

            </div>
            <div id="" class="col small-12 large-5 product-form">
                <div class="col-inner">
                    <h2>Sản phẩm đã chọn</h2>
                    <div id="selected-product">
                        <div class="ui-sortable"></div>
                    </div>
                </div>
                <div class="col-inner">
                    <h2>Thông tin chiến dịch</h2>
                    <div class="campaign-list-item-meta">
                        <div class="campaign-list-item-link">
                            <?php $url_camp = HOME_URL . '/camp/' . $post_slug . '?ref=' . $affiliate_id;  ?>
                            <span>
                                <?= esc_url($url_camp) ?>
                            </span>
                            <img src="<?= THEME_URL ?>/assets/icon/copy-2.svg" alt="edit"
                                data-copy="<?= esc_url($url_camp) ?>" class="copy-link">
                        </div>
                    </div>
                    <?php
                    $selected_products = get_post_meta($campaign_id, '_products', true) ?: [];
                    acf_form(array(
                        'post_id'       => $post_id,
                        'new_post'      => array(
                            'post_type'     => 'aff_campaign',
                            'post_status'   => 'publish'
                        ),
                        'post_title'    => true,
                        'post_content'  => false,
                        'uploader'      => 'wp',
                        'submit_value'  => ($post_id == 'new_post') ? 'Thêm mới' : 'Cập nhật',
                        'updated_message' => __("Đã cập nhật chiến dịch", 'acf'),
                        'html_submit_button'  => '<input type="hidden" name="selected_products" id="selected_products" value="' . esc_attr(implode(',', $selected_products)) . '">
                        <input type="submit" class="acf-button button button-primary button-large" value="%s" />',
                    ));
                    ?>
                </div>

            </div>
        </div>
    <?php
    } else {
    ?>
        <?php
        $args = array(
            'post_type'      => 'aff_campaign',
            'author'         => $user_id,
            'posts_per_page' => 10,
        );
        $query = new WP_Query($args);
        ?>
        <div class="actions">
            <div class="campaign-overview">
                <h1>
                    Chiến dịch
                </h1>
                <span>
                    Đã tạo: <span class="campaign-count"><?php echo $query->found_posts; ?> chiến dịch</span>
                </span>
            </div>
            <a href="/my-account/affiliate?tab=campaign&action=new" class="btn btn-accept">
                <img src="<?= THEME_URL ?>/assets/icon/plus-white.svg" alt="plus">
                Thêm mới</a>
        </div>
        <?php if ($query->have_posts()) : ?>
            <div class="campaign-list">
                <?php while ($query->have_posts()) : $query->the_post(); ?>
                    <div class="campaign-list-item">
                        <img class="campaign-list-item-thumbnail" src="<?php the_field('_thumbnail'); ?>" />
                        <div class="campaign-list-item-info">
                            <div class="campaign-list-item-title">
                                <h3 class="campaign-list-item-name">
                                    <?= get_the_title() ?>
                                </h3>
                                <a href="/my-account/affiliate?tab=campaign&action=edit&id=<?= get_the_ID() ?>"
                                    class="btn btn-edit">
                                    <img src="<?= THEME_URL ?>/assets/icon/edit-black.svg" alt="edit">
                                    Sửa</a>
                            </div>
                            <div class="campaign-list-item-meta">
                                <p>
                                    LIÊN KẾT
                                </p>
                                <div class="campaign-list-item-link">
                                    <?php $url_camp = get_permalink() . '?ref=' . $affiliate_id;  ?>
                                    <span>
                                        <?= esc_url($url_camp) ?>
                                    </span>
                                    <img src="<?= THEME_URL ?>/assets/icon/copy-2.svg" alt="edit"
                                        data-copy="<?= esc_url($url_camp) ?>" class="copy-link">
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php else :
        ?>
            <div class="campaign-empty">
                <img src="<?= THEME_URL ?>/assets/icon/campaign-empty.svg" alt="campaign-empty">
                <p>Danh sách chiến dịch trống.</p>
            </div>
    <?php
        endif;
        wp_reset_postdata();
    }
    ?>
</div>

<script src="https://code.jquery.com/ui/1.12.1/jquery-ui.js"></script>
<script>
    jQuery(document).ready(function($) {
        let selectedProducts = new Set(
            ($("#selected_products").val() || "").split(",").map(id => parseInt(id)).filter(id => id)
        );

        function updateSelectedProducts() {
            $("#selected_products").val([...selectedProducts].join(","));
        }

        function formatPrice(price) {
            return new Intl.NumberFormat('vi-VN', {
                style: 'currency',
                currency: 'VND'
            }).format(Number(price))
        }

        function renderSelectedProducts() {
            let $tbody = $("#selected-product >div.ui-sortable");
            $tbody.empty();

            if (selectedProducts.size === 0) {
                $tbody.append(
                    '<div id="empty-message"><p colspan="3" style="text-align: center;">Chưa có sản phẩm nào được thêm.</p></div>'
                );
                return;
            }

            selectedProducts.forEach(productId => {
                let $row = $(`.add-product[data-id='${productId}']`);
                if ($row.length === 0) return; // Nếu không tìm thấy, bỏ qua

                let productName = $row.data('name')
                let productSku = $row.data('sku')
                let productThumbnail = $row.data('thumbnail')
                let productPrice = $row.data('save_price')
                const themeUrl = window.location.origin + "/wp-content/themes/nvbplayvn";
                $tbody.append(`
             
                <div class="product-row" data-id="${productId}">
                        <img src="${themeUrl}/assets/icon/drag.svg" alt="edit" class="drag-handle">
                        <img src="${productThumbnail}"
                            alt="${productName}" width="72" height="72" class="product-row-thumbnail">
                        <div class="product-row-info">
                            <div class="product-row-name">
                                <p>${productName}</p>
                                <button class="remove-product btn btn-icon" data-id="${productId}">
                                </button>
                            </div>
                            <div class="product-row-price">
                                <small>SKU: ${productSku}</small>
                                <span>
                                    ${formatPrice(productPrice)}
                                </span>
                            </div>
                        </div>
                    </div>
                    <div class="divider"></div>
            `);
            });

            $tbody.sortable({
                handle: ".drag-handle",
                update: function(event, ui) {
                    let sortedIds = [];
                    $("#selected-product div.product-row").each(function() {
                        sortedIds.push(parseInt($(this).attr("data-id")));
                    });
                    selectedProducts = sortedIds;
                    $("#selected_products").val(selectedProducts.join(","));
                }
            }).disableSelection();

        }
        $(document).on("click", ".add-product", function() {
            let productId = parseInt($(this).data("id"));

            if (selectedProducts.has(productId)) {
                alert("Sản phẩm này đã được thêm!");
                return;
            }
            selectedProducts.add(productId);
            $(this).addClass("added");
            $(this).text("Đã thêm");
            updateSelectedProducts();
            renderSelectedProducts();
        });

        $(document).on("click", ".remove-product", function() {
            let productId = parseInt($(this).data("id"));
            selectedProducts.delete(productId);
            let btnAdd = $('.add-product[data-id="' + productId + '"]');
            btnAdd.removeClass("added");
            btnAdd.text("Thêm sản phẩm");
            updateSelectedProducts();
            renderSelectedProducts();
        });
        renderSelectedProducts();
    });
</script>