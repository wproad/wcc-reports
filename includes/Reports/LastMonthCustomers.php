<?php
/**
 * New Customers Last Month Report
 *
 * @package WCCReports
 */
namespace WCCREPORTS\Reports;

use WCCREPORTS\Core\Logger;

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly.
}

class LastMonthCustomers extends BaseReport {

    /**
     * Get the unique identifier for this report
     *
     * @return string
     */
    public function get_id(): string {
        return 'last_month_customers';
    }

    /**
     * Get the display title for this report
     *
     * @return string
     */
    public function get_title(): string {
        return 'مشتریان {days} روز اخیر';
    }

    /**
     * Get the description for this report
     *
     * @return string
     */
    public function get_description(): string {
        return 'تعداد سفارش در {days} روز گذشته. min حداقل و max حداکثر است. max=0 یعنی در این بازه هیچ خریدی نبوده';
    }

    /**
     * Get the full description for this report
     *
     * @return string
     */
    public function get_description_details(): string {
        return 'همهٔ حساب‌های وردپرس، از جمله مدیرها و کسانی که هرگز نخریده‌اند، بر اساس تعداد سفارش در {days} شبانه‌روز گذشته تا لحظهٔ اجرا. تعداد، تعداد سفارش است نه تعداد قلم کالا، و فقط وضعیت‌های انتخاب‌شده در فیلتر بالای صفحه شمرده می‌شوند. min حداقل و max حداکثر این تعداد است. اگر فقط max نوشته شود حداقل صفر است؛ اگر هیچ‌کدام نوشته نشود حداقل ۱ و حداکثر نامحدود است. max=0 یعنی در این بازه هیچ سفارش واجد شرایطی ندارند، نه اینکه قبلاً مشتری بوده‌اند.';
    }

    /**
     * Get the SQL query to fetch user IDs for this report
     *
     * @return string
     */
    protected function get_sql_query(): string {
        global $wpdb;

        $order_table_name = $wpdb->prefix . 'wc_orders';

        return "SELECT u.ID
                FROM {$wpdb->users} u
                LEFT JOIN {$order_table_name} o
                    ON u.ID = o.customer_id
                    AND o.date_created_gmt >= %s
                    AND o.date_created_gmt <= %s
                    AND " . self::get_global_status_sql_condition() . "
                GROUP BY u.ID
                HAVING COUNT(o.id) >= %d
                AND COUNT(o.id) <= %d";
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

        // Order dates are stored in GMT.
        $end_date = current_time('mysql', true);
        $start_date = gmdate('Y-m-d H:i:s', strtotime("-{$days} days", strtotime($end_date . ' UTC')));

        return [$start_date, $end_date];
    }

    protected function get_end_parameters(string $user_input = ''): array {
        $user_params = $this->parse_user_parameters($user_input);
        $has_min = isset($user_params['min']) && $user_params['min'] !== '';
        $has_max = isset($user_params['max']) && $user_params['max'] !== '';

        if ($has_min) {
            $min = intval($user_params['min']);
        } elseif ($has_max) {
            $min = 0;
        } else {
            $min = 1;
        }

        $max = $has_max ? intval($user_params['max']) : 999999999;

        return [$min, $max];
    }

    public function get_parameter_placeholder(): string {
        return 'days=30, min=1';
    }

    public function get_parameter_label(): string {
        return 'پارامترها (تعداد روزها، حداقل و حداکثر تعداد سفارش)';
    }

    public function get_parameter_help(): array {
        return [
            'items' => [
                [
                    'sample' => 'days=30, min=1',
                    'text' => 'حساب‌هایی که در ۳۰ شبانه‌روز گذشته حداقل ۱ سفارش با وضعیت انتخاب‌شده داشته‌اند.',
                ],
                [
                    'sample' => 'days=30, max=0',
                    'text' => 'همهٔ حساب‌های وردپرس که در این بازه هیچ سفارش واجد شرایطی نداشته‌اند، شامل کسانی که هرگز نخریده‌اند.',
                ],
                [
                    'sample' => 'days=30, max=1',
                    'text' => 'حساب‌هایی با ۰ یا ۱ سفارش واجد شرایط. چون min نوشته نشده، حداقل صفر است.',
                ],
                [
                    'sample' => 'days=30, min=2, max=5',
                    'text' => 'حساب‌هایی که در این بازه حداقل ۲ و حداکثر ۵ سفارش واجد شرایط داشته‌اند.',
                ],
                [
                    'sample' => 'days=30, min=1, max=1',
                    'text' => 'حساب‌هایی که در این بازه دقیقاً ۱ سفارش واجد شرایط داشته‌اند.',
                ],
            ],
            'note' => 'فقط وضعیت‌های انتخاب‌شده در فیلتر بالای صفحه شمرده می‌شوند. اگر حداقل از حداکثر بزرگ‌تر باشد، مثلاً حداقل ۱ و حداکثر ۰، نتیجه‌ای نیست.',
        ];
    }

} 