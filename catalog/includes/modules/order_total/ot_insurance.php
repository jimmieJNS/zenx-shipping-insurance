<?php
/**
 * ot_insurance order-total module
 *
 * Optional shipping insurance selected by the customer during checkout.
 * The premium is either a percentage of the merchandise subtotal or a
 * flat amount, as configured in Modules > Order Total > Shipping Insurance.
 *
 * Part of the zenX Shipping Insurance encapsulated plugin.
 */

// zen_config() is provided by the One-Page Checkout plugin on stores that have
// it; on a stock store it does not exist. It only reads a defined configuration
// constant (or returns the default), so define the same tiny helper here when
// it is missing. The guard keeps this from colliding with OPC when present.
if (!function_exists('zen_config')) {
    function zen_config(string $key, mixed $default = null): mixed
    {
        return defined($key) ? constant($key) : $default;
    }
}

class ot_insurance extends base
{
    public string $code;
    public string $title;
    public string $description;
    public int|null $sort_order;
    public bool $enabled = false;
    public bool $credit_class = true;
    public string $user_prompt = '';
    public array $output = [];
    public int $tax_class = 0;
    public float $premium = 0.0;

    protected $_check;

    public function __construct()
    {
        $this->code = 'ot_insurance';
        $this->title = defined('MODULE_ORDER_TOTAL_SHIPPING_INSURANCE_TITLE')
            ? MODULE_ORDER_TOTAL_SHIPPING_INSURANCE_TITLE
            : 'Shipping Insurance';
        $this->description = defined('MODULE_ORDER_TOTAL_SHIPPING_INSURANCE_DESCRIPTION')
            ? MODULE_ORDER_TOTAL_SHIPPING_INSURANCE_DESCRIPTION
            : 'Optional shipping insurance selected by the customer at checkout.';
        $sort_order = zen_config('MODULE_ORDER_TOTAL_SHIPPING_INSURANCE_SORT_ORDER');
        $this->sort_order = ($sort_order === null) ? null : (int)$sort_order;
        $this->tax_class = (int)zen_config('MODULE_ORDER_TOTAL_SHIPPING_INSURANCE_TAX_CLASS', 0);
        $this->enabled = $this->isEnabled();
        $this->output = [];
    }

    public function isEnabled(): bool
    {
        return zen_config('MODULE_ORDER_TOTAL_SHIPPING_INSURANCE_STATUS', 'false') === 'true'
            && $this->sort_order !== null;
    }

    /**
     * Merchandise value used for the percentage calculation and for the
     * minimum-order test. Shipping and tax are deliberately excluded.
     */
    protected function merchandiseSubtotal(): float
    {
        global $order;
        if (isset($order) && is_object($order) && isset($order->info['subtotal'])) {
            return max(0.0, (float)$order->info['subtotal']);
        }
        if (isset($_SESSION['cart']) && is_object($_SESSION['cart'])
            && method_exists($_SESSION['cart'], 'show_total')) {
            return max(0.0, (float)$_SESSION['cart']->show_total());
        }
        return 0.0;
    }

    protected function shippingModuleCode(): string
    {
        $id = $_SESSION['shipping']['id'] ?? '';
        if (!is_string($id) || $id === '') {
            return '';
        }
        $pos = strpos($id, '_');
        return strtolower($pos === false ? $id : substr($id, 0, $pos));
    }

    public function isEligible(): bool
    {
        if (!$this->enabled || (defined('IS_ADMIN_FLAG') && IS_ADMIN_FLAG === true)) {
            return false;
        }

        // Nothing to insure on a virtual-only cart.
        if (isset($_SESSION['cart']) && is_object($_SESSION['cart'])
            && method_exists($_SESSION['cart'], 'get_content_type')
            && $_SESSION['cart']->get_content_type() === 'virtual') {
            return false;
        }

        $subtotal = $this->merchandiseSubtotal();
        if ($subtotal <= 0) {
            return false;
        }
        $minimum_order = max(0.0, (float)zen_config('MODULE_ORDER_TOTAL_SHIPPING_INSURANCE_MIN_ORDER', 0));
        if ($subtotal < $minimum_order) {
            return false;
        }

        // A shipping method must be selected, and pickup methods (nothing
        // is shipped) are excluded by default.
        $shipping_code = $this->shippingModuleCode();
        if ($shipping_code === '') {
            return false;
        }
        $excluded = array_filter(array_map(
            static fn ($value) => strtolower(trim((string)$value)),
            explode(',', (string)zen_config(
                'MODULE_ORDER_TOTAL_SHIPPING_INSURANCE_EXCLUDED_SHIPPING',
                'storepickup,posinstore'
            ))
        ));
        if (in_array($shipping_code, $excluded, true)) {
            return false;
        }

        return $this->calculatePremium() > 0;
    }

