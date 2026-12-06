<?php

if (!defined('_PS_VERSION_')) {
    exit;
}

function upgrade_module_3_2_15($module)
{
    require_once dirname(__DIR__) . '/classes/DHLDPDeliveryPreferencesInstaller.php';
    return DHLDPDeliveryPreferencesInstaller::install($module);
}

