<?php
/**
 * Core functions for the NVB Play Affiliate system.
 * This module extends Affiliate-WP to allow custom product pricing (COGS for affiliates)
 * and calculates commissions based on the markup set by the affiliate.
 */

require_once 'ajax.php';
require_once 'api.php';

/**
 * Renders the Affiliate Admin interface with editable rates.
 * Used via shortcode: [affiliate_editable_list]
 */
function affiliate_list_with_editable_rate()
{
    ob_start();
    $user = isset($_GET['user_id']) ? sanitize_text_field($_GET['user_id']) : '';
    
    // Check for administrative permissions
    if (!current_user_can('manage_affiliates'))
        return 'You do not have permission to access this content.';

    // Handle affiliate status activation/deactivation
    if (isset($_GET['user_id'], $_GET['action']) && current_user_can('manage_affiliates')) {
        $user_id = intval($_GET['user_id']);
        $action = sanitize_text_field($_GET['action']);
        $affiliate_id = affwp_get_affiliate_id($user_id);
        if ($affiliate_id) {
            if ($action === 'active') {
                affwp_set_affiliate_status($affiliate_id, 'active');
            } elseif ($action === 'inactive') {
                affwp_set_affiliate_status($affiliate_id, 'inactive');
            }
            wp_redirect(remove_query_arg(['user_id', 'action']));
            exit;
        } else {
            wp_die('Invalid or non-existent affiliate.');
        }
    }
    
    // Define navigation tabs for the custom admin page
    $navs = [
        'group' => 'Groups',
    ]; ?>
    <div class="tab-container">
        <ul class="tab">
            <li class="<?= !$_GET['tab'] ? "active" : ''; ?>">
                <a href="/affiliate-admin">Affiliates</a>
            </li>
            <?php foreach ($navs as $key => $nav) { ?>
                <li class="<?= ($_GET['tab'] === $key) ? 'active' : ""; ?>">
                    <a href="/affiliate-admin?tab=<?= $key; ?>"><?= $nav; ?></a>
                </li>
            <?php } ?>
        </ul>
    </div>
    <?php
    // Load respective admin template files based on the 'tab' parameter
    if (!isset($_GET['tab']) && !$user)
        require_once 'admin/users.php';
    else if ($user && $user != 0)
        require_once 'admin/edit-user.php';

    if (isset($_GET['tab']) && $_GET['tab'] === 'group' && !$_GET['group_id'])
        require_once 'admin/groups.php';
    if (isset($_GET['tab']) && $_GET['tab'] === 'group' && $_GET['group_id'])
        require_once 'admin/edit-group.php';

    ?>
    <script>
        /**
         * Admin JS handlers: bulk price updates, product removal, and AJAX synchronization.
         */
        jQuery(document).ready(function($) {
            // Calculates final price based on base price + extra markup
            function updatePrices(extraPrice) {
                $(".product-checkbox:checked").each(function() {
                    let priceInput = $(this).closest("tr").find("input.update-price-input"),
                        basePrice = parseInt(priceInput.attr("currentvalue")) || 0,
                        maxPrice = parseInt(priceInput.attr("max")) || Number.MAX_SAFE_INTEGER,
                        finalPrice = basePrice + extraPrice;
                    if (finalPrice > maxPrice) {
                        finalPrice = maxPrice;
                    }
                    priceInput.val(formatNumber(finalPrice));
                    priceInput.data("raw", finalPrice);
                });
            }

            // Handle "Select All" checkbox for product lists
            $(document).on("change", "#select-all-products", function() {
                $(".product-checkbox").prop("checked", this.checked);
                toggleBulkPriceToolbox();
            });

            // Toggle bulk group selection container
            $(document).on("change", "#change-group-checkbox", function() {
                if ($(this).is(":checked")) {
                    $("#bulk-group-container").slideDown();
                } else {
                    $("#bulk-group-container").slideUp();
                }
            });

            // Handle quick price point selection for bulk updates
            $(document).on("change", "input[name='bulk-price-option']", function() {
                let selectedValue = $(this).val();
                let extraPrice = selectedValue === "custom" ? parseInt($("#custom-price-input").val()) || 0 : parseInt(selectedValue);
                if (selectedValue !== "custom") {
                    $("#custom-price-input").slideUp();
                } else {
                    $("#custom-price-input").slideDown();
                }
                updatePrices(extraPrice);
            });

            // Handle custom price input for bulk updates
            $(document).on("input", "#custom-price-input", function() {
                let extraPrice = parseInt($(this).val()) || 0;
                $("input[name='bulk-price-option'][value='custom']").prop("checked", true);
                updatePrices(extraPrice);
            });

            // AJAX: Admin updates specific product price for an affiliate
            $(document).on("click", ".update-price", function() {
                let product_id = $(this).data("product-id"),
                    price_input = $(this).prev("input[name='discounted_price_" + product_id + "']"),
                    new_price = price_input.data("raw"),
                    min_price = parseFloat(price_input.attr("min")) || 0,
                    max_price = parseFloat(price_input.attr("max")) || Number.MAX_SAFE_INTEGER;
                if (!new_price) {
                    alert("Price cannot be empty.");
                    return;
                }
                if (new_price < min_price || new_price > max_price) {
                    alert("Price must be between " + formatNumber(min_price) + " and " + formatNumber(max_price) + ".");
                    return;
                }
                $.ajax({
                    url: woocommerce_params.ajax_url,
                    method: "POST",
                    data: {
                        action: "update_product_price",
                        product_id,
                        new_price
                    },
                    beforeSend: function() {
                        $("#main").block({ message: null, overlayCSS: { background: "#fff", opacity: 0.6 } });
                    },
                    success: function(response) {
                        alert(response.success ? "Price updated successfully!" : response.data.message);
                    },
                    complete: function() {
                        $("#main").unblock();
                    },
                    error: function() {
                        alert("An error occurred while sending the request.");
                    }
                });
            });

            // AJAX: Removes product from affiliate's custom pricing list
            $(document).on("click", ".remove-product", function(e) {
                e.preventDefault();
                let button = $(this),
                    productId = button.data("product-id"),
                    group = button.data('group'),
                    user_id = '<?= isset($user) ? esc_js($user) : ''; ?>',
                    checked = button.data('check');

                if (group !== 'allow') {
                    alert("Cannot remove product from group");
                    return;
                }
                if (checked !== 'yes') {
                    alert("No data to remove");
                    return;
                }
                if (confirm("Are you sure you want to remove this product?")) {
                    $.ajax({
                        url: woocommerce_params.ajax_url,
                        type: "POST",
                        data: {
                            action: "remove_user_product",
                            product_id: productId,
                            group: group,
                            user_id: user_id
                        },
                        beforeSend: function() {
                            $("#main").block({ message: null, overlayCSS: { background: "#fff", opacity: 0.6 } });
                            button.text("Removing...");
                        },
                        success: function(response) {
                            let row = button.closest("tr");
                            row.find(".action").removeClass("has-value");
                            row.find(".update-price-input").val("");
                            row.remove();
                            alert("Product removed from affiliate list");
                        },
                        error: function() {
                            alert("An error occurred. Please try again!");
                        },
                        complete: function() {
                            $("#main").unblock();
                            button.text("Remove");
                        }
                    });
                }
            });

            // AJAX: Apply bulk price updates for multiple selected products
            $(document).on("click", "#apply-bulk-price", function() {
                let updatedPrices = [],
                    dataType = $(this).data("type"),
                    dataID = $(this).data("id");
                $(".product-checkbox:checked").each(function() {
                    let productId = $(this).data("product-id"),
                        priceInput = $(this).closest("tr").find("input.update-price-input"),
                        newPrice = parseInt(removeFormatting(priceInput.val())) || 0;
                    updatedPrices.push({
                        product_id: productId,
                        new_price: newPrice
                    });
                });

                if (updatedPrices.length === 0) {
                    alert("Please select at least one product!");
                    return;
                }
                $.ajax({
                    url: woocommerce_params.ajax_url,
                    type: "POST",
                    data: {
                        action: "bulk_update_prices",
                        func: 'allow_product',
                        type: dataType,
                        dataID: dataID,
                        prices: updatedPrices
                    },
                    beforeSend: function() {
                        $("#main").block({ message: null, overlayCSS: { background: "#fff", opacity: 0.6 } });
                        $("#apply-bulk-price").text("Updating...").prop("disabled", true);
                    },
                    success: function(response) {
                        alert(response.success ? "Prices updated successfully!" : "Update error: " + response.data);
                    },
                    complete: function() {
                        $("#main").unblock();
                        $("#apply-bulk-price").text("Apply").prop("disabled", false);
                    }
                });
            });

            // Shift-click support for bulk checkbox selection
            let lastChecked = null;
            $(document).on("click", ".product-checkbox", function(e) {
                if (lastChecked && e.shiftKey) {
                    let checkboxes = $(".product-checkbox");
                    let start = checkboxes.index(this);
                    let end = checkboxes.index(lastChecked);
                    let min = Math.min(start, end);
                    let max = Math.max(start, end);
                    let isChecked = lastChecked.checked;
                    checkboxes.slice(min, max + 1).prop("checked", isChecked);
                }
                lastChecked = this;
                toggleBulkPriceToolbox();
            });

            // Toggle bulk tools visibility based on selection
            function toggleBulkPriceToolbox() {
                $("#bulk-price-toolbox").toggle($(".product-checkbox:checked").length > 0);
            }

            // AJAX: Saves specific markup price for an affiliate
            function save_new_price(productId) {
                const newPirce = parseInt(removeFormatting($('input[name="product_' + productId + '"]').val()));
                $.ajax({
                    url: woocommerce_params.ajax_url,
                    type: 'POST',
                    dataType: 'json',
                    data: {
                        action: 'update_product_price',
                        product_id: productId,
                        new_price: newPirce,
                        func: 'allow_product',
                        user_id: "<?= isset($user) ? esc_js($user) : ""; ?>"
                    },
                    beforeSend: function() {
                        $("#main").block({ message: null, overlayCSS: { background: "#fff", opacity: 0.6 } });
                    },
                    success: function(response) {
                        if (response.success) {
                            alert('Price updated for affiliate');
                        } else {
                            alert('Error: ' + response.message);
                        }
                    },
                    complete: function() {
                        $("#main").unblock();
                    },
                    error: function(xhr, status, error) {
                        console.error('Error:', error);
                        alert('Error occurred while saving data.');
                    }
                });
            }
            
            $(document).on('click', 'button.update-percentage', function() {
                const productId = $(this).data('product-id');
                save_new_price(productId);
            });

            // Number formatting for VND currency style
            function formatNumber(value) {
                return new Intl.NumberFormat("vi-VN").format(value);
            }

            // Removes non-digit characters for raw numeric processing
            function removeFormatting(value) {
                return value.replace(/\D/g, "");
            }

            // UI sync for price inputs
            function updatePriceInput(input) {
                let rawValue = removeFormatting(input.val());
                if (rawValue === "") {
                    input.val("");
                } else {
                    input.val(formatNumber(rawValue));
                    input.data("raw", parseInt(rawValue, 10) || 0);
                }
            }

            function formatAllPrices() {
                $("input.update-price-input").each(function() {
                    updatePriceInput($(this));
                });
            }
            
            $(document).on("facetwp-loaded", function() {
                formatAllPrices();
            });
            $(document).on("input", "input.update-price-input", function() {
                $(this).val(removeFormatting($(this).val()));
            });
            $(document).on("blur", "input.update-price-input", function() {
                updatePriceInput($(this));
            });
            $(document).on("focus", "input.update-price-input", function() {
                $(this).val(removeFormatting($(this).val()));
            });
        });
    </script>
    <?php
    return ob_get_clean();
}
add_shortcode('affiliate_editable_list', 'affiliate_list_with_editable_rate');

