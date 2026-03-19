<div id="history-withdraw">
    <div class="affiliate-header affiliate-header-admin">
        <div class="c-flex-row tab-container back-action">
            <span class="btn btn-back">
                <img src="<?= THEME_URL ?>/assets/icon/chevron-left-2.svg" alt="icon-back">
                Trở lại
            </span>
            <h3>
                Lịch sử rút tiền
            </h3>
        </div>
    </div>
    <?php
    $args = array(
        'post_type'      => 'withdraw',
        'post_status' => 'any',
        'author'         => $user_id,
        'posts_per_page' => 10,
    );
    $query = new WP_Query($args);
    if ($query->have_posts()) :
    ?>

        <div class="history-withdraw-list">
            <?php while ($query->have_posts()) : $query->the_post();
                $stt = get_field('_status');
            ?>
                <div class="history-withdraw-item">
                    <div class="history-withdraw-item-top">
                        <div>
                            <span class="price <?= $stt === 'Từ chối' ? 'plus' : '' ?>">
                                <?= $stt === 'Từ chối' ? '+' : '-';
                                echo wc_price((int) get_field('_amount')); ?>
                            </span>
                            <span class="date">
                                <?= get_the_date('d/m/Y'); ?>
                            </span>
                        </div>
                        <span class="history-status history-status-<?= sanitize_title($stt) ?>">
                            <?= $stt; ?>
                        </span>
                    </div>
                    <div class="dashed-divider"></div>
                    <div class="history-withdraw-item-bottom">
                        <div class="bank-info">
                            <span class="bank-number">
                                Số tài khoản: <?= get_field('_stk'); ?>
                            </span>
                            <span class="bank-name">
                                Ngân hàng: <?= get_field('_bank'); ?>
                            </span>

                        </div>
                        <div class="user-info">
                            <span class="user-name">Tên: <?= get_field('_name'); ?></span>
                            <span class="user-info">DT: <?= get_field('_sdt'); ?>
                            </span>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>
    <?php
    else :
        echo '<p>Không có yêu cầu rút tiền nào.</p>';
    endif;
    wp_reset_postdata();
    // echo facetwp_display('facet', 'pagination');
    ?>
</div>
<style>
    .affiliate-header:not(.affiliate-header-admin) {
        display: none;
    }

    .dashboard-parameter.earnings {
        display: none;
    }
</style>