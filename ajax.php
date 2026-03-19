<?php
/**
 * AJAX handler for the Affiliate system.
 * Manages dynamic requests for pricing updates, permissions, and category commissions.
 */

/**
 * AJAX: Handles bulk permission and pricing group updates for affiliates.
 */
function handle_bulk_user_permission()
{
    $action_type = sanitize_text_field($_POST['action_type']);
    $user_ids = isset($_POST['user_ids']) ? array_map('intval', $_POST['user_ids']) : [];
    
    if (empty($user_ids))
        wp_send_json_error("No users selected.");

    // Action: Change the pricing group for selected affiliates
    if ($action_type === 'change-group') {
        if (!isset($_POST['group'])) {
            wp_send_json_error("Group information missing.");
        }
        $group_id = intval($_POST['group']);
        foreach ($user_ids as $user_id) {
            $user = intval(affwp_get_affiliate_user_id($user_id));
            $updated = wp_set_object_terms($user, $group_id, 'user_group');
            if (!$updated) {
                wp_send_json_error("Error updating group for user ID $user_id");
            }
        }
        wp_send_json_success("Group updated successfully.");
    } else {
        // Action: Approve (active) or Reject (inactive) affiliate accounts
        foreach ($user_ids as $user_id) {
            if ($user_id) {
                if ($action_type === 'approve') {
                    affwp_set_affiliate_status($user_id, 'active');
                } elseif ($action_type === 'reject') {
                    affwp_set_affiliate_status($user_id, 'inactive');
                }
            }
        }
    }
    wp_send_json_success("Status updated successfully.");
}
add_action('wp_ajax_bulk_user_permission', 'handle_bulk_user_permission');

/**
 * AJAX: Updates specific product pricing for an affiliate.
 * Handles both Admin-side COGS setting and Affiliate-side Markup setting.
 */
function update_product_price()
{
    $user_id = $_POST['user_id'];
    if (isset($_POST['product_id']) && isset($_POST['new_price']) && $user_id) {
        $product_id = intval($_POST['product_id']);
        $new_price = floatval($_POST['new_price']);

        // Admin Case: Setting individual product cost (COGS) for a specific affiliate
        if (isset($_POST['func']) && $_POST['func'] === 'allow_product') {
            $updated_prices = get_user_meta($user_id, "allow_product", true);
            if (empty($updated_prices)) $updated_prices = [];
            $updated_prices[$product_id] = $new_price;
            $update = update_user_meta($user_id, "allow_product", $updated_prices);
            if ($update) {
                wp_send_json_success(array('message' => 'Custom cost price updated for affiliate: ' . $user_id));
                exit;
            }
        }
        
        // Admin Case: Setting product cost price for an entire Pricing Group
        if (isset($_POST['group_id']) && $_POST['group_id'] !== 'allow') {
            $group_id = $_POST['group_id'];
            $updated_prices = get_user_meta($user_id, "user_price_group_" . $group_id, true);
            if (empty($updated_prices)) $updated_prices = [];
            $updated_prices[$product_id] = $new_price;
            $update = update_user_meta($user_id, "user_price_group_" . $group_id, $updated_prices);
            if ($update) {
                wp_send_json_success(array('message' => 'Group pricing updated: ' . $_POST['group_id']));
                exit;
            }
        } else {
            // Affiliate Case: Affiliate sets their own markup/selling price
            $updated_prices = get_user_meta($user_id, "user_price_allow", true);
            if (empty($updated_prices)) $updated_prices = [];
            $updated_prices[$product_id] = $new_price;
            $update = update_user_meta($user_id, "user_price_allow", $updated_prices);
            if ($update) {
                wp_send_json_success(array('message' => 'Affiliate markup price updated for user: ' . $user_id));
            }
        }
    }
    wp_send_json_error(array('message' => 'An error occurred.'));
    exit;
}
add_action('wp_ajax_update_product_price', 'update_product_price');

/**
 * AJAX: Processes bulk price updates for multiple products.
 */