/**
 * Calculates the final affiliate price based on hierarchy:
 * 1. Individual User Pricing (User Meta: allow_product)
 * 2. Group-based Pricing (Taxonomy: user_group)
 * 3. Category-based Discounts (Percentage from product_cat)
 * 4. Default Retail Price
 *
 * @param int $product_id
 * @param int $user_id
 * @return array Contains price and optional discount percentage
 */
function get_price_for_aff($product_id, $user_id)
{
    if (!$product_id)
        return ['price' => 0];

    $product = wc_get_product($product_id);
    $product_price = $product ? $product->get_price() : 0;

    // Priority 1: Check for individual product override for this user
    $allow_product_list = get_allow_product_list($user_id);
    if (isset($allow_product_list[$product_id])) {
        return ['price' => $allow_product_list[$product_id]];
    }

    // Priority 2: Check for group-level pricing
    $user_groups = wp_get_object_terms($user_id, 'user_group');
    if (!is_wp_error($user_groups) && !empty($user_groups)) {
        $group_id = $user_groups[0]->term_id;
        $group_product = get_product_group($group_id);
        if (isset($group_product[$product_id])) {
            return ['price' => $group_product[$product_id]];
        }
    }

    // Priority 3: Check for category-based commission percentages
    if ($product && $product->is_type('variation')) {
        $product_id = $product->get_parent_id();
    }

    $categories_with_permission = get_category_commission($user_id);
    $categories = wp_get_post_terms($product_id, 'product_cat');

    foreach ($categories as $cat) {
        if (isset($categories_with_permission[$cat->term_id])) {
            $commission_percentage = $categories_with_permission[$cat->term_id];
            if ($commission_percentage > 0) {
                $discounted_price = $product_price * (1 - ($commission_percentage / 100));
                return [
                    'percentage' => $commission_percentage,
                    'price' => $discounted_price
                ];
            }
        }
    }

    // Priority 4: Default back to retail price
    return ['percentage' => 0, 'price' => $product_price];
}