    public function calculatePremium(): float
    {
        global $currencies, $order;

        $type = strtolower((string)zen_config('MODULE_ORDER_TOTAL_SHIPPING_INSURANCE_TYPE', 'percent'));
        if ($type === 'flat') {
            $premium = max(0.0, (float)zen_config('MODULE_ORDER_TOTAL_SHIPPING_INSURANCE_FLAT', 0));
        } else {
            $percent = max(0.0, (float)zen_config('MODULE_ORDER_TOTAL_SHIPPING_INSURANCE_PERCENT', 0));
            $premium = $this->merchandiseSubtotal() * $percent / 100;
        }

        $minimum = max(0.0, (float)zen_config('MODULE_ORDER_TOTAL_SHIPPING_INSURANCE_MIN_PREMIUM', 0));
        $maximum = max(0.0, (float)zen_config('MODULE_ORDER_TOTAL_SHIPPING_INSURANCE_MAX_PREMIUM', 0));
        if ($premium > 0 && $minimum > 0) {
            $premium = max($premium, $minimum);
        }
        if ($maximum > 0) {
            $premium = min($premium, $maximum);
        }

        $decimals = 2;
        if (isset($currencies) && is_object($currencies)
            && method_exists($currencies, 'get_decimal_places')) {
            $currency = $order->info['currency'] ?? ($_SESSION['currency'] ?? '');
            if ($currency !== '') {
                $decimals = (int)$currencies->get_decimal_places($currency);
            }
        }
        return function_exists('zen_round')
            ? (float)zen_round($premium, $decimals)
            : round($premium, $decimals);
    }

    public function isSelected(): bool
    {
        if (isset($_SESSION['shipping_insurance_selected'])) {
            return !empty($_SESSION['shipping_insurance_selected']);
        }
        return zen_config('MODULE_ORDER_TOTAL_SHIPPING_INSURANCE_DEFAULT_SELECTED', 'false') === 'true';
    }

    /**
     * Checkbox shown in the credit-selection block on both the standard
     * checkout_payment page and One-Page Checkout.
     */
    public function credit_selection(): array
    {
        global $currencies, $order;

        if (!$this->isEligible()) {
            return [];
        }

        $premium = $this->calculatePremium();
        $type = strtolower((string)zen_config('MODULE_ORDER_TOTAL_SHIPPING_INSURANCE_TYPE', 'percent'));
        if ($type === 'flat') {
            $instructions = MODULE_ORDER_TOTAL_SHIPPING_INSURANCE_TEXT_FLAT;
        } else {
            $percent = rtrim(rtrim(number_format(
                (float)zen_config('MODULE_ORDER_TOTAL_SHIPPING_INSURANCE_PERCENT', 0),
                4,
                '.',
                ''
            ), '0'), '.');
            $instructions = sprintf(MODULE_ORDER_TOTAL_SHIPPING_INSURANCE_TEXT_PERCENT, $percent);
        }
        if ($this->tax_class > 0) {
            $instructions .= MODULE_ORDER_TOTAL_SHIPPING_INSURANCE_TEXT_PLUS_TAX;
        }

        $premium_text = (isset($currencies) && is_object($currencies))
            ? $currencies->format(
                $premium,
                true,
                $order->info['currency'] ?? ($_SESSION['currency'] ?? ''),
                $order->info['currency_value'] ?? 1
            )
            : number_format($premium, 2);

        // NOTE: no Bootstrap `form-check-input` class here. That class renders
        // `appearance:none` + a 1px #dee2e6 border on white, which is effectively
        // invisible on checkout, so Apply looked like it did nothing. A plain
        // checkbox renders like Store Credit's (ot_sc) box right below it.
        $field = zen_draw_hidden_field('cot_insurance_present', '1')
            . zen_draw_checkbox_field(
                'cot_insurance',
                '1',
                $this->isSelected(),
                'id="cot-insurance"'
            );

        return [
            'id' => $this->code,
            'module' => $this->title,
            'redeem_instructions' => '<p>' . $instructions . '</p>',
            'checkbox' => '',
            'fields' => [
                [
                    'title' => MODULE_ORDER_TOTAL_SHIPPING_INSURANCE_TEXT_ADD
                        . ' (+' . $premium_text . ')',
                    'field' => $field,
                    'tag' => 'cot-insurance',
                ],
            ],
        ];
    }

