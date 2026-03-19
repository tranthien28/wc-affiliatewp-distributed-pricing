<div id="campaign">
    <?php

    $group_id = $_GET["group_id"];

    if (!empty($group_id) && !is_wp_error($group_id)) {
        // $group_meta = get_term_meta($group_id, 'selected_products', true);
        $group_product = get_product_group($group_id);
    } else {
        $group_product = [];
    }
    
    $group_product_ids = array_keys($group_product);
    $excluded_ids = [];

    foreach ($group_product_ids as $id) {
        $product = wc_get_product($id);
        if (!$product) continue;
        $excluded_ids[] = $id;
        // Nếu là biến thể, thêm ID cha
        if ($product->is_type('variation')) {
            $parent_id = $product->get_parent_id();
            if ($parent_id) {
                $excluded_ids[] = $parent_id;
            }
        }

        // Nếu là sản phẩm cha, thêm tất cả biến thể con
        if ($product->is_type('variable')) {
            $children_ids = $product->get_children();
            $excluded_ids = array_merge($excluded_ids, $children_ids);
        }
    }

    ?>
    <div class="row row-collapse" id="">
        <div class="col small-12 large-7">
            <div class="col-inner">
                <?php
                $args = array(
                    'post_type'      => ['product', 'product_variation'],
                    'posts_per_page' => 10,
                    'orderby'        => 'date',
                    'order'          => 'DESC',
                    'facetwp' => true,
                    'post__not_in' => array_unique($excluded_ids),
                );

                $query = new WP_Query($args);
                ?>
                <div class="product">
                    <div class="dashboard-table">
                        <div class="dashboard-table-header">
                            <span>
                                Sản phẩm
                            </span>
                            <div class="dashboard-table-search">
                                <?= facetwp_display('facet', 'search'); ?>
                            </div>
                        </div>
                        <div class="dashboard-filter">
                            <?php
                            require_once 'export.php';
                            ?>
                        </div>
                        <table class="table product-table" style="padding:16px">
                            <thead>
                                <tr>
                                    <th><input type="checkbox" id="select-all"></th>
                                    <th>Tên sản phẩm</th>
                                    <th>Giá niêm yết</th>
                                    <th>Giá cấp cho AFF</th>
                                </tr>
                            </thead>
                            <tbody class="facetwp-template">
                                <?php
                                while ($query->have_posts()) {
                                    $query->the_post();
                                    $product_id = get_the_ID();
                                    $product = wc_get_product($product_id);

                                    if (!$product) continue;

                                    // Lấy tất cả biến thể nếu là variable
                                    $items = $product->is_type('variable')
                                        ? array_map('wc_get_product', $product->get_children())
                                        : [$product];

                                    foreach ($items as $item) {
                                        if (!$item) continue;
                                        $is_variation = $item->is_type('variation');
                                        $current_id = $item->get_id();
                                        $parent_id = $is_variation ? $item->get_parent_id() : $product_id;
                                        $title = $item->get_name();
                                        $sku = $item->get_sku() ?: wc_get_product($parent_id)->get_sku();
                                        $product_price = (int) $item->get_price();
                                ?>
                                        <tr>
                                            <td>
                                                <input class="product-checkbox" type="checkbox"
                                                    data-sku="<?= esc_html($sku); ?>" data-id="<?= $current_id; ?>"
                                                    data-name="<?= esc_html($title); ?>">
                                            </td>
                                            <td>
                                                <?= esc_html($title); ?>
                                                <div>SKU: <?= esc_html($sku); ?></div>
                                            </td>
                                            <td><?= wc_price($product_price); ?></td>
                                            <td>
                                                <div class="action">
                                                    <input type="text" class="update-price-input"
                                                        data-id="<?= $current_id; ?>"
                                                        placeholder="Nhập giá mới..."
                                                        value="<?= $group_product[$current_id] ?? ''; ?>">
                                                    <button class="save-button action-update add-to-selected"
                                                        data-id="<?= $current_id; ?>"
                                                        data-name="<?= esc_html($title); ?>"
                                                        data-sku="<?= esc_html($sku); ?>">
                                                        <img src="<?= THEME_URL ?><?= false ? "/assets/icon/check-white.svg" : "/assets/icon/action-edit.svg" ?>" alt="icon">
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                <?php
                                    } // end foreach
                                }
                                wp_reset_postdata();
                                ?>
                            </tbody>

                        </table>
                    </div>
                    <?= facetwp_display('facet', 'pagination'); ?>
                </div>
            </div>
        </div>
        <div class="col small-12 large-5 product-form">
            <div class="col-inner">
                <h2>Sản phẩm đã chọn (<span id="selected-count"></span>)</h2>
                <div id="selected-product">
                    <div class="curent-product">
                        <?php
                        if (!empty($group_product_ids)) {
                            $args = array(
                                'post_type'      => ['product', 'product_variation'],
                                'posts_per_page' => -1,
                                'post__in'       => $group_product_ids,
                                'orderby'        => 'date',
                                'order'          => 'DESC',
                            );
                            $query = new WP_Query($args);
                            if ($query->have_posts()) {
                                while ($query->have_posts()) {
                                    $query->the_post();
                                    $product_id = get_the_ID();
                                    $product = wc_get_product($product_id);
                                    $sku = $product->get_sku();
                                    $price = isset($group_product[$product_id]) ? esc_attr($group_product[$product_id]) : 0;
                        ?>
                                    <div class="product-row" data-id="<?php echo esc_attr($product_id); ?>">
                                        <div class="product-row-info">
                                            <input type="checkbox" class="product-checkbox-remove"
                                                data-id="<?php echo esc_attr($product_id); ?>" checked>
                                            <div class="product-row-name">
                                                <p><?php the_title(); ?></p>
                                                <small>SKU: <?php echo esc_html($sku); ?></small>
                                                <!-- <button class="remove btn btn-icon" data-id="<?php echo esc_attr($product_id); ?>">X</button> -->
                                            </div>
                                            <div class="product-row-price">
                                                <input class="update-price-input" type="text" data-id="<?= $product_id; ?>"
                                                    placeholder="Nhập giá mới..."
                                                    name="discounted_price_<?= esc_attr($product_id); ?>"
                                                    value="<?php echo esc_attr($price); ?>" />
                                            </div>
                                        </div>
                                    </div>
                        <?php
                                }
                                wp_reset_postdata();
                            }
                        } else {
                            echo "<p>Không có sản phẩm nào trong nhóm.</p>";
                        }
                        ?>
                    </div>
                    <button id="update-group" data-group-id="<?= $_GET['group_id']; ?>">Cập nhật nhóm</button>
                </div>
            </div>
        </div>
    </div>