/**
 * Fetches the affiliate's cost for a product to override frontend display.
 */
function get_affiliate_product_price($product_id, $default_price, $user_id = false, $type = false)
{
    // Determine the active affiliate ID from session/cookie or parameter
    $affiliate_id = ($type === 'aff_id') ? $user_id : get_aff_parent($user_id);

    if (empty($affiliate_id) || affwp_get_affiliate_status($affiliate_id) !== 'active')
        return $default_price;

    $aff_user_id = affwp_get_affiliate_user_id($affiliate_id);
    $allow_prices = get_allow_product_price($aff_user_id);
    $group_prices = get_group_product_price($aff_user_id);

    // Resolve price hierarchy: Individual -> Group -> Default
    return $allow_prices[$product_id]
        ?? $group_prices[$product_id]
        ?? $default_price;
}

/**
 * Filter: Overrides the HTML price display in WooCommerce for affiliates.
 * Handles both simple products and variable products (showing ranges).
 */
add_filter('woocommerce_get_price_html', 'change_affiliate_price_html', 10, 2);
function change_affiliate_price_html($price_html, $product)
{
    $parent_affiliate_id = get_aff_parent();
    $affiliate_status = affwp_get_affiliate_status($parent_affiliate_id);

    if (!$parent_affiliate_id || $affiliate_status !== 'active') {
        return $price_html;
    }

    if ($product->is_type('variable')) {
        $min_price = null;
        $max_price = null;

        foreach ($product->get_children() as $child_id) {
            $child = wc_get_product($child_id);
            if (!$child || !$child->is_purchasable()) continue;

            $price = get_affiliate_product_price($child->get_id(), $child->get_price());

            if ($min_price === null || $price < $min_price) $min_price = $price;
            if ($max_price === null || $price > $max_price) $max_price = $price;
        }

        if ($min_price !== null && $max_price !== null) {
            return wc_format_price_range($min_price, $max_price);
        }
    }

    $new_price = get_affiliate_product_price($product->get_id(), $product->get_price());
    return wc_price($new_price);
}


