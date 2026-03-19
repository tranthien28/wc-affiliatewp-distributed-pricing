<?php
/**
 * REST API Endpoints for the Affiliate system.
 * Provides data access for external applications and integrations.
 */

add_action('rest_api_init', function () {
    // Endpoint: Retrieve all referrals (commissions)
    register_rest_route('v1', '/referrals', [
        'methods'  => 'GET',
        'callback' => 'get_all_referrals',
        'permission_callback' => '__return_true', // Key verification is done within the callback
    ]);
    
    // Endpoint: Retrieve all affiliate users and their respective sales reports
    register_rest_route('v1', '/affiliate-users', [
        'methods'  => 'GET',
        'callback' => 'get_all_affiliate_users',
        'permission_callback' => '__return_true'
    ]);
});

/**
 * Callback: Fetches a list of all referrals.
 * Requires a valid 'key' parameter matching AFF_KEY for data access.
 */
function get_all_referrals(WP_REST_Request $request)
{
    $request_key = $request->get_param('key');

    if ($request_key !== AFF_KEY)
        return new WP_Error('invalid_key', '❌ Invalid API Key', ['status' => 403]);

    $page = $request->get_param('page') ? max(1, intval($request->get_param('page'))) : 1;
    $limit = -1; // Fetch all; pagination logic can be added if needed

    $referrals = affiliate_wp()->referrals->get_referrals([
        'number' => $limit,
    ]);

    if (empty($referrals))
        return rest_ensure_response(['message' => '✅ No referrals found']);

    $filtered_referrals = [];

    foreach ($referrals as $referral) {
        $affiliate_id = $referral->affiliate_id;
        $user_id = affwp_get_affiliate_user_id($affiliate_id);
        $user_info = get_userdata($user_id);
        $username = $user_info ? $user_info->display_name : 'Unknown';

        // Map technical statuses to human-readable English labels
        $status_mapping = [
            'pending' => 'Processing',
            'unpaid'  => 'Locked',
            'paid'    => 'Paid'
        ];

        $status_text = isset($status_mapping[$referral->status]) ? $status_mapping[$referral->status] : 'Unknown';

        // Parse custom JSON data to extract specific product info
        $custom_data = json_decode($referral->custom, true);
        $product_sku = '';
        if (isset($custom_data['id'])) {
            $product = wc_get_product($custom_data['id']);
            if ($product) $product_sku = $product->get_sku();
        }

        $user_price = $custom_data['user_price'] ?? 0;

        $filtered_referrals[] = [
            'affiliate_id' => $affiliate_id,
            'name'         => $username,
            'order_id'     => (int) $referral->reference,
            'amount'       => (float) $referral->amount,
            'date'         => $referral->date,
            'sku'          => $product_sku,
            'sold_at'      => $user_price,
            'status'       => $status_text
        ];
    }

    return rest_ensure_response([
        'referrals' => $filtered_referrals,
        'next_page' => (count($filtered_referrals) === $limit && $limit > 0) ? $page + 1 : null
    ]);
}

/**
 * Callback: Fetches all affiliate users and their aggregated performance data.
 */
function get_all_affiliate_users(WP_REST_Request $request)
{
    $request_key = $request->get_param('key');

    if ($request_key !== AFF_KEY)
        return new WP_Error('invalid_key', '❌ Invalid API Key', ['status' => 403]);

    $affiliates = affiliate_wp()->affiliates->get_affiliates(array(
        'number'  => -1,
        'order'   => 'DESC',
        'orderby' => 'affiliate_id',
        'fields'  => 'all',
    ));

    $filtered_user = [];
    foreach ($affiliates as $affiliate) {
        $affiliate_id = $affiliate->affiliate_id;
        $user_id = $affiliate->user_id;
        $user_info = get_userdata($user_id);
        $affiliate_status = $affiliate->status;

        $username = $user_info ? $user_info->display_name : 'Unknown';
        $registered = $user_info ? $user_info->user_registered : null;
        $email = $user_info ? $user_info->user_email : 'Unknown';

        // Map internal statuses to readable English
        $status_mapping = [
            'pending' => 'Pending',
            'active'  => 'Active',
            'inactive' => 'Inactive'
        ];
        $status_text = isset($status_mapping[$affiliate_status]) ? $status_mapping[$affiliate_status] : 'Unknown';

        // Retrieve product sales reports (leverages Meta caching)
        $products = get_user_referrals_grouped_by_products($affiliate_id);
        foreach ($products as $product_id => &$data) {
            $product = wc_get_product($product_id);
            if ($product) {
                $data['name'] = $product->get_name();
                $data['sku']  = $product->get_sku();
            } else {
                $data['name'] = '(Product Not Found)';
                $data['sku']  = null;
            }
            // Strip sensitive pricing fields from public API output
            unset($data['user_price'], $data['aff_price']);
        }

        $filtered_user[] = [
            'affiliate_id'     => $affiliate_id,
            'user_name'        => $username,
            'email'            => $email,
            'status'           => $status_text,
            'registered_date'  => $registered,
            'sales_reports'    => array_values($products)
        ];
    }
    return rest_ensure_response($filtered_user);
}