</div>
<input type="hidden" value="" id="selected_products" />
<div id="bulk-price-toolbox" style="display: none;position: fixed;left: 12%;top: 600px;">
    <h4>Cập nhật giá hàng loạt</h4>
    <input type="text" id="update-price-input" placeholder="Nhập giá mới">
    <button id="apply-bulk-group" class="button button-secondary">Thêm vào</button>
</div>

<script>
    jQuery(document).ready(function($) {
        let selectedProducts = new Map();

        function updateSelectedProducts() {
            $("#selected_products").val([...selectedProducts.keys()].join(","));
            $("#selected-count").text(selectedProducts.size);
        }

        function formatPrice(price) {
            return new Intl.NumberFormat('vi-VN', {
                style: 'currency',
                currency: 'VND'
            }).format(Number(price));
        }

        function initSelectedProductsFromDOM() {
            $(".curent-product .product-row").each(function() {
                let productId = parseInt($(this).attr("data-id"));
                let price = $(this).find("input.update-price-input").val() || 0;
                selectedProducts.set(productId, price);
            });
            updateSelectedProducts();
        }

        function renderSelectedProducts() {
            // $container.html("");
            let $container = $("#selected-product .curent-product");
            if (selectedProducts.size === 0) {
                $container.append(
                    '<div id="empty-message"><p style="text-align: center;">Chưa có sản phẩm nào được thêm.</p></div>'
                );
                return;
            }
            selectedProducts.forEach((price, productId) => {
                let $row = $(`.product-checkbox[data-id='${productId}']`);
                if ($row.length === 0) return;
                let productName = $row.data('name');
                let productSku = $row.data('sku');
                $container.append(`
                <div class="product-row" data-id="${productId}">
                    <div class="product-row-info">
                        <input type="checkbox" class="product-checkbox-remove" data-id="${productId}" checked>
                        <div class="product-row-name">
                            <p>${productName}</p>
                            <small>SKU: ${productSku}</small>
                        </div>
                        <div class="product-row-price">
                        <input class="update-price-input" type="text" data-id="${productId}" placeholder="Nhập giá mới..." name="discounted_price_${productId}" value="${removeFormatting(price)}"></div>
                    </div>
                </div>`);
            });
            formatAllPrices();
        }


        $(document).on("change", ".product-checkbox", function() {
            let productId = parseInt($(this).data("id"));
            if (this.checked) {
                selectedProducts.set(productId, selectedProducts.get(productId) || 0);
            } else {
                selectedProducts.delete(productId);
            }
            updateSelectedProducts();
            toggleBulkPriceToolbox();
        });

        $(document).on("change", ".product-checkbox-remove", function() {
            let productId = parseInt($(this).data("id"));
            if (this.checked) {
                selectedProducts.set(productId, selectedProducts.get(productId) || 0);
            } else {
                selectedProducts.delete(productId);
            }
            updateSelectedProducts();
        });

        $(document).on("click", ".add-to-selected", function() {
            let productId = $(this).data("id"),
                productName = $(this).data("name"),
                productSku = $(this).data("sku"),
                $curent_price = $(this).prev().val();


            if (!selectedProducts.has(productId)) {
                selectedProducts.set(productId, $(this).prev().val());
                updateSelectedProducts();
                renderSelectedProducts();
            }
        });

        // Sự kiện chọn tất cả
        $(document).on("click", "#select-all", function() {
            let isChecked = this.checked;
            $(".product-checkbox").each(function() {
                let productId = parseInt($(this).data("id"));
                $(this).prop("checked", isChecked);
                if (isChecked) {
                    selectedProducts.set(productId, selectedProducts.get(productId) || 0);
                } else {
                    selectedProducts.delete(productId);
                }
            });
            updateSelectedProducts();
            toggleBulkPriceToolbox();
        });

        // Hiển thị/ẩn hộp cập nhật giá hàng loạt
        function toggleBulkPriceToolbox() {
            let checkedCount = $(".product-checkbox:checked").length;
            $("#bulk-price-toolbox").toggle(checkedCount > 0);
        }

        // Cập nhật giá hàng loạt khi nhập giá mới2
        $(document).on("input", "#update-price-input", function() {
            let newPrice = $(this).val();
            $(".product-checkbox:checked").each(function() {
                let productId = parseInt($(this).data("id"));
                selectedProducts.set(productId, newPrice);
                $(`.update-price-input[data-id="${productId}"]`).val(newPrice);
            });
            formatAllPrices();
            updateSelectedProducts();
        });

        $(document).on("change", ".update-price-input, .selected-price-input", function() {
            let productId = parseInt($(this).data("id")),
                newPrice = $(this).val();
            if (selectedProducts.has(productId)) {
                selectedProducts.set(productId, newPrice);
            }
            $(`.selected-price-input[data-id="${productId}"]`).val(newPrice);
            $(`.update-price-input[data-id="${productId}"]`).val(newPrice);
            formatAllPrices();
            updateSelectedProducts();
        });

        $(document).on("click", "#apply-bulk-group", function() {
            let newPrice = $("#update-price-input").val();
            if (newPrice === "" || isNaN(newPrice) || parseFloat(newPrice) <= 0) {
                alert("Vui lòng nhập giá hợp lệ trước khi áp dụng!");
                return;
            }
            $(".product-checkbox:checked").each(function() {
                let productId = parseInt($(this).data("id"));
                selectedProducts.set(productId, newPrice);
                $(`.update-price-input[data-id="${productId}"]`).val(newPrice);
            });
            updateSelectedProducts();
            renderSelectedProducts();
            $(".product-checkbox").prop("checked", false);
            $("#select-all").prop("checked", false);
            $("#update-price-input").val("");
            $("#bulk-price-toolbox").hide();
            alert("Giá đã được cập nhật! Bạn có thể tiếp tục chọn cụm mới.");
        });

        $(document).on("click", "#update-group", function() {
            let productData = Object.fromEntries(selectedProducts);
            if (Object.keys(productData).length === 0) {
                alert("Không có sản phẩm để cập nhật!");
                return;
            }

            Object.keys(productData).forEach(key => {
                productData[key] = productData[key].replace(/\./g, '');
            });
            $.ajax({
                url: "<?= admin_url('admin-ajax.php'); ?>",
                type: "POST",
                data: {
                    action: "save_product_group",
                    group_id: $(this).data('group-id'),
                    products: JSON.stringify(productData),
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
                    alert("Dữ liệu đã được lưu thành công!");
                },
                complete: function() {
                    $("#main").unblock();
                },
                error: function() {
                    alert("Có lỗi xảy ra khi lưu dữ liệu.");
                }
            });
        });

        initSelectedProductsFromDOM();
        renderSelectedProducts();
        toggleBulkPriceToolbox();

        function formatNumber(value) {
            return new Intl.NumberFormat("vi-VN").format(value);
        }

        function removeFormatting(value) {
            return value.replace(/\D/g, "");
        }

        function updatePriceInput(input) {
            let rawValue = removeFormatting(input.val());
            if (rawValue === "") {
                input.val(""); // Giữ nguyên nếu không có giá trị
            } else {
                input.val(formatNumber(rawValue));
                input.data("raw", parseInt(rawValue, 10) || 0);
            }
        }

        function formatAllPrices() {
            $("input.update-price-input, #update-price-input").each(function() {
                updatePriceInput($(this));
            });
        }
        $(document).on("facetwp-loaded", function() {
            formatAllPrices();
        });
        $(document).on("input", "input.update-price-input, #update-price-input", function() {
            $(this).val(removeFormatting($(this).val()));
        });
        $(document).on("blur", "input.update-price-input, #update-price-input", function() {
            updatePriceInput($(this));
        });
        $(document).on("focus", "input.update-price-input, #update-price-input", function() {
            $(this).val(removeFormatting($(this).val()));
        });

    });