/**
 * Filter: Updates variation price dynamically when an affiliate selects options.
 */
add_filter('woocommerce_available_variation', 'change_variation_affiliate_price', 10, 3);
function change_variation_affiliate_price($variation_data, $product, $variation)
{
    $parent_affiliate_id = get_aff_parent();
    $affiliate_status = affwp_get_affiliate_status($parent_affiliate_id);

    if ($parent_affiliate_id && $affiliate_status === 'active') {
        $new_price = get_affiliate_product_price($variation->get_id(), $variation->get_price());

        $variation_data['display_price'] = $new_price;
        $variation_data['display_regular_price'] = $new_price;
        $variation_data['price_html'] = wc_price($new_price);
    }

    return $variation_data;
}


/**
 * Action: Sets product prices in the Cart based on the tracking affiliate.
 */
function update_cart_item_price_for_affiliate($cart_object)
{
    if (is_admin() && ! defined('DOING_AJAX'))
        return;
    foreach ($cart_object->get_cart() as $cart_item_key => $cart_item) {
        $product_id = $cart_item['variation_id'] ?: $cart_item['product_id'];
        $default_price = $cart_item['data']->get_price();
        $user_id = $cart_item['affiliate_id'];
        $new_price = get_affiliate_product_price($product_id, $default_price, $user_id, "aff_id");
        $cart_item['data']->set_price($new_price);
    }
}
add_action('woocommerce_before_calculate_totals', 'update_cart_item_price_for_affiliate', 10);

/**
 * Action: Finalizes prices during the Checkout process for the order creation.
 */
function update_checkout_item_price_for_affiliate($item, $cart_item_key, $values, $order)
{
    if (is_admin() && ! defined('DOING_AJAX'))
        return;
    $product_id = $values['variation_id'] ?: $values['product_id'];
    $default_price = $item->get_subtotal() / $values['quantity'];
    $user_id = $values['affiliate_id'];
    $new_price = get_affiliate_product_price($product_id, $default_price, $user_id, "aff_id");
    
    $item->set_subtotal($new_price * $values['quantity']);
    $item->set_total($new_price * $values['quantity']);
}
add_action('woocommerce_checkout_create_order_line_item', 'update_checkout_item_price_for_affiliate', 10, 4);

/**
 * Identifies the parent Affiliate ID (referrer).
 * Logic: URL Query (?ref=) -> Cookie -> User Meta (for logged-in users).
 */
