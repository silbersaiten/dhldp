<?php

define('_PS_VERSION_', '9.0.0');
define('_DB_PREFIX_', 'shop_');
define('_MYSQL_ENGINE_', 'InnoDB');

class Db
{
    public $tableExists = false;
    public $creates = 0;
    public static function getInstance()
    {
        static $db;
        return $db ?: ($db = new self());
    }
    public function getValue($sql, $useCache) { return $this->tableExists; }
    public function execute($sql) { ++$this->creates; return $this->tableExists = true; }
    public function getMsgError() { return ''; }
}
function pSQL($value) { return $value; }
class Module
{
    public $id;
    public $hookWorks = true;
    public $hook;
    public static function getModuleIdByName($name) { return $name === 'dhldp' ? 27 : 0; }
    public function registerHook($hook)
    {
        $this->hook = $hook;
        return $this->id === 27 && $this->hookWorks;
    }
}
class PrestaShopLogger
{
    public static $error;
    public static function addLog($message, $severity, $code, $type, $id, $allowDuplicate) { self::$error = $message; }
}

require dirname(__DIR__) . '/upgrade/upgrade-3.2.15.php';
require dirname(__DIR__) . '/upgrade/upgrade-3.2.16.php';

// An object loaded before upload only exposes the legacy Module methods.
$module = new Module();
$module->hookWorks = false;
try {
    upgrade_module_3_2_15($module);
    throw new LogicException('Failed registration must interrupt the upgrade.');
} catch (RuntimeException $e) {
    if (strpos($e->getMessage(), 'register actionValidateOrder') === false || PrestaShopLogger::$error !== $e->getMessage()) {
        throw $e;
    }
}
$module->id = null;
$module->hookWorks = true;
if (!upgrade_module_3_2_16($module) || $module->hook !== 'actionValidateOrder' || Db::getInstance()->creates !== 1) {
    throw new LogicException('The recovery must register the hook using the saved ID and preserve the existing table.');
}
if (!upgrade_module_3_2_15($module) || !upgrade_module_3_2_16($module) || Db::getInstance()->creates !== 1) {
    throw new LogicException('Both migrations must tolerate a retry.');
}
echo "Delivery preferences migration recovery checks passed.\n";