    /**
     * Record the checkbox state. The hidden marker distinguishes
     * "customer unchecked the box" from "field was not on this request"
     * (for example returning to checkout_one after clicking Apply).
     */
    public function collect_posts(): void
    {
        if (($_POST['cot_insurance_present'] ?? '') === '1') {
            $_SESSION['shipping_insurance_selected'] = (($_POST['cot_insurance'] ?? '') === '1');
            if (empty($_SESSION['shipping_insurance_selected'])) {
                unset($_SESSION['cot_insurance']);
            }
        }
    }

    public function clear_posts(): void
    {
        unset($_SESSION['shipping_insurance_selected'], $_SESSION['cot_insurance']);
    }

    public function use_credit_amount(): bool
    {
        return false;
    }

    public function update_credit_account($i): void
    {
    }

    public function apply_credit(): void
    {
        // Nothing to redeem; clear_posts() removes the session selection
        // after the order has been created.
    }

    public function process(): void
    {
        global $order, $currencies;

        // Guard against a second process() call on the same order object
        // without the totals having been reset in between.
        if (!empty($this->output)) {
            return;
        }
        $this->premium = 0.0;

        if (!$this->isEligible() || !$this->isSelected()) {
            return;
        }

        $premium = $this->calculatePremium();
        if ($premium <= 0) {
            return;
        }
        $this->premium = $premium;

        $tax_amount = 0.0;
        if ($this->tax_class > 0 && function_exists('zen_get_tax_locations')) {
            $tax_address = zen_get_tax_locations();
            $tax_rate = zen_get_tax_rate(
                $this->tax_class,
                $tax_address['country_id'],
                $tax_address['zone_id']
            );
            $tax_description = zen_get_tax_description(
                $this->tax_class,
                $tax_address['country_id'],
                $tax_address['zone_id']
            );
            $tax_amount = (float)zen_calculate_tax($premium, $tax_rate);
            $order->info['tax'] += $tax_amount;
            if (!isset($order->info['tax_groups'][$tax_description])) {
                $order->info['tax_groups'][$tax_description] = 0;
            }
            $order->info['tax_groups'][$tax_description] += $tax_amount;
        }

        $order->info['total'] += $premium + $tax_amount;

        $display_value = $premium;
        if (defined('DISPLAY_PRICE_WITH_TAX') && DISPLAY_PRICE_WITH_TAX === 'true') {
            $display_value += $tax_amount;
        }

        $this->output[] = [
            'title' => $this->title . ':',
            'text' => $currencies->format(
                $display_value,
                true,
                $order->info['currency'],
                $order->info['currency_value']
            ),
            'value' => $display_value,
        ];
    }

    public function check(): int
    {
        global $db;
        if (!isset($this->_check)) {
            $check_query = $db->Execute(
                "SELECT configuration_value FROM " . TABLE_CONFIGURATION
                . " WHERE configuration_key = 'MODULE_ORDER_TOTAL_SHIPPING_INSURANCE_STATUS' LIMIT 1"
            );
            $this->_check = $check_query->RecordCount();
        }
        return $this->_check;
    }

    public function keys(): array
    {
        return [
            'MODULE_ORDER_TOTAL_SHIPPING_INSURANCE_STATUS',
            'MODULE_ORDER_TOTAL_SHIPPING_INSURANCE_SORT_ORDER',
            'MODULE_ORDER_TOTAL_SHIPPING_INSURANCE_TYPE',
            'MODULE_ORDER_TOTAL_SHIPPING_INSURANCE_PERCENT',
            'MODULE_ORDER_TOTAL_SHIPPING_INSURANCE_FLAT',
            'MODULE_ORDER_TOTAL_SHIPPING_INSURANCE_MIN_PREMIUM',
            'MODULE_ORDER_TOTAL_SHIPPING_INSURANCE_MAX_PREMIUM',
            'MODULE_ORDER_TOTAL_SHIPPING_INSURANCE_MIN_ORDER',
            'MODULE_ORDER_TOTAL_SHIPPING_INSURANCE_DEFAULT_SELECTED',
            'MODULE_ORDER_TOTAL_SHIPPING_INSURANCE_TAX_CLASS',
            'MODULE_ORDER_TOTAL_SHIPPING_INSURANCE_EXCLUDED_SHIPPING',
        ];
    }

    public function install(): void
    {
        global $db;

        $settings = [
            ['Enable Shipping Insurance', 'MODULE_ORDER_TOTAL_SHIPPING_INSURANCE_STATUS', 'true',
                'Offer optional shipping insurance at checkout?', 1,
                "zen_cfg_select_option(['true', 'false'], ", null],
            ['Sort Order', 'MODULE_ORDER_TOTAL_SHIPPING_INSURANCE_SORT_ORDER', '295',
                'Sort order of display. Keep after Shipping and before Tax.', 2, null, null],
            ['Premium Calculation', 'MODULE_ORDER_TOTAL_SHIPPING_INSURANCE_TYPE', 'percent',
                'Charge a percentage of the merchandise subtotal, or a flat amount?', 3,
                "zen_cfg_select_option(['percent', 'flat'], ", null],
            ['Insurance Percentage', 'MODULE_ORDER_TOTAL_SHIPPING_INSURANCE_PERCENT', '1.00',
                'Percentage of the merchandise subtotal (before shipping and tax) charged when Premium Calculation is percent. Example: 1.00 = 1%.', 4, null, null],
            ['Flat Insurance Amount', 'MODULE_ORDER_TOTAL_SHIPPING_INSURANCE_FLAT', '4.95',
                'Flat premium charged when Premium Calculation is flat.', 5, null, 'currencies->format'],
            ['Minimum Premium', 'MODULE_ORDER_TOTAL_SHIPPING_INSURANCE_MIN_PREMIUM', '0',
                'Minimum premium charged. Set to 0 for no minimum.', 6, null, 'currencies->format'],
            ['Maximum Premium', 'MODULE_ORDER_TOTAL_SHIPPING_INSURANCE_MAX_PREMIUM', '0',
                'Maximum premium charged. Set to 0 for no maximum.', 7, null, 'currencies->format'],
            ['Minimum Order Subtotal', 'MODULE_ORDER_TOTAL_SHIPPING_INSURANCE_MIN_ORDER', '0',
                'Only offer insurance when the merchandise subtotal is at least this amount. Set to 0 to offer it on every shipped order.', 8, null, 'currencies->format'],
            ['Pre-select Insurance Checkbox', 'MODULE_ORDER_TOTAL_SHIPPING_INSURANCE_DEFAULT_SELECTED', 'false',
                'Should the insurance checkbox start checked? The customer can always uncheck it. Default is unchecked (opt-in).', 9,
                "zen_cfg_select_option(['true', 'false'], ", null],
            ['Tax Class', 'MODULE_ORDER_TOTAL_SHIPPING_INSURANCE_TAX_CLASS', '0',
                'Use the following tax class on the insurance premium.', 10,
                'zen_cfg_pull_down_tax_classes(', 'zen_get_tax_class_title'],
            ['Excluded Shipping Modules', 'MODULE_ORDER_TOTAL_SHIPPING_INSURANCE_EXCLUDED_SHIPPING', 'storepickup,posinstore',
                'Comma-separated shipping module codes that never offer insurance (pickup methods by default).', 11, null, null],
        ];

        foreach ($settings as [$title, $key, $value, $description, $sort, $set_function, $use_function]) {
            $db->Execute(
                "INSERT IGNORE INTO " . TABLE_CONFIGURATION
                . " (configuration_title, configuration_key, configuration_value, configuration_description,"
                . " configuration_group_id, sort_order, use_function, set_function, date_added) VALUES ("
                . "'" . $db->prepare_input($title) . "', "
                . "'" . $db->prepare_input($key) . "', "
                . "'" . $db->prepare_input($value) . "', "
                . "'" . $db->prepare_input($description) . "', "
                . "6, " . (int)$sort . ", "
                . ($use_function === null ? 'NULL' : "'" . $db->prepare_input($use_function) . "'") . ", "
                . ($set_function === null ? 'NULL' : "'" . $db->prepare_input($set_function) . "'") . ", "
                . "now())"
            );
        }
    }

    public function remove(): void
    {
        global $db;
        $db->Execute(
            "DELETE FROM " . TABLE_CONFIGURATION
            . " WHERE configuration_key IN ('" . implode("', '", $this->keys()) . "')"
        );
    }
}