function get_aff_parent($user_id = false)
{
    if (!empty($_GET['ref']))
        return $_GET['ref'];

    if (!empty($_COOKIE['affwp_ref']))
        return sanitize_text_field($_COOKIE['affwp_ref']);

    if (!$user_id) {
        global $current_user;
        $user_id = $current_user->ID;
    }
    return get_user_meta($user_id, '_parent_affiliate', true);
}

/**
 * Persists the referrer ID to User Meta upon successful registration.
 */
function set_affiliate_referral_on_user_registration($user_id)
{
    if (isset($_COOKIE['affwp_ref'])) {
        update_user_meta($user_id, '_parent_affiliate', sanitize_text_field($_COOKIE['affwp_ref']));
    }
}
add_action('user_register', 'set_affiliate_referral_on_user_registration');

/**
 * Attaches Affiliate ID to Cart Item Data to track referrals through checkout.
 */
function add_affiliate_id_to_cart_item($cart_item_data, $product_id, $variation_id)
{
    $parent_affiliate_id = get_aff_parent();
    if ($parent_affiliate_id) {
        $cart_item_data['affiliate_id'] = $parent_affiliate_id;
    }
    return $cart_item_data;
}
add_filter('woocommerce_add_cart_item_data', 'add_affiliate_id_to_cart_item', 10, 3);

/**
 * Displays the referrer's name in the Cart table for transparency.
 */
function display_affiliate_id_in_cart($item_data, $cart_item)
{
    if (isset($cart_item['affiliate_id'])) {
        $affiliate_id = intval($cart_item['affiliate_id']);
        $user_id = affwp_get_affiliate_user_id($affiliate_id);
        if ($user_id) {
            $user_info = get_userdata($user_id);
            if ($user_info) {
                $username = $user_info->display_name;
                $item_data[] = [
                    'key'   => __('Referrer', 'your-text-domain'),
                    'value' => sanitize_text_field($username),
                ];
            }
        }
    }
    return $item_data;
}
add_filter('woocommerce_get_item_data', 'display_affiliate_id_in_cart', 10, 2);


/**
 * Saves the Referral ID to individual Order Item metadata for auditing.
 */
function save_affiliate_id_to_order_item($item, $cart_item_key, $values, $order)
{
    if (is_admin() && ! defined('DOING_AJAX'))
        return;
    if (isset($values['affiliate_id'])) {
        $item->add_meta_data(__('affiliate_id', 'your-text-domain'), sanitize_text_field($values['affiliate_id']), true);
    }
}
add_action('woocommerce_checkout_create_order_line_item', 'save_affiliate_id_to_order_item', 10, 4);

/**
 * Hook to trigger commission calculation immediately after order processing.
 */
add_action('woocommerce_checkout_order_processed', 'handle_new_order', 10, 1);
function handle_new_order($order_id)
{
    if (is_admin() && ! wp_doing_ajax()) return;
    handle_create_custom_referrals($order_id);
}

/**
 * Custom Referral Logic:
 * Commission = (Price Paid by Customer - Affiliate Cost Price) * Quantity.
 * This enables affiliates to markup prices and earn the difference as profit.
 */
function handle_create_custom_referrals($order_id)
{
    $order = wc_get_order($order_id);
    $user_id = $order->get_customer_id();
    $created = false;
    foreach ($order->get_items() as $item_id => $item) {
        $affiliate_id = $item['affiliate_id'];
        $affiliate_status = affwp_get_affiliate_status($affiliate_id);

        if ($affiliate_id && $affiliate_status === 'active') {
            $product_id = $item->get_variation_id() ?: $item->get_product_id();
            $product = wc_get_product($product_id);
            if (!$product) continue;
            
            $quantity = $item->get_quantity();
            $price = $item->get_subtotal() / $quantity;
            $user_price = $item->get_total() / $quantity;
            $aff_user_id = affwp_get_affiliate_user_id($affiliate_id);
            $aff_product = get_price_for_aff($product_id, $aff_user_id);

            $aff_price = $aff_product['price'];
            // Commission is the margin calculated from the markup
            $amount = ($user_price - $aff_price) * $quantity;
            
            // Detailed logging for auditing purposes
            $text = "Created referral for product ID: $product_id, Amount: $amount, User Buy: $user_price, Price For AFF: $aff_price, AFF UserID: $aff_user_id";
            write_aff_log($text);
            
            if ($amount >= 0) {
                $data = array(
                    'reference'    => $order_id,
                    'affiliate_id' => $affiliate_id,
                    'amount'       =>  $amount,
                    'custom' =>  json_encode(array(
                        'id'       => $product_id,
                        'quantity' => $quantity,
                        'price'    => $price,
                        'user_price' => $user_price,
                        'aff_price' => $aff_price
                    ))
                );
                create_custom_referral($data);
                $created = true;
            }
        }
    }
    // Flag order as processed for commissions
    if ($created) {
        $order->update_meta_data('_has_ref', 'yes');
        $order->save();
    }
}

/**
 * Registers a new Referral record into AffiliateWP database.
 */
function create_custom_referral($data = array())
{
    $visit_id = affiliate_wp()->tracking->get_visit_id();
    $args = array(
        'status'       => 'pending',
        'reference'    => $data['reference'],
        'affiliate_id' => $data['affiliate_id'],
        'visit_id'     =>  $visit_id,
        'context'      => 'woocommerce',
        'amount'       => $data['amount'],
        'custom' => $data['custom']
    );
    return affiliate_wp()->referrals->add($args);
}

/**
 * Internal logging for Affiliate operations.
 */
function write_aff_log($text)
{
    $log_dir = WP_CONTENT_DIR . '/affiliate-ref';
    if (!file_exists($log_dir)) wp_mkdir_p($log_dir);
    $log_file = $log_dir . '/log-' . date('Y-m-d') . '.log';
    $log_entry = "[" . date('H:i:s') . "] " . trim($text) . PHP_EOL;
    file_put_contents($log_file, $log_entry, FILE_APPEND);
}


function convert_to_currency_vnd($number)
{
    return '₫' . number_format($number, 0, ',', '.');
}

/**
 * Aggregates product sales reports for an affiliate.
 * Uses Meta caching to improve performance during dashboard loads.
 */
function get_user_referrals_grouped_by_products($affiliate_id, $date_from = null, $date_to = null)
{
    if (!$affiliate_id) return [];
    $user_id = affwp_get_affiliate_user_id($affiliate_id);
    if (!$user_id) return [];

    $cached_data = get_user_meta($user_id, '_referrals_product', true);
    if ($cached_data) return $cached_data;

    $args = [
        'affiliate_id' => $affiliate_id,
        'status'       => 'paid',
        'number'       => -1
    ];
    if ($date_from) $args['date'][] = ['after' => $date_from];
    if ($date_to) $args['date'][] = ['before' => $date_to];

    $referrals = affiliate_wp()->referrals->get_referrals($args);
    $products = [];

    foreach ($referrals as $referral) {
        $product_data = json_decode($referral->custom, true);
        if ($product_data && isset($product_data['id'])) {
            $product_id = $product_data['id'];
            if (!isset($products[$product_id])) {
                $products[$product_id] = [
                    'name'          => $product_data['name'] ?? 'Unknown',
                    'quantity'      => 0,
                    'total_revenue' => 0,
                    'amount'        => 0,
                ];
            }
            $quantity = isset($product_data['quantity']) ? (float)$product_data['quantity'] : 0;
            $user_price = isset($product_data['user_price']) ? (float)$product_data['user_price'] : 0;

            $products[$product_id]['quantity']      += $quantity;
            $products[$product_id]['total_revenue'] += $quantity * $user_price;
            $products[$product_id]['amount']        += $referral->amount;
        }
    }
    update_user_meta($user_id, '_referrals_product', $products);
    return $products;
}

/**
 * Synchronizes Referral status with WooCommerce Order status:
 * - Completed -> Unpaid (Unlocked for reconciliation)
 * - Processing/On-hold -> Pending
 * - Cancelled/Refunded/Failed -> Rejected
 */
add_action('woocommerce_order_status_completed', 'update_referrals_on_completed', 10, 1);
add_action('woocommerce_order_status_processing', 'update_referrals_on_processing_or_onhold', 10, 1);
add_action('woocommerce_order_status_on-hold', 'update_referrals_on_processing_or_onhold', 10, 1);
add_action('woocommerce_order_status_cancelled', 'update_referrals_on_cancelled_or_failed', 10, 1);
add_action('woocommerce_order_status_refunded', 'update_referrals_on_cancelled_or_failed', 10, 1);
add_action('woocommerce_order_status_failed', 'update_referrals_on_cancelled_or_failed', 10, 1);

function update_referrals_on_completed($order_id) { update_referrals_status($order_id, 'unpaid'); }
function update_referrals_on_processing_or_onhold($order_id) { update_referrals_status($order_id, 'pending'); }
function update_referrals_on_cancelled_or_failed($order_id) { update_referrals_status($order_id, 'rejected'); }

function update_referrals_status($order_id, $status)
{
    $referrals = affiliate_wp()->referrals->get_referrals(array('reference' => $order_id, 'number' => -1));
    foreach ($referrals as $referral) {
        affiliate_wp()->referrals->update($referral->referral_id, array('status' => $status));
    }
}

/**
 * Clears product sales cache when a commission is officially marked as 'paid'.
 */
add_action('affwp_set_referral_status', 'delete_referral_product_meta_on_paid', 10, 3);
function delete_referral_product_meta_on_paid($referral_id, $new_status, $old_status)
{
    if ($new_status == 'paid') {
        $referral = affiliate_wp()->referrals->get($referral_id);
        if ($referral) {
            $aff_user_id = affwp_get_affiliate_user_id($referral->affiliate_id);
            delete_user_meta($aff_user_id, '_referrals_product');
        }
    }
}

/**
 * Calculates total pending (unprocessed) earnings for an affiliate.
 */
function get_total_pending_earnings($affiliate_id)
{
    $referrals = affiliate_wp()->referrals->get_referrals(array('affiliate_id' => $affiliate_id, 'status' => 'pending', 'number' => -1));
    if (empty($referrals)) return ['count' => 0, 'total' => 0];
    $total_amount = array_sum(wp_list_pluck($referrals, 'amount'));
    return ['count' => count($referrals), 'total' => $total_amount];
}

/**
 * Handles withdrawal requests (CPT: withdraw): Automatically deducts MyCred wallet balance.
 */
add_filter('acf/pre_save_post', 'custom_withdrawal_pre_save', 30, 1);
function custom_withdrawal_pre_save($post_id)
{
    if (get_post_type($post_id) !== 'withdraw') return $post_id;
    $user_id = get_post_field('post_author', $post_id);
    if (!$user_id) return $post_id;

    $amount = $_POST['acf']['field_67a08733ee594'];
    wp_update_post(array(
        'ID' => $post_id,
        'post_title' => 'Withdrawal request from - ' . get_the_author_meta('display_name', $user_id),
    ));
    update_field('_status', 'pending', $post_id);
    mycred_subtract('withdraw_request', $user_id, $amount, 'Withdrawal Request', $post_id);
    return $post_id;
}

/**
 * Refunds the wallet balance if a withdrawal request is 'rejected' by an admin.
 */
function refund_withdraw($post_id, $post, $update)
{
    if ($post->post_type !== 'withdraw' && !$update) return;
    $user_id = get_post_field('post_author', $post_id);
    if (!$user_id) return;

    $amount = get_field('_amount', $post_id);
    if (!$amount || !is_numeric($amount) || $amount <= 0) return;

    $old_status = get_post_meta($post_id, '_status', true);
    $new_status = $_POST['acf']['field_67a2d4f9d9de7'];

    if ($new_status === 'reject' && $old_status !== 'reject') {
        mycred_add('withdraw_rejected', $user_id, $amount, 'Refund for rejected withdrawal request', $post_id);
    } else if ($old_status === 'reject' && $new_status !== 'reject') {
        mycred_subtract('withdraw_request', $user_id, $amount, 'Withdrawal Request', $post_id);
    }
    
    $approver = wp_get_current_user();
    $content = "{$approver->display_name}({$approver->ID}) updated from '{$old_status}' to '{$new_status}'";
    write_nvb_log($post_id, $content);
}
add_action('save_post', 'refund_withdraw', 1, 3);

/**
 * Validator: Ensures requested withdrawal amount does not exceed available wallet balance.
 */
add_filter('acf/validate_value/name=_amount', function ($valid, $value, $field, $input) {
    if (is_admin()) return $valid;
    if (!$valid) return $valid;
    $current_user = wp_get_current_user();
    $balance = mycred_get_users_balance($current_user->ID, 'mycred_default');
    if ($value > $balance) return 'Requested amount exceeds available balance!';
    return $valid;
}, 10, 4);

/**
 * Taxonomy 'user_group' registration for tiered affiliate management.
 */
function register_user_group_taxonomy()
{
    register_taxonomy(
        'user_group',
        'user',
        array(
            'public'        => true,
            'hierarchical'  => false,
            'labels'        => array(
                'name'              => 'Pricing Groups',
                'singular_name'     => 'Pricing Group',
                'menu_name'         => 'User Pricing Groups',
                'all_items'         => 'All Groups',
                'edit_item'         => 'Edit Group',
                'add_new_item'      => 'Add New Group',
            ),
            'show_admin_column' => true,
            'rewrite'           => false,
            'capabilities'      => array(
                'manage_terms' => 'edit_users',
                'edit_terms'   => 'edit_users',
                'delete_terms' => 'edit_users',
                'assign_terms' => 'edit_users',
            ),
        )
    );
}
add_action('init', 'register_user_group_taxonomy');

/**
 * Helper: Fetches group-level pricing configuration.
 */
function get_product_group($group_id)
{
    if (!$group_id) return [];
    $group_meta = get_term_meta($group_id, 'selected_products', true);
    return !empty($group_meta) ? json_decode($group_meta, true) : [];
}

/**
 * Helper: Fetches category-level commission percentages for an affiliate.
 */
function get_category_commission($user_id)
{
    if (!$user_id) return [];
    $saved_commissions = get_user_meta($user_id, 'category_commissions', true);
    return !empty($saved_commissions) ? json_decode($saved_commissions, true) : [];
}

/**
 * Helper: Fetches individual product cost price overrides for an affiliate.
 */
function get_allow_product_price($user_id)
{
    if (!$user_id) return [];
    $allow_product_price = get_user_meta($user_id, 'user_price_allow', true);
    return is_array($allow_product_price) ? $allow_product_price : [];
}

/**
 * Helper: Fetches cost prices based on the affiliate's pricing group.
 */
function get_group_product_price($user_id)
{
    $user_groups = wp_get_object_terms($user_id, 'user_group');
    if (is_wp_error($user_groups) || empty($user_groups)) return [];
    $group_id = $user_groups[0]->term_id;
    $user_prices = get_user_meta($user_id, 'user_price_group_' . $group_id, true);
    return is_array($user_prices) ? $user_prices : [];
}

function get_allow_product_list($user_id)
{
    if (!$user_id) return [];
    $allow_product_list = get_user_meta($user_id, 'allow_product', true);
    return is_array($allow_product_list) ? $allow_product_list : [];
}

/**
 * Calculates total earnings locked in 'unpaid' status (completed orders pending payout).
 */
function get_referrals_lock($affiliate_id)
{
    $args = array('affiliate_id' => $affiliate_id, 'status' => 'unpaid', 'number' => -1);
    $referrals = affiliate_wp()->referrals->get_referrals($args);
    $amount = 0;
    foreach ($referrals as $referral) $amount += $referral->amount;
    return $amount;
}

/**
 * Clears custom markup/override price for an affiliate.
 */
function clear_user_price($user_id, $product_id, $data_group)
{
    if ($data_group === "allow") {
        $allow_product_price = get_user_meta($user_id, "user_price_allow", true);
        if (is_array($allow_product_price) && isset($allow_product_price[$product_id])) {
            unset($allow_product_price[$product_id]);
            update_user_meta($user_id, "user_price_allow", $allow_product_price);
        }
    } else {
        $group_prices = get_user_meta($user_id, "user_price_group_" . $data_group, true);
        if (is_array($group_prices) && isset($group_prices[$product_id])) {
            unset($group_prices[$product_id]);
            update_user_meta($user_id, "user_price_group_" . $data_group, $group_prices);
        }
    }
}

/**
 * Removes a product from an affiliate's allowed list and clears associated meta.
 */
function clear_allow_list_user($user_id, $product_id, $func = false)
{
    $allow_product_list = get_user_meta($user_id, 'allow_product', true);
    if (is_array($allow_product_list) && isset($allow_product_list[$product_id])) {
        if ($func !== 'bulk') {
            unset($allow_product_list[$product_id]);
            clear_user_price($user_id, $product_id, 'allow');
            update_user_meta($user_id, 'allow_product', $allow_product_list);
        }
    }
}

/**
 * AJAX Handler: Admin tool to recalculate commissions for an order.
 */
add_action('wp_ajax_create_affwp_referral', function () {
    if (!current_user_can('administrator')) wp_send_json_error('Insufficient permissions.');
    $order_id = isset($_POST['order_id']) ? absint($_POST['order_id']) : 0;
    if (!$order_id) wp_send_json_error('Missing order ID');
    try {
        handle_create_custom_referrals($order_id);
        wp_send_json_success();
    } catch (Exception $e) {
        wp_send_json_error($e->getMessage());
    }
});

/**
 * Daily Cron Task: Automatically matures commissions from 'unpaid' to 'paid' after holding period.
 */
function mark_locked_referrals_as_paid()
{
    if (! class_exists('Affiliate_WP')) return;
    $holding_days = (int) affiliate_wp()->settings->get('commission_holding_period', 0);
    $holding_date = gmdate('Y-m-d H:i:s', strtotime("-{$holding_days} days"));
    $referrals = affiliate_wp()->referrals->get_referrals(['status' => 'unpaid', 'number' => -1]);
    foreach ($referrals as $referral) {
        if (strtotime($referral->date) <= strtotime($holding_date)) {
            affwp_set_referral_status($referral->referral_id, 'paid');
        }
    }
}
add_action('affwp_daily_scheduled_events', 'mark_locked_referrals_as_paid');

add_filter('affwp_enable_payouts_service', '__return_false');
