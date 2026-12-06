<?php

if (!defined('_PS_VERSION_')) {
    exit;
}

require_once __DIR__ . '/DHLDPDeliveryPreferences.php';

class DHLDPDeliveryPreferencesInstaller
{
    public static function install($module)
    {
        $db = Db::getInstance();
        $step = 'locate the installed module';
        try {
            // The upload request can retain a module instance without its database ID.
            if (empty($module->id)) {
                $module->id = (int) Module::getModuleIdByName('dhldp');
                if (!$module->id) {
                    throw new RuntimeException('Missing module ID.');
                }
            }

            $step = 'create the delivery preferences table';
            $table = _DB_PREFIX_ . 'dhldp_delivery_preference';
            $exists = $db->getValue("SELECT 1 FROM information_schema.tables WHERE table_schema = DATABASE()
                AND table_name = '" . pSQL($table) . "'", false);
            if (!$exists && !DHLDPDeliveryPreferences::install()) {
                throw new RuntimeException($db->getMsgError());
            }

            $step = 'register actionValidateOrder';
            if (!$module->registerHook('actionValidateOrder')) {
                throw new RuntimeException($db->getMsgError());
            }
        } catch (Exception $e) {
            $message = trim('dhldp could not ' . $step . '. ' . $e->getMessage());
            PrestaShopLogger::addLog($message, 3, null, 'Module', (int) $module->id, true);
            throw new RuntimeException($message, 0, $e);
        }
        return true;
    }
}
