<?php
/**
 * Template for the Affiliate Dashboard in the WooCommerce My Account area.
 * Displays affiliate stats, product lists, and custom markup management.
 */

global $current_user;
$user_id = $current_user->ID;
$affiliate_id = affwp_get_affiliate_id($user_id);
$status = affwp_get_affiliate_status($affiliate_id);
$aff_user_name = affwp_get_affiliate_username($affiliate_id);
$user_groups = wp_get_object_terms($user_id, 'user_group');

// Ensure only active affiliates can access the dashboard
if ($affiliate_id && $status === 'active') {
    // Retrieve financial statistics for the affiliate
    $unpaid_earnings = affwp_get_affiliate_unpaid_earnings($affiliate_id);
    $paid_earnings = affwp_get_affiliate_paid_earnings($affiliate_id);
    $locked_earnings = get_referrals_lock($affiliate_id);
    $pending_earnings = get_total_pending_earnings($affiliate_id);
?>
    <div class="affiliate-dashboard">
        <!-- Statistics Section -->
        <div class="affiliate-stats">
            <div class="stat-box">
                <span class="label">Total Paid</span>
                <span class="value"><?= convert_to_currency_vnd($paid_earnings); ?></span>
            </div>
            <div class="stat-box">
                <span class="label">Locked (Completed)</span>
                <span class="value"><?= convert_to_currency_vnd($locked_earnings); ?></span>
            </div>
            <div class="stat-box">
                <span class="label">Pending (Processing)</span>
                <span class="value"><?= convert_to_currency_vnd($pending_earnings['total']); ?></span>
            </div>
        </div>

        <!-- Dashboard Navigation Tabs -->
        <div class="affiliate-tabs">
            <ul class="nav-tabs">
                <li class="active"><a href="#products">Products</a></li>
                <li><a href="#report">Sales Report</a></li>
                <li><a href="#earnings">Earnings</a></li>
                <li><a href="#withdraw">Withdraw</a></li>
            </ul>
        </div>

        <div class="tab-content">
            <!-- Product Management Tab -->
            <div id="products" class="tab-pane active">
                <h3>Product Markup Management</h3>
                <p>Manage your custom selling prices for products you are authorized to promote.</p>
                <?php require_once 'tab-products.php'; ?>
            </div>

            <!-- Detailed Sales Report Tab -->
            <div id="report" class="tab-pane">
                <?php require_once 'tab-report.php'; ?>
            </div>

            <!-- Earnings History Tab -->
            <div id="earnings" class="tab-pane">
                <?php require_once 'tab-earnings.php'; ?>
            </div>

            <!-- Withdrawal Request Tab -->
            <div id="withdraw" class="tab-pane">
                <?php require_once 'withdraw-history.php'; ?>
            </div>
        </div>
    </div>

    <script>
        /**
         * Dynamic UI handling for the Affiliate Dashboard.
         * Includes tab switching and real-time profit calculations.
         */
        jQuery(document).ready(function($) {
            // Tab switching logic
            $('.nav-tabs a').on('click', function(e) {
                e.preventDefault();
                const target = $(this).attr('href');
                $('.nav-tabs li').removeClass('active');
                $(this).parent().addClass('active');
                $('.tab-pane').removeClass('active');
                $(target).addClass('active');
            });

            // Dynamic profit calculation as the affiliate types their selling price
            $(document).on("input", ".update-price-input", function() {
                const $input = $(this),
                    newPrice = parseInt($input.val().replace(/\D/g, "")) || 0,
                    costPrice = parseInt($input.data("cost")) || 0,
                    profit = newPrice - costPrice;

                const $profitDom = $input.closest("tr").find(".profit span");
                $profitDom.text(new Intl.NumberFormat("vi-VN").format(profit));
                
                if (profit < 0) {
                    $profitDom.css("color", "red");
                } else {
                    $profitDom.css("color", "green");
                }
            });
        });
    </script>
<?php
} else {
    // Message for users who are not yet registered or active affiliates
    echo '<div class="affiliate-notice">You are not currently an active Affiliate member. Please contact support to register.</div>';
}
?>
