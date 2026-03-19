<?php
if (isset($_GET['updated']) && $_GET['updated'] == 'true')
    wc_print_notice('Yêu cầu đã được gửi thành công!', 'success');


$navs = [
    'pending' => 'Đang xử lý',
    'unpaid' => 'Đang khóa',
    'paid' => 'Hoàn thành',
    'cancel' => 'Đã hủy',
    'rejected' => 'Từ chối',
];
$current_url = strtok($_SERVER['REQUEST_URI'], '?');
$query_args = $_GET;
$query_args['tab'] = isset($query_args['tab']) ? $query_args['tab'] : 'earnings';
unset($query_args['status']);
$pending_earnings = get_total_pending_earnings($affiliate_id);
$unpaid_earnings = affwp_get_affiliate_unpaid_earnings($affiliate_id);
$balance = wc_price(mycred_get_users_balance($user_id));

?>
<div class="dashboard-parameter earnings">
    <div class="values-bonus-block">
        <div id="acf_form_lightbox" class="lightbox-by-id lightbox-content lightbox-white mfp-hide">
            <div id="acf_form_wrapper" class="form-withdraw" data-balance="<?= mycred_get_users_balance($user_id) ?>">
                <h2>Rút tiền</h2>
                <div>Số dư: <?= $balance; ?></div>
                <?php
                acf_form(array(
                    'post_id'       => 'new_post',
                    'new_post'      => array(
                        'post_type'     => 'withdraw',
                        'post_status'   => 'pending'
                    ),
                    'field_groups' => [29266],
                    'submit_value'  => 'Gửi yêu cầu',
                ));
                ?>
                <div style="font-size: 14px; font-style: italic; color: #ff0000;">* Lệnh rút tiền sẽ được phê duyệt vào
                    ngày 5 tây hàng tháng</div>
            </div>
        </div>
        <p class="text-no-margin">
            Tổng hoa hồng
        </p>
        <div class="values-bonus-total">
            <h5>
                <?= $balance; ?>
            </h5>
        </div>
        <div class="values-bonus-processing">
            <a href="#">
                <img src="<?= THEME_URL ?>/assets/icon/refresh.svg" alt="icon">
            </a>
            <span class="label">
                Đang xử lý:
            </span>
            <span>
                <?= wc_price($pending_earnings['total']); ?>
                <a href="/my-account/affiliate?tab=earnings&status=pending">
                    <img src="<?= THEME_URL ?>/assets/icon/chevron-right-2.svg" alt="icon">
                </a>
            </span>
        </div>
        <div class="values-bonus-lock">
            <a href="#">
                <img src="<?= THEME_URL ?>/assets/icon/lock.svg" alt="icon">
            </a>
            <span class="label">
                Tạm khóa:
            </span>
            <span>
                <?= wc_price(get_referrals_lock($affiliate_id)); ?>
                <a href="/my-account/affiliate?tab=earnings&status=unpaid">
                    <img src="<?= THEME_URL ?>/assets/icon/chevron-right-2.svg" alt="icon">
                </a>
            </span>
        </div>

    </div>
    <div class="action-block">
        <div class="actions">
            <a href="/my-account/affiliate?tab=earnings&history=withdraw"
                class="history-btn btn btn-md btn-secondary ">Lịch
                sử rút
                tiền</a>
            <a href="#acf_form_lightbox" class="open-lightbox withdraw-btn btn btn-accept btn-md">Rút tiền *</a>
        </div>
        <div style="font-size: 14px; font-style: italic; color: #ffcc00;">* Lệnh rút tiền sẽ được phê duyệt vào ngày
            5 tây hàng
            tháng</div>
    </div>

    <!-- <ul class="card-info-list">
        <li class="card-info-item level">
            <div class="card-info-header">
                <span>
                    Cấp độ
                </span>
                <img src="<?= THEME_URL ?>/assets/img/aff-level.png" alt="icon">
            </div>
            <div class="card-info-content">
                <span>
                    Cấp 2
                </span>
                <img src="<?= THEME_URL ?>/assets/icon/chevron-right-2.svg" alt="icon">
            </div>
        </li>
        <li class="card-info-item bonus">
            <div class="card-info-header">
                <span>
                    Thưởng
                </span>
                <img src="<?= THEME_URL ?>/assets/img/bonus.png" alt="icon">
            </div>
            <div class="card-info-content">
                <span>
                    +1%
                </span>
                <img src="<?= THEME_URL ?>/assets/icon/chevron-right-2.svg" alt="icon">
            </div>
        </li>
    </ul> -->
</div>
<?php if (isset($_GET['history'])) {
    require_once 'withdraw-history.php';
} else { ?>
    <div class="affiliate-header">
        <h1>Thống kê thu nhập</h1>
        <div class="tab-container">
            <ul class="tab">
                <li class="<?= !isset($_GET['status']) ? "active" : ""; ?>">
                    <a href="/my-account/affiliate?tab=earnings">Tất cả</a>
                </li>
                <?php foreach ($navs as $key => $nav) { ?>
                    <li class="<?= (isset($_GET['status']) && $_GET['status'] === $key) ? 'active' : ""; ?>">
                        <a href="/my-account/affiliate?tab=earnings&status=<?= $key; ?>"><?= $nav; ?></a>
                    </li>
                <?php } ?>
            </ul>
        </div>
    </div>
    <?php
    $search_order_id = isset($_GET['order']) ? sanitize_text_field($_GET['order']) : '';

    $args = array(
        'affiliate_id' => $affiliate_id,
        'status'       => isset($_GET['status']) ? $_GET['status'] : '',
    );

    if (!empty($search_order_id))
        $args['reference'] = $search_order_id;

    $referrals = affiliate_wp()->referrals->get_referrals($args);

    ?>
    <div class="dashboard-table">
        <div class="dashboard-table-header">
            <span>
                <?php if (!$_GET['status']) {
                    echo 'Tất cả';
                } else {
                    echo $navs[$_GET['status']];
                } ?>
            </span>
            <form action="" method="GET" class="dashboard-table-search">
                <input type="hidden" name="tab"
                    value="<?php echo isset($_GET['tab']) ? esc_attr($_GET['tab']) : 'earnings'; ?>">
                <input type="text" placeholder="Tìm mã đơn" name="order"
                    value="<?php echo isset($_GET['order']) ? esc_attr($_GET['order']) : ''; ?>">
                <button type="submit"><img src="<?= THEME_URL ?>/assets/icon/search.svg" alt="icon"></button>
            </form>
        </div>
        <?php if (!empty($referrals)) {
            if (!wp_is_mobile()) {
        ?>
                <table class="referrals-table" cellspacing="0" cellpadding="10">
                    <thead>
                        <tr>
                            <th class="no-checkbox">Mã đơn</th>
                            <th>Ngày mua</th>
                            <th>Người mua</th>
                            <th>Thu nhập</th>
                            <th>Trạng thái</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($referrals as $key => $referral) :
                            $order_id = $referral->reference;
                            $amount = $referral->amount;
                            $status = $referral->status;
                            if ($order_id) :
                                $order = wc_get_order($order_id);
                                if ($order) :
                                    $order_date = $order->get_date_created()->date('d/m/Y');
                                    $customer_name = $order->get_billing_first_name() . ' ' . $order->get_billing_last_name();
                                    if (empty(trim($customer_name))) {
                                        $customer_name = 'Khách';
                                    } ?>
                                    <tr>
                                        <td>#<?php echo esc_html($order_id); ?></td>
                                        <td><?php echo esc_html($order_date); ?></td>
                                        <td><?php echo esc_html($customer_name); ?></td>
                                        <!-- <td><span class="bonus">10%</span></td> -->
                                        <td><span class="price"><?php echo wc_price($amount); ?></span></td>
                                        <td><span
                                                class="status status-<?php echo esc_html($status); ?>"><?php echo esc_html($navs[$status]); ?></span>
                                        </td>
                                    </tr>
                                <?php else : ?>
                                    <tr>
                                        <td colspan="5">Không tìm thấy đơn hàng cho ID: <?php echo esc_html($referral->referral_id); ?>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            <?php else : ?>
                                <tr>
                                    <td colspan="5">Không tìm thấy đơn hàng cho ID: <?php echo esc_html($referral->referral_id); ?>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php } else { ?>
                <ul class="income-statistics">
                    <?php foreach ($referrals as $key => $referral) :
                        $order_id = $referral->reference;
                        $amount = $referral->amount;
                        $status = $referral->status;
                        if ($order_id) :
                            $order = wc_get_order($order_id);
                            if ($order) :
                                $order_date = $order->get_date_created()->date('d/m/Y');
                                $customer_name = $order->get_billing_first_name() . ' ' . $order->get_billing_last_name();
                                if (empty(trim($customer_name))) {
                                    $customer_name = 'Khách';
                                }
                    ?>
                                <li class="income-card">
                                    <div class="income-card-header">
                                        <span class="order-id">#<?php echo esc_html($order_id); ?></span>
                                        <span class="order-status order-status-<?php echo esc_attr($status); ?>">
                                            <?php echo esc_html($navs[$status]); ?>
                                        </span>
                                    </div>
                                    <div class="income-card-content">
                                        <span>NGƯỜI MUA</span>
                                        <div class="grid">
                                            <div class="block-content">
                                                <span class="user-name"><?php echo esc_html($customer_name); ?></span>
                                                <span class="date"><?php echo esc_html($order_date); ?></span>
                                            </div>
                                            <div class="block-content">
                                                <!-- <span class="bonus">#</span> -->
                                                <span class="price">+<?php echo wc_price($amount); ?></span>
                                            </div>
                                        </div>
                                    </div>
                                </li>
                            <?php else : ?>
                                <li class="income-card">
                                    <div class="income-card-header">
                                        <span>Không tìm thấy đơn hàng cho ID: <?php echo esc_html($referral->referral_id); ?></span>
                                    </div>
                                </li>
                            <?php endif; ?>
                        <?php else : ?>
                            <li class="income-card">
                                <div class="income-card-header">
                                    <span>Không tìm thấy đơn hàng cho ID: <?php echo esc_html($referral->referral_id); ?></span>
                                </div>
                            </li>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </ul>
            <?php }
        } else { ?>
            <p style="text-align:center">Không có hoa hồng nào.</p>
        <?php } ?>
    </div>
<?php } ?>
<script>
    jQuery(document).ready(function($) {
        $('.open-lightbox').lazyMagnificPopup({
            type: 'inline',
            midClick: true,
            closeBtnInside: true
        });
    });
</script>
<style>
    #acf_form_wrapper {
        max-width: 600px;
        margin: 0 auto;
        padding: 20px;
        background: white;
        border-radius: 10px;
    }
</style>