<?php

if (!defined('_PS_VERSION_')) {
    exit;
}

function upgrade_module_3_2_16($module)
{
    // PrestaShop can record 3.2.15 even when its hook registration failed.
    require_once dirname(__DIR__) . '/classes/DHLDPDeliveryPreferencesInstaller.php';
    return DHLDPDeliveryPreferencesInstaller::install($module);
}