</script>
<!-- <script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script> -->
<script>
    jQuery(document).ready(function($) {
        $('#upload-button').on('click', function(e) {
            e.preventDefault();

            let fileInput = $('#file-input')[0].files[0];
            if (!fileInput) {
                alert("Vui lòng chọn file.");
                return;
            }

            let formData = new FormData();
            formData.append('action', 'fetch_product_aff_prices');
            formData.append('file', fileInput);

            $.ajax({
                url: woocommerce_params.ajax_url,
                type: 'POST',
                data: formData,
                contentType: false,
                processData: false,
                beforeSend: function() {
                    $('#selected-product').html('<p>Đang xử lý...</p>');
                },
                success: function(response) {
                    if (response.success) {
                        let products = response.data;
                        let html = '<div class="curent-product">';

                        if (products.length > 0) {
                            products.forEach(function(item) {
                                html +=
                                    `<p><strong>${item.name}</strong> (SKU: ${item.sku}) - Giá: ${item.price}</p>`;
                            });
                        } else {
                            html += '<p>Không có sản phẩm nào.</p>';
                        }

                        html += '</div>';
                        $('#selected-product').html(html);
                    } else {
                        $('#selected-product').html('<p>Lỗi: ' + response.data + '</p>');
                    }
                },
                error: function() {
                    $('#selected-product').html('<p>Có lỗi xảy ra.</p>');
                }
            });
        });
    });
</script>