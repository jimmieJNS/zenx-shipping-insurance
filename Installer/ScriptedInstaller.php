<?php
use Zencart\PluginSupport\ScriptedInstaller as ScriptedInstallBase;

class ScriptedInstaller extends ScriptedInstallBase
{
    /**
     * Settings live with the other order-total modules (configuration
     * group 6) so they are edited in Modules > Order Total >
     * Shipping Insurance.
     *
     * key => [title, default, description, set_function, use_function]
     */
    public static function settingDefs(): array
    {
        return [
            'MODULE_ORDER_TOTAL_SHIPPING_INSURANCE_STATUS' => [
                'Enable Shipping Insurance', 'true',
                'Offer optional shipping insurance at checkout?',
                "zen_cfg_select_option(['true', 'false'], ", null,
            ],
            'MODULE_ORDER_TOTAL_SHIPPING_INSURANCE_SORT_ORDER' => [
                'Sort Order', '295',
                'Sort order of display. Keep after Shipping and before Tax.',
                null, null,
            ],
            'MODULE_ORDER_TOTAL_SHIPPING_INSURANCE_TYPE' => [
                'Premium Calculation', 'percent',
                'Charge a percentage of the merchandise subtotal, or a flat amount?',
                "zen_cfg_select_option(['percent', 'flat'], ", null,
            ],
            'MODULE_ORDER_TOTAL_SHIPPING_INSURANCE_PERCENT' => [
                'Insurance Percentage', '1.00',
                'Percentage of the merchandise subtotal (before shipping and tax) charged when Premium Calculation is percent. Example: 1.00 = 1%.',
                null, null,
            ],
            'MODULE_ORDER_TOTAL_SHIPPING_INSURANCE_FLAT' => [
                'Flat Insurance Amount', '4.95',
                'Flat premium charged when Premium Calculation is flat.',
                null, 'currencies->format',
            ],
            'MODULE_ORDER_TOTAL_SHIPPING_INSURANCE_MIN_PREMIUM' => [
                'Minimum Premium', '0',
                'Minimum premium charged. Set to 0 for no minimum.',
                null, 'currencies->format',
            ],
            'MODULE_ORDER_TOTAL_SHIPPING_INSURANCE_MAX_PREMIUM' => [
                'Maximum Premium', '0',
                'Maximum premium charged. Set to 0 for no maximum.',
                null, 'currencies->format',
            ],
            'MODULE_ORDER_TOTAL_SHIPPING_INSURANCE_MIN_ORDER' => [
                'Minimum Order Subtotal', '0',
                'Only offer insurance when the merchandise subtotal is at least this amount. Set to 0 to offer it on every shipped order.',
                null, 'currencies->format',
            ],
            'MODULE_ORDER_TOTAL_SHIPPING_INSURANCE_DEFAULT_SELECTED' => [
                'Pre-select Insurance Checkbox', 'false',
                'Should the insurance checkbox start checked? The customer can always uncheck it. Default is unchecked (opt-in).',
                "zen_cfg_select_option(['true', 'false'], ", null,
            ],
            'MODULE_ORDER_TOTAL_SHIPPING_INSURANCE_TAX_CLASS' => [
                'Tax Class', '0',
                'Use the following tax class on the insurance premium.',
                'zen_cfg_pull_down_tax_classes(', 'zen_get_tax_class_title',
            ],
            'MODULE_ORDER_TOTAL_SHIPPING_INSURANCE_EXCLUDED_SHIPPING' => [
                'Excluded Shipping Modules', 'storepickup,posinstore',
                'Comma-separated shipping module codes that never offer insurance (pickup methods by default).',
                null, null,
            ],
        ];
    }

    protected function executeInstall()
    {
        $sort = 1;
        foreach (self::settingDefs() as $key => [$title, $default, $description, $setFunction, $useFunction]) {
            $properties = [
                'configuration_title' => $title,
                'configuration_value' => $default,
                'configuration_description' => $description,
                'configuration_group_id' => 6,
                'sort_order' => $sort++,
            ];
            if ($setFunction !== null) {
                $properties['set_function'] = $setFunction;
            }
            if ($useFunction !== null) {
                $properties['use_function'] = $useFunction;
            }
            $this->addConfigurationKey($key, $properties);
        }

        $this->updateInstalledOrderTotals(true);
        parent::executeInstall();
    }

    protected function executeUninstall()
    {
        $this->updateInstalledOrderTotals(false);
        $this->deleteConfigurationKeys(array_keys(self::settingDefs()));
        parent::executeUninstall();
    }

    /**
     * Add/remove ot_insurance.php in MODULE_ORDER_TOTAL_INSTALLED,
     * positioned immediately before ot_tax.php when present.
     */
    protected function updateInstalledOrderTotals(bool $install): void
    {
        global $db;

        $result = $db->Execute(
            "SELECT configuration_value FROM " . TABLE_CONFIGURATION
            . " WHERE configuration_key = 'MODULE_ORDER_TOTAL_INSTALLED' LIMIT 1"
        );
        if ($result->EOF) {
            return;
        }

        $modules = array_values(array_filter(
            array_map('trim', explode(';', (string)$result->fields['configuration_value'])),
            static fn ($value) => $value !== ''
        ));
        $modules = array_values(array_diff($modules, ['ot_insurance.php']));

        if ($install) {
            $tax_pos = array_search('ot_tax.php', $modules, true);
            if ($tax_pos === false) {
                $modules[] = 'ot_insurance.php';
            } else {
                array_splice($modules, $tax_pos, 0, ['ot_insurance.php']);
            }
        }

        $db->Execute(
            "UPDATE " . TABLE_CONFIGURATION
            . " SET configuration_value = '" . $db->prepare_input(implode(';', $modules)) . "',"
            . " last_modified = now()"
            . " WHERE configuration_key = 'MODULE_ORDER_TOTAL_INSTALLED'"
        );
    }
}
