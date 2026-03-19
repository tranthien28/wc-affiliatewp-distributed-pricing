<?php

$total_earnings = affwp_get_affiliate_earnings($affiliate_id);
$unpaid_earnings = affwp_get_affiliate_unpaid_earnings($affiliate_id);


$referral_code = affwp_get_affiliate_referral_url($affiliate_id);
$pending_earnings = get_total_pending_earnings($affiliate_id);
$current_user = wp_get_current_user();
$user_id = $current_user->ID;

?>
<div class="tab-dashboard">
    <div class="dashboard-parameter">
        <div class="dashboard-nb">
            <div class="values-bonus-block">
                <div id="acf_form_lightbox" class="lightbox-by-id lightbox-content lightbox-white mfp-hide">
                    <div id="acf_form_wrapper">
                        <?php
                        acf_form(array(
                            'post_id'       => 'new_post',
                            'new_post'      => array(
                                'post_type'     => 'withdraw',
                                'post_status'   => 'pending'
                            ),
                            'submit_value'  => 'Gửi yêu cầu'
                        ));
                        ?>
                    </div>
                </div>
                <p class="text-no-margin">
                    Hoa hồng
                </p>
                <div class="values-bonus-total">
                    <h5>
                        <?= do_shortcode('[mycred_my_balance]'); ?>đ
                    </h5>
                    <a href="/my-account/affiliate?tab=earnings">
                        <img src="<?= THEME_URL ?>/assets/icon/chevron-right-2.svg" alt="icon">
                    </a>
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
            <!-- Block withdraw -->
            <!-- <div class="action-block overview">
                <div class="actions">
                    <a href="/my-account/affiliate?tab=earnings&history=withdraw"
                        class="history-btn btn btn-md btn-secondary ">Lịch
                        sử rút
                        tiền</a>
                    <a href="#acf_form_lightbox" class="open-lightbox withdraw-btn btn btn-accept btn-md">Rút tiền *</a>
                </div>
                <div style="font-size: 14px; font-style: italic; color: #ffcc00;">* Lệnh rút tiền sẽ được phê duyệt vào ngày
                    5 tây hàng
                    tháng
                </div>
            </div> -->
            <!-- End withdraw -->
        </div>
        <ul class="card-info-list">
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
        </ul>
        <div class="dashboard-decor"></div>
    </div>

    <?php if (isset($_GET['history'])) {
        require_once 'withdraw-history.php';
    } else {
    ?>
    <div class="dashboard-referral">
        <div class="referral-header">
            <span>
                Mã giới thiệu của bạn
            </span>
            <div class="referral-copy">
                <!-- <span>
                        NVB110424
                    </span> -->
                <img src="<?= THEME_URL ?>/assets/icon/copy-2.svg" alt="icon">
            </div>
        </div>
        <div class="referral-content">
            <span>
                Liên kết giới thiệu của bạn
            </span>
            <div class="referral-links">
                <div class="referral-link">
                    <span>
                        <?= $referral_code; ?>
                    </span>
                    <button class="copy">
                        Sao chép
                    </button>
                </div>
                <div class="divider"></div>
                <ul class="referral-share">
                    <li><a href=""><img src="<?= THEME_URL ?>/assets/icon/facebook-1.svg" alt=""></a></li>
                    <li><a href=""><img src="<?= THEME_URL ?>/assets/icon/zalo-1.svg" alt=""></a></li>
                    <li class="open-modal-qr" data-modal="shareModal">
                        Quét Mã <img src="<?= THEME_URL ?>/assets/icon/aff-qr.svg" alt="">
                    </li>
                    <!-- <li class="open-modal" data-modal="shareModal"><img src="<?= THEME_URL ?>/assets/icon/dot-line.svg" alt=""></li> -->
                </ul>
            </div>
        </div>
        <div class="referral-decor">
            <img src="<?= THEME_URL ?>/assets/img/referral-decor.png" alt="decor">
        </div>
    </div>
    <div class="dashboard-table">
        <div class="dashboard-table-header">
            <span>
                Thống kê sản phẩm
            </span>
            <!-- <div class="dashboard-table-search">
                <input type="text" placeholder="Tìm tên sản phẩm">
                <img src="<?= THEME_URL ?>/assets/icon/search.svg" alt="icon">
            </div> -->
        </div>
        <?php
            $products = get_user_referrals_grouped_by_products($affiliate_id);
            if (is_array($products)) {
                if (!wp_is_mobile()) {
            ?>
        <table>
            <thead>
                <tr>
                    <th class="product-info-row no-checkbox" style="padding-left: 20px;"><span>Sản phẩm</span></th>
                    <th style="text-align: center;"><span>Đã bán</span> <img src="<?= THEME_URL ?>/assets/icon/sort.svg"
                            alt="icon"></span></th>
                    <th style="text-align: right;"><span>Doanh thu</span> <img
                            src="<?= THEME_URL ?>/assets/icon/sort.svg" alt="icon"></span></th>
                    <th style="text-align: right;"><span>Hoa hồng</span> <img
                            src="<?= THEME_URL ?>/assets/icon/sort.svg" alt="icon"></span></th>
                </tr>
            </thead>
            <tbody>
                <?php
                            foreach ($products as $product_id => $data) {
                                $product = wc_get_product($product_id);
                                if ($product) {
                                    $image_url = $product->get_image_id() ? wp_get_attachment_url($product->get_image_id()) : 'https://placehold.co/72x72';
                                    $sku = $product->get_sku();
                                    $name = $product->get_name();
                            ?>
                <tr>
                    <td class="product-info-col no-checkbox">
                        <div class="product-info">
                            <img src="<?= esc_url($image_url); ?>" alt="<?= esc_attr($name); ?>">
                            <div>
                                <p><?= esc_html($name); ?></p>
                                <small>SKU: <?= esc_html($sku ?: 'Không có SKU'); ?></small>
                            </div>
                        </div>
                    </td>
                    <td style="text-align: center;"><span><?= esc_html($data['quantity']); ?></span></td>
                    <td style="text-align: right;"><span><?= wc_price($data['total_revenue']); ?></span></td>
                    <td style="text-align: right;"><span><?= wc_price($data['amount']); ?></span></td>
                </tr>
                <?php
                                }
                            }
                            ?>
            </tbody>
        </table>
        <?php } ?>
        <ul class="statistic-list-mb">
            <?php foreach ($products as $product_id => $data) :
                        $product = wc_get_product($product_id);
                        if ($product) :
                            $image_url = $product->get_image_id() ? wp_get_attachment_url($product->get_image_id()) : 'https://placehold.co/72x72';
                            $sku = $product->get_sku();
                            $name = $product->get_name();
                            $quantity = $data['quantity'];
                            $total_revenue = $data['total_revenue'];
                            $amount = $data['amount'];
                    ?>
            <li>
                <div class="product-info">
                    <img src="<?= esc_url($image_url); ?>" alt="<?= esc_attr($name); ?>">
                    <div>
                        <p><?= esc_html($name); ?></p>
                        <small>SKU: <?= esc_html($sku ?: 'Không có SKU'); ?></small>
                    </div>
                </div>
                <div class="statistic-details">
                    <div class="statistic-block">
                        <span>Đã bán</span>
                        <p><?= esc_html($quantity); ?></p>
                    </div>
                    <div class="divider"></div>
                    <div class="statistic-block">
                        <span>Doanh thu</span>
                        <p><?= wc_price($total_revenue); ?></p>
                    </div>
                    <div class="divider"></div>
                    <div class="statistic-block">
                        <span>Thu nhập</span>
                        <p><?= wc_price($amount); ?></p>
                    </div>
                </div>
            </li>
            <?php endif; ?>
            <?php endforeach; ?>
        </ul>
        <?php  } else { ?>
        <p style="text-align:center">Không tìm thấy sản phẩm nào.</p>
        <?php } ?>
    </div>

    <div id="shareModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <p>Giới thiệu cho bạn bè</p>
                <img src="<?= THEME_URL ?>/assets/icon/close.svg" alt="close" class="close">
            </div>
            <?php
                $qrCodeUrl = "https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=" . urlencode($referral_code);
                echo "<img src='$qrCodeUrl' alt='QR Code'>";
                ?>
            <div class="modal-body">
                <div class="modal-img-box">
                    <button>
                        <img src="<?= THEME_URL ?>/assets/icon/download.svg" alt="icon">
                        <span>
                            Lưu ảnh
                        </span>
                    </button>
                    <div class="modal-img-qr">
                        <img src="<?= THEME_URL ?>/assets/icon/qr.svg" alt="qr">
                        <span>NVB110424</span>
                    </div>
                </div>
                <div class="modal-block">
                    <span>Mã giới thiệu</span>
                    <div class="modal-line-item">
                        <span>NVB110424</span>
                        <img src="<?= THEME_URL ?>/assets/icon/copy-2.svg" alt="icon">
                    </div>
                </div>
                <div class="modal-block">
                    <span>Link giới thiệu</span>
                    <div class="modal-line-item">
                        <span>nvbplay.vn/nmtnn110424</span>
                        <img src="<?= THEME_URL ?>/assets/icon/copy-2.svg" alt="icon">
                    </div>
                </div>
                <div class="divider line-full"></div>
                <div class="share-block">
                    <span>Chia sẻ </span>
                    <ul class="socials">
                        <li>
                            <a href="">
                                <img src="<?= THEME_URL ?>/assets/icon/facebook-share-modal.svg" alt="icon">
                                <span>facebook</span>
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
    <div id="qrModal" class="modal">
        <div class="modal-content qr-modal">
            <span class="trigger-close">
                <img src="<?= THEME_URL ?>/assets/icon/close-white.svg" alt="close" class="close">
            </span>
            <div class="modal-body">
                <div class="card" id='capture'>
                    <div class="card-header">
                        <!-- <img src="<?= THEME_URL ?>/assets/img/avatar.jpeg" alt="icon"> -->
                        <?php echo get_avatar($user_id, 70); ?>
                        <div class="card-info">
                            <span class="card-info-title">
                                <?php
                                    echo $current_user->display_name;
                                    ?>
                            </span>
                            <span class="card-info-subtitle">
                                Chia sẻ để mời bạn bè!
                            </span>
                        </div>
                    </div>
                    <div class="card-body">
                        <?php
                            $qrCodeUrl = "https://api.qrserver.com/v1/create-qr-code/?size=1000x1000&data=" . urlencode($referral_code);
                            echo "<img src='$qrCodeUrl' id='qr-code' alt='QR Code'>";
                            ?>
                        <span>
                            Quét QR để tham gia & nhận ngay ưu đãi hấp dẫn! 🚀
                        </span>
                    </div>
                </div>
                <ul class="actions">
                    <!-- <li>
                        <a href="">
                            <span><img src="<?= THEME_URL ?>/assets/icon/share.svg" alt="icon"></span>
                            <p>Chia sẻ</p>
                        </a>
                    </li> -->
                    <li class="download-qr">
                        <a href="javascript:void(0);">
                            <span><img src="<?= THEME_URL ?>/assets/icon/download-qr.svg" alt="icon"></span>
                            <p>Lưu ảnh</p>
                        </a>
                    </li>
                    <!-- <li>
                        <a href="">
                            <span><img src="<?= THEME_URL ?>/assets/icon/refresh-qr.svg" alt="icon"></span>
                            <p>Làm mới</p>
                        </a>
                    </li> -->
                </ul>
            </div>
        </div>
    </div>

    <?php } ?>
</div>