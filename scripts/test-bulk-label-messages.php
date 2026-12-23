<?php
// Run with php scripts/test-bulk-label-messages.php. No network or label purchases.
if (PHP_SAPI !== 'cli' || defined('_PS_VERSION_')) {
    exit;
}
define('_PS_VERSION_', '8.2.1');
class Module { public $context; }
class ObjectModel {}
class Configuration { public static function get($key, ...$args) { return false; } }
class Tools
{
    public static function getValue($key, $default = false) { return $default; }
    public static function strlen($s) { return strlen($s); }
}
class Validate
{
    public static function isUnsignedId($x) { return $x > 0; }
    public static function isFloat($x) { return is_numeric($x); }
    public static function isLoadedObject($object) { return $object->id > 0; }
}
class OrderCarrier
{
    public $id, $id_order;
    public function __construct($id) { $this->id = $this->id_order = $id; }
}
class Order
{
    public $id, $reference = 'test', $id_shop = 1;
    public function __construct($id) { $this->id = $id; }
}
require_once dirname(__DIR__) . '/dhldp.php';

class BulkTestClient
{
    public $confirmations = array(), $warnings = array(), $errors = array(), $responseMessages = array();
    public function setApiVersionByIdShop($shop) {}
    public function getDefinedProducts($code, ...$args)
    {
        $product = array('params' => array('weight_package' => array('min' => 0.1, 'max' => 30)));
        if ($code === 'CUSTOMS') {
            $product['export_documents'] = true;
        }
        return $product;
    }
    public function getShipperCountry($id) { return 'DE'; }
    public function getApiVersion() { return '2.1'; }
}
class BulkTestModule extends DhlDp
{
    public $data = array(), $calls = array();
    public function __construct()
    {
        $this->dhldp_api_rest = new BulkTestClient();
        $this->context = (object) array('smarty' => $this);
    }
    public function assign($key, $value) { $this->data[$key] = $value; }
    public function l($s) { return $s; }
    public function getLastNonReturnLabelData($id) { return $id === 16; }
    public function getLabelRecipientAddress(...$args) { return array('Address' => array('Origin' => array('countryISOCode' => 'RO'))); }
    public function getFormattedAddedDhlProducts(...$args) { return array(array('code' => 'V53WPAK')); }
    public function createDhlDeliveryLabel($address, $code, $packages, $options, $id, ...$rest)
    {
        $this->calls[$id] = $packages[0]['weight'];
        if ($id === 15) {
            $this->dhldp_api_rest->errors = array('rejected');
            return false;
        }
        $this->dhldp_api_rest->confirmations = array('OK #' . $id);
        $this->dhldp_api_rest->warnings = $id === 11 ? array('notice') : array();
        return true;
    }
}
$rows = array();
foreach (array(11 => '0.6', 12 => '0', 13 => '0.6', 14 => '0.3', 15 => '1', 16 => '1') as $id => $weight) {
    $rows[$id] = array(
        'order_id' => $id, 'id_order_carrier' => $id, 'weight' => $weight,
        'id_address' => 2, 'id_carrier' => 1, 'dhl_product_code' => $id === 14 ? 'CUSTOMS:01' : 'V53WPAK:01',
        'length' => 20, 'height' => 15, 'width' => 10, 'dhl_shipment_date' => 'date',
    );
}
$module = new BulkTestModule();
$module->createDhlLabels($rows);
$data = $module->data;
if ($module->calls !== array(11 => 0.6, 13 => 0.6, 15 => 1.0)
    || $data['orders_confirmations'][11] !== array('OK #11')
    || $data['orders_warnings'][11] !== array('notice')
    || $data['orders_confirmations'][13] !== array('OK #13')
    || strpos($data['orders_errors'][12][0], 'Weight is invalid') !== 0
    || !in_array('No data of export document.', $data['orders_errors'][14], true)
    || $data['orders_errors'][15] !== array('rejected')) {
    throw new RuntimeException('Unexpected per-order messages or shipment requests');
}
foreach (array(12, 14, 15) as $id) {
    if (!empty($data['orders_confirmations'][$id]) || !empty($data['orders_warnings'][$id])) {
        throw new RuntimeException('Another order leaked a success or warning');
    }
}
echo "Bulk label validation, skipped labels and error isolation passed.\n";
