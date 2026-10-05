<?php
/**
 * Recent VIP Users Report
 *
 * @package WCCReports
 */
namespace WCCREPORTS\Reports;

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly.
}

class RecentVipUsers extends BaseReport {

    /**
     * User meta key storing when the user last became VIP.
     *
     * GMT datetime (Y-m-d H:i:s). Written by the theme when VIP is granted
     * and removed when VIP is taken away.
     */
    private const USER_VIP_SINCE_META_KEY = 'vip_since';

    /**
     * Get the unique identifier for this report
     *
     * @return string
     */
    public function get_id(): string {
        return 'recent_vip_users';
    }

    /**
     * Get the display title for this report
     *
     * @return string
     */
    public function get_title(): string {
        return 'کاربرانی که در {days} روز گذشته VIP شده‌اند';
    }

    /**
     * Get the description for this report
     *
     * @return string
     */
    public function get_description(): string {
        return 'کاربرانی که در {days} روز گذشته VIP شده اند.';
    }

    /**
     * Get the full description for this report
     *
     * @return string
     */
    public function get_description_details(): string {
        return 'فهرست کسانی که در {days} روز اخیر VIP شده‌اند و این دسترسی هنوز برایشان فعال است. شمارش از لحظهٔ VIP شدن شروع می‌شود و تا همین الان که گزارش را می‌گیرید ادامه دارد، نه از ابتدای روز. اگر VIP کسی برداشته شود از فهرست خارج می‌شود، و اگر بعداً دوباره VIP شود تاریخ جدیدش ملاک است. کسی که VIP است ولی تاریخ VIP شدنش ثبت نشده در این گزارش نمی‌آید. تعداد سفارش در این محاسبه نقشی ندارد و فیلتر وضعیت سفارش بالای صفحه هم روی این کارت اثری ندارد. اگر تعداد روز نوشته نشود یا کمتر از ۱ باشد، ۱۰ روز حساب می‌شود.';
    }

    /**
     * The query does not use the global order-status placeholders, so it
     * runs outside the default SQL parameter merge.
     *
     * @return string
     */
    protected function get_sql_query(): string {
        return '';
    }

    /**
     * @param string $user_input
     * @return array
     */
    protected function get_parameters(string $user_input = ''): array {
        return [];
    }

    /**
     * @return bool
     */
    protected function use_wordpress_query(): bool {
        return true;
    }

    /**
     * Get user IDs whose stored VIP grant date falls in the requested window.
     *
     * @param string $user_input
     * @return array
     */
    protected function get_wp_query(string $user_input = ''): array {
        global $wpdb;

        $user_params = $this->parse_user_parameters($user_input);
        $days = isset($user_params['days']) ? intval($user_params['days']) : 10;
        if ($days < 1) {
            $days = 10;
        }

        // vip_since is stored in GMT.
        $end_date = current_time('mysql', true);
        $start_date = gmdate('Y-m-d H:i:s', strtotime("-{$days} days", strtotime($end_date . ' UTC')));

        $sql = "SELECT DISTINCT um.user_id
            FROM {$wpdb->usermeta} um
            WHERE um.meta_key = %s
              AND um.meta_value >= %s
              AND um.meta_value <= %s";

        $user_ids = $wpdb->get_col($wpdb->prepare(
            $sql,
            self::USER_VIP_SINCE_META_KEY,
            $start_date,
            $end_date
        ));

        return $user_ids ?: array();
    }

    /**
     * @return string
     */
    public function get_parameter_placeholder(): string {
        return 'days=10';
    }

    /**
     * @return string
     */
    public function get_parameter_label(): string {
        return 'پارامترها (تعداد روزها)';
    }

    /**
     * @return array{items?: array<int, array{sample: string, text: string}>, note?: string}
     */
    public function get_parameter_help(): array {
        return array(
            'items' => array(
                array(
                    'sample' => 'days=10',
                    'text' => 'کسانی که در ۱۰ روز گذشته VIP شده‌اند.',
                ),
                array(
                    'sample' => 'days=30',
                    'text' => 'همان فهرست برای ۳۰ روز گذشته.',
                ),
            ),
            'note' => 'فقط تاریخ VIP شدن ملاک است، نه تعداد سفارش.',
        );
    }
}