function bulk_update_prices()
{
    $prices = $_POST['prices'] ?? [];
    $dataType = $_POST['type'];
    $func = $_POST['func'];
    $flag = false;

    // Admin: Bulk update individual cost prices
    if ($dataType === 'user_id' && $func === 'allow_product') {
        $user_id = $_POST['dataID'];
        $allow_product_list = get_allow_product_list($user_id);
        foreach ($prices as $item) {
            $product_id = intval($item['product_id']);
            $new_price = floatval($item['new_price']);
            if ($product_id > 0 && $new_price > 0) {
                $allow_product_list[$product_id] = $new_price;
            }
        }
        $flag = update_user_meta($user_id, "allow_product", $allow_product_list);
    }

    // Affiliate: Bulk update selling prices (markup)
    if ($func === 'product_prices') {
        $user_id = USER_ID;
        $group_product = []; // Organize by group_id
        $allow_product = get_allow_product_price($user_id);
        
        foreach ($prices as $item) {
            $product_id = intval($item['product_id']);
            $new_price = floatval($item['new_price']);
            $group = sanitize_text_field($item['group']);

            if ($product_id > 0 && $new_price > 0) {
                if ($group === 'allow') {
                    $allow_product[$product_id] = $new_price;
                } else {
                    if (!isset($group_product[$group])) $group_product[$group] = [];
                    $group_product[$group][$product_id] = $new_price;
                }
            }
        }
        // Save updates for each group and the individual list
        foreach ($group_product as $group_id => $products) {
            update_user_meta($user_id, "user_price_group_" . $group_id, $products);
        }
        $flag = update_user_meta($user_id, "user_price_allow", $allow_product);
    }

    if ($flag) wp_send_json_success("Prices updated successfully.");
    else wp_send_json_error("No changes were applied.");
    exit;
}
add_action('wp_ajax_bulk_update_prices', 'bulk_update_prices');

/**
 * AJAX: Saves category-based commission percentages for an affiliate.
 */
function save_commission_ajax()
{
    if (!isset($_POST['user_id'], $_POST['category_id'], $_POST['commission'])) {
        wp_send_json_error(['message' => 'Invalid data provided.']);
    }

    $user_id = intval($_POST['user_id']);
    $category_id = intval($_POST['category_id']);
    $commission = floatval($_POST['commission']);

    if (!$user_id || !$category_id || $commission < 0 || $commission > 100)
        wp_send_json_error(['message' => 'Data validation failed.']);

    $saved_commissions = get_category_commission($user_id);
    $saved_commissions[$category_id] = $commission;
    update_user_meta($user_id, 'category_commissions', json_encode($saved_commissions));

    wp_send_json_success(['message' => 'Category commission saved.']);
}
add_action('wp_ajax_save_commission', 'save_commission_ajax');

/**
 * AJAX: Removes a product from the affiliate's custom allowed list.
 */
function handle_remove_user_product()
{
    if (!is_user_logged_in()) wp_send_json_error(['message' => 'Login required.']);
    $user_id = isset($_POST['user_id']) ? intval($_POST['user_id']) : 0;
    if (!$user_id) wp_send_json_error(['message' => 'User ID missing.']);
    $product_id = isset($_POST['product_id']) ? intval($_POST['product_id']) : 0;
    if (!$product_id) wp_send_json_error(['message' => 'Product ID missing.']);
    
    $result = clear_allow_list_user($user_id, $product_id);
    if ($result) {
        wp_send_json_success(['message' => 'Product removed.']);
    } else {
        wp_send_json_error(['message' => 'Failed to remove product or product not found.']);
    }
}
add_action('wp_ajax_remove_user_product', 'handle_remove_user_product');

/**
 * AJAX: Saves product cost configuration for a specific Pricing Group.
 */
function save_product_group()
{
    if (!isset($_POST['group_id']) || !isset($_POST['products'])) {
        wp_send_json_error(['message' => 'Invalid parameters.']);
    }
    $group_id = intval($_POST['group_id']);
    $products = sanitize_text_field($_POST['products']);
    update_term_meta($group_id, 'selected_products', $products);
    wp_send_json_success(['message' => 'Group data saved successfully!']);
    exit;
}
add_action('wp_ajax_save_product_group', 'save_product_group');

/**
 * AJAX: Removes category commission setting for an affiliate.
 */
function remove_category()
{
    if (!isset($_POST['user_id']) || !isset($_POST['category_id'])) {
        wp_send_json_error(['message' => 'Invalid parameters.']);
    }
    $user_id = intval($_POST['user_id']);
    $category_id = sanitize_text_field($_POST['category_id']);
    $saved_commissions = get_category_commission($user_id);
    
    if (!isset($saved_commissions[$category_id])) {
        wp_send_json_error(['message' => 'Category not found in commission list.']);
    }
    unset($saved_commissions[$category_id]);
    update_user_meta($user_id, 'category_commissions', json_encode($saved_commissions));
    wp_send_json_success(['message' => 'Category commission removed.']);
    exit;
}
add_action('wp_ajax_remove_category', 'remove_category');
