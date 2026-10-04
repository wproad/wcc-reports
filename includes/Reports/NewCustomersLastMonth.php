<?php
/**
 * New Customers Last Month Report
 *
 * @package WCCReports
 */
namespace WCCREPORTS\Reports;

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly.
}

class NewCustomersLastMonth extends BaseReport {

    /**
     * Get the unique identifier for this report
     *
     * @return string
     */
    public function get_id(): string {
        return 'new_customers_last_month';
    }

    /**
     * Get the display title for this report
     *
     * @return string
     */
    public function get_title(): string {
        return 'مشتریان جدید ({days} روز گذشته)';
    }

    /**
     * Get the description for this report
     *
     * @return string
     */
    public function get_description(): string {
        return 'کاربرانی که در {days} روز گذشته ثبت‌نام کرده‌اند و در این بازه حداقل یک سفارش ثبت کرده‌اند';
    }

    /**
     * Get the full description for this report
     *
     * @return string
     */
    public function get_description_details(): string {
        return 'کاربرانی که در {days} شبانه‌روز گذشته تا لحظهٔ اجرای گزارش ثبت‌نام کرده‌اند و در همین بازه حداقل یک سفارش دارند. لازم نیست این سفارش اولین سفارش آن‌ها باشد؛ هم تاریخ ثبت‌نام و هم حداقل یک سفارش باید داخل این بازه باشد. فقط سفارش‌هایی با وضعیت‌های انتخاب‌شده در فیلتر بالای صفحه شمرده می‌شوند. مرز بازه ابتدای روز تقویمی نیست.';
    }

    /**
     * Get the SQL query to fetch user IDs for this report
     *
     * @return string
     */
    protected function get_sql_query(): string {
        global $wpdb;

        $order_table_name = $wpdb->prefix . 'wc_orders';
        $user_table_name = $wpdb->users;

        return "SELECT DISTINCT u.ID
                FROM {$user_table_name} u
                JOIN {$order_table_name} o ON u.ID = o.customer_id
                WHERE u.user_registered >= %s
                AND u.user_registered <= %s
                AND o.date_created_gmt >= %s
                AND o.date_created_gmt <= %s
                AND " . self::get_global_status_sql_condition();
    }


    /**
     * Get the parameters for the SQL query
     *
     * @param string $user_input
     * @return array
     */
    protected function get_parameters(string $user_input = ''): array {
        // Calculate the date range for the last month
        $user_params = $this->parse_user_parameters($user_input);
        $days = isset($user_params['days']) ? intval($user_params['days']) : 30;

        // Both user_registered and order dates are stored in GMT.
        $end_date = current_time('mysql', true);
        $start_date = gmdate('Y-m-d H:i:s', strtotime("-{$days} days", strtotime($end_date . ' UTC')));

        return [$start_date, $end_date, $start_date, $end_date];
    }


    public function get_parameter_placeholder(): string {
        return 'days=30';
    }

    public function get_parameter_label(): string {
        return 'پارامترها (تعداد روزها)';
    }
} 