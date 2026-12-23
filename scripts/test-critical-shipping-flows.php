<?php
/** Run with: php scripts/test-critical-shipping-flows.php (PDO SQLite). No DHL calls or e-mails. */
define('_PS_VERSION_', '1.7.8.0');
define('_DB_PREFIX_', 'test_');
define('_PS_MAIL_DIR_', __DIR__);
error_reporting(E_ALL & ~E_DEPRECATED);
set_error_handler(function ($severity, $message, $file, $line) {
    if (error_reporting() & $severity) { throw new ErrorException($message, 0, $severity, $file, $line); }
});
function checkFlow($ok, $message) { if (!$ok) { throw new RuntimeException($message); } }
function pSql($value) { return str_replace("'", "''", $value); }
class Module {}
class Hook { public static function exec() { return array(); } }
class Db
{
    public $pdo;
    private static $instance;
    public function __construct() { $this->pdo = new PDO('sqlite::memory:'); $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION); }
    public static function getInstance() { if (!self::$instance) { self::$instance = new self(); } return self::$instance; }
    public function getRow($sql) { return $this->pdo->query($sql)->fetch(PDO::FETCH_ASSOC); }
    public function getValue($sql) { return $this->pdo->query($sql)->fetchColumn(); }
    public function executeS($sql) { return $this->pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC); }
}
class ObjectModel
{
    const TYPE_INT = 1;
    const TYPE_STRING = 2;
    const TYPE_DATE = 3;
    const TYPE_FLOAT = 4;
    public $id;
    public static $failSave = false;
    public function __construct($id = null) {
        if ($id) {
            $def = static::$definition;
            $data = Db::getInstance()->getRow('SELECT * FROM test_' . $def['table'] . ' WHERE ' . $def['primary'] . '=' . (int)$id);
            checkFlow((bool)$data, 'Requested the wrong ObjectModel ID: ' . $id);
            $this->id = (int)$id;
            foreach ($def['fields'] as $field => $options) { $this->$field = $data[$field]; }
        }
    }
    public function save() {
        if (self::$failSave) { return false; }
        $def = static::$definition;
        $data = array();
        foreach ($def['fields'] as $field => $options) { $data[$field] = $this->$field; }
        $pdo = Db::getInstance()->pdo;
        if ($this->id) {
            $set = array_map(function ($key) { return $key . '=?'; }, array_keys($data));
            $sql = 'UPDATE test_' . $def['table'] . ' SET ' . implode(',', $set) . ' WHERE ' . $def['primary'] . '=' . (int)$this->id;
        } else {
            $sql = 'INSERT INTO test_' . $def['table'] . '(' . implode(',', array_keys($data)) . ') VALUES (' . implode(',', array_fill(0, count($data), '?')) . ')';
        }
        $pdo->prepare($sql)->execute(array_values($data));
        if (!$this->id) { $this->id = (int)$pdo->lastInsertId(); }
        return true;
    }
}
class Configuration
{
    public static $values = array();
    public static $shops = array();
    public static function get($key, $lang = null, $group = null, $shop = null) {
        if ($shop !== null && isset(self::$shops[$shop][$key])) { return self::$shops[$shop][$key]; }
        return isset(self::$values[$key]) ? self::$values[$key] : false;
    }
}
class Tools
{
    public static $downloads = array();
    public static $requested = array();
    public static function file_get_contents($path) {
        self::$requested[] = $path;
        if (array_key_exists($path, self::$downloads)) { return self::$downloads[$path]; }
        if (is_file($path)) { return file_get_contents($path); }
        throw new RuntimeException('Unexpected download: ' . $path);
    }
    public static function substr($value, $start, $length = null) { return mb_substr($value, $start, $length, 'UTF-8'); }
}
class OrderCarrier
{
    public $id_order;
    public $id;
    public $id_carrier = 1;
    public $tracking_number;
    public function update() {
        return Db::getInstance()->pdo->prepare('UPDATE test_order_carrier SET tracking_number=? WHERE id_order_carrier=?')
            ->execute(array($this->tracking_number, $this->id));
    }
    public function __construct($id) { $this->id = $id; $this->id_order = (int)Db::getInstance()->getValue('SELECT id_order FROM test_order_carrier WHERE id_order_carrier=' . (int)$id); }
}
class Order
{
    public $id;
    public $id_shop;
    public $id_lang = 1;
    public $id_customer = 10;
    public $id_carrier = 1;
    public $reference = 'ORDER';
    public function __construct($id) { $this->id = $id; $this->id_shop = (int)Db::getInstance()->getValue('SELECT id_shop FROM test_orders WHERE id_order=' . (int)$id); }
    public function getCurrentOrderState() { return (object)array('id' => 3); }
    public function hasInvoice() { return false; }
    public function getUniqReference() { return $this->reference; }
}
class Customer { public $firstname = 'Anna'; public $lastname = 'Mustermann'; public $email = 'test@example.test'; public function __construct($id) {} }
class OrderState { public $id; public function __construct($id) { $this->id = $id; } }
class Carrier { public function __construct($id, $lang) {} }
class Validate { public static function isLoadedObject($object) { return !empty($object->id); } }
class OrderHistory
{
    public static $changes = array();
    public $id_order;
    public $id_employee;
    public function changeIdOrderState($state, $order, $payment) { self::$changes[] = array($order->id, $state); }
    public function addWithemail($send) { return true; }
}
class Mail
{
    public static $messages = array();
    public static function Send(...$args) { self::$messages[] = $args; return true; }
}
require_once dirname(__DIR__) . '/dhldp.php';

class FlowApi extends PrestaShop\Module\dhldp\classes\DHLDPApiRest
{
    public $response;
    public $requests = array();
    public $trackingCalls = array();
    public $trackingStatus;
    public function getShipper($id_shop = null) { return array('name1' => 'Shop', 'countryISOCode' => 'DE', 'country' => 'DEU'); }
    public function getShipperDetails($packages) { return array('weight' => array('value' => 1), 'dim' => array('length' => 100, 'width' => 100, 'height' => 100)); }
    public function callDhlApi($function, $params, $id_shop = null) { $this->requests[] = $params; return $this->response; }
    public function getDhlReturnLabel($data, $id_shop = null) { $this->requests[] = $data; return $this->response; }
    public function callDhlTrackingApi($number, $id_shop = null) { $this->trackingCalls[] = array($number, $id_shop); return $this->trackingStatus; }
}
class FlowModule extends DhlDp
{
    private $directory;
    public function __construct($directory) { $this->directory = $directory; $this->dhldp_api_rest = new FlowApi($this, '2.1'); }
    public function l($message) { return $message; }
    public function getLocalPath() { return $this->directory; }
    public function getPathUri() { return '/modules/dhldp/'; }
    public function updateOrderStatus($id, $called_by = null) { return true; }
    public function getCountriesIDsForRA($code = null) { return array('iso_code3' => $code === 'FR' ? 'FRA' : 'DEU'); }
}

$pdo = Db::getInstance()->pdo;
foreach (array('DHLDPLabel', 'DHLDPPackage') as $model) {
    $def = $model::$definition;
    $columns = array($def['primary'] . ' INTEGER PRIMARY KEY AUTOINCREMENT');
    foreach ($def['fields'] as $field => $options) { $columns[] = $field . ($options['type'] === ObjectModel::TYPE_INT ? ' INTEGER' : ' TEXT'); }
    $pdo->exec('CREATE TABLE test_' . $def['table'] . '(' . implode(',', $columns) . ')');
}
$pdo->exec('CREATE TABLE test_orders(id_order INTEGER, id_shop INTEGER)');
$pdo->exec('CREATE TABLE test_order_carrier(id_order_carrier INTEGER, id_order INTEGER, tracking_number TEXT)');
$pdo->exec('INSERT INTO test_orders VALUES (1,1),(2,2)');
$pdo->exec('INSERT INTO test_order_carrier(id_order_carrier, id_order) VALUES (11,1),(22,2)');
$pdo->exec("INSERT INTO test_dhldp_label(id_dhldp_label,id_order_carrier,shipment_number) VALUES (5,11,'FIRST'),(9,22,'SECOND')");
$pdo->exec("INSERT INTO test_dhldp_package(id_dhldp_package,id_dhldp_label,shipment_number,last_track_delivery) VALUES (17,5,'FIRST',0),(31,9,'SECOND',NULL)");
Configuration::$values = array('DHLDP_DHL_API_VERSION' => '2.1', 'DHLDP_DHL_MODE' => 1, 'DHLDP_DHL_LIVE_EKP' => '1234567890');
Configuration::$shops[2] = array('DHLDP_DHL_CHANGE_OS_DELIVERED' => 17);
$directory = sys_get_temp_dir() . '/dhldp-flow-' . uniqid('', true) . '/';
mkdir($directory . 'pdfs', 0700, true);
$module = new FlowModule($directory);
$api = $module->dhldp_api_rest;
try {
    checkFlow((int)DHLDPPackage::getPackageIDByShipmentNumber('SECOND') === 31, 'Package ID confused with label ID');
    checkFlow((int)DHLDPPackage::getOrderByPackageID(31)['id_order'] === 2, 'Package linked to an unrelated order');
    checkFlow(DHLDPPackage::getPackagesForTracking(2) === array(array('shipment_number' => 'SECOND')), 'New NULL-status package omitted by cron');
    $api->trackingStatus = array('status-code' => 'transit', 'short-status' => 'In transit', 'delivery-event-flag' => 0);
    checkFlow($module->getTrackData('SECOND') === true, 'Successful tracking update returned false');
    checkFlow($api->trackingCalls === array(array('SECOND', 2)), 'Tracking used the wrong shop credentials');
    $package = new DHLDPPackage(31);
    checkFlow($package->last_track_status === 'transit' && $package->last_track_date_upd, 'Tracking not persisted');
    checkFlow((new DHLDPPackage(17))->last_track_status === null, 'Unrelated package changed');
    checkFlow($module->getTrackData('SECOND', 1) === false && count($api->trackingCalls) === 1, 'Cross-shop request accepted');
    $api->trackingStatus = false;
    checkFlow($module->getTrackData('SECOND', 2) === false, 'API failure accepted');
    checkFlow((new DHLDPPackage(31))->last_track_status === 'transit', 'API failure erased existing status');
    $api->trackingStatus = array('status-code' => 'delivered', 'short-status' => 'Delivered', 'delivery-event-flag' => 1);
    ObjectModel::$failSave = true;
    checkFlow($module->getTrackData('SECOND', 2) === false && !OrderHistory::$changes, 'Failed save marked order delivered');
    ObjectModel::$failSave = false;
    checkFlow($module->getTrackData('SECOND', 2) === true, 'Delivered update failed');
    checkFlow(OrderHistory::$changes === array(array(2, 17)), 'Wrong order or shop-specific delivered state changed');
    $callCount = count($api->trackingCalls);
    checkFlow($module->getTrackData('SECOND', 2) === true && count($api->trackingCalls) === $callCount, 'Delivered package queried again');
    checkFlow(DHLDPPackage::getPackagesForTracking(2) === array(), 'Delivered package remains in cron');

    // Drive the actual create-shipment path with both REST document representations.
    $pdf = "%PDF-1.4\nreturn label test\n%%EOF";
    $outboundUrl = 'https://example.test/outbound.pdf';
    $returnUrl = 'https://example.test/return.pdf?token=test';
    Tools::$downloads[$outboundUrl] = "%PDF-1.4\noutbound label\n%%EOF";
    Tools::$downloads[$returnUrl] = $pdf;
    Tools::$downloads['https://example.test/expired'] = '<html>Expired</html>';
    Configuration::$values['DHLDP_DHL_EPRINT_EMAIL'] = 'printer@example.test';
    $receiver = array('countryISOCode' => 'DE');
    $options = array('shipment_date' => '2026-11-24', 'addit_services' => array());
    Configuration::$shops[1]['DHLDP_DHL_LABEL_FORMAT'] = '910-300-600';
    Configuration::$shops[1]['DHLDP_DHL_RETOURE_LABEL_FORMAT'] = 'A4';
    foreach (array(array('url' => $returnUrl), array('b64' => base64_encode($pdf))) as $index => $document) {
        $api->response = array('items' => array(array('shipmentNo' => 'OUT' . $index, 'label' => array('url' => $outboundUrl), 'returnLabel' => $document)));
        $api->warnings = array();
        Mail::$messages = array();
        checkFlow($module->createDhlDeliveryLabel($receiver, 'V01PAK:01', array(), $options, 11, 'ORDER1', false, true, 0, 1, true), 'Outbound + return label failed');
        $label = Db::getInstance()->getRow("SELECT * FROM test_dhldp_label WHERE shipment_number='OUT" . $index . "'");
        checkFlow($label['return_label_url'] !== '' && (int)$label['with_return'] === 1, 'REST return document not stored');
        checkFlow(file_get_contents($module->getLabelFilePathByLabelUrl($label['return_label_url'])) === $pdf, 'Return PDF was not cached');
        checkFlow(count(Mail::$messages) === 2 && Mail::$messages[1][8]['return_label']['content'] === $pdf, 'ePrint return attachment missing or wrong');
        checkFlow($api->requests[count($api->requests) - 1]['ShipmentOrder']['services']['dhlRetoure']['billingNumber'] === '12345678900701', 'Enclosed return service missing from request');
        checkFlow(!$api->warnings, 'Valid return document produced a warning');
        $request = end($api->requests);
        checkFlow($request['printFormat'] === '910-300-600' && $request['retourePrintFormat'] === 'A4', 'Shop printer settings lost on label creation');
    }
    $api->response['items'][0]['shipmentNo'] = 'OUT-MISSING';
    unset($api->response['items'][0]['returnLabel']);
    checkFlow($module->createDhlDeliveryLabel($receiver, 'V01PAK:01', array(), $options, 11, 'ORDER1', false, true, 0, 1, true), 'Booked outbound shipment should be preserved when return PDF is absent');
    checkFlow($api->warnings && Db::getInstance()->getValue("SELECT COUNT(*) FROM test_dhldp_label WHERE shipment_number='OUT-MISSING'") == 1, 'Missing return not reported without losing outbound record');
    foreach (array(array('b64' => '!!!'), array('b64' => base64_encode('<html>Error</html>')), array('url' => 'https://example.test/expired'), array('url' => 'https://example.test/unavailable'), array('url' => 'file:///secret')) as $document) {
        checkFlow($module->saveDhlLabelDocument($document, 'invalid') === '', 'Invalid PDF accepted');
    }
    checkFlow(!is_file($directory . 'pdfs/invalid.pdf'), 'Invalid PDF written to disk');

    $paket = $api->getDefinedProducts('V01PAK', 'DE', 'DE', '2.1');
    checkFlow(in_array('NoNeighbourDelivery', $paket['services'], true), 'No neighbour delivery missing from DHL Paket selector');
    $api->response = array();
    foreach (array(
        array('V01PAK:01', array('NoNeighbourDelivery' => '1'), true),
        array('V01PAK:01', array(), false),
        array('V01PAK:01', array('NoticeOfNonDeliverability' => '1'), true),
        array('V01PAK:01', array('NoNeighbourDelivery' => '0', 'NoticeOfNonDeliverability' => '1'), false),
        array('V62KP:01', array('NoNeighbourDelivery' => '1'), false),
    ) as list($product, $additional, $enabled)) {
        $neighbourOptions = $options;
        $neighbourOptions['addit_services'] = $additional;
        $requests = count($api->requests);
        $module->createDhlDeliveryLabel($receiver, $product, array(), $neighbourOptions, 11, 'NEIGHBOUR', false, false, 0, 1, true);
        checkFlow(count($api->requests) === $requests + 1, 'No shipment request for neighbour test');
        $request = end($api->requests);
        $services = $request['ShipmentOrder']['services'] ?? array();
        checkFlow($enabled ? ($services['noNeighbourDelivery'] ?? null) === true : !array_key_exists('noNeighbourDelivery', $services), 'Unexpected noNeighbourDelivery value for ' . $product);
    }
    $neighbourOptions['addit_services'] = array('NoNeighbourDelivery' => '1', 'PreferredNeighbour' => 'Muster');
    $requests = count($api->requests);
    checkFlow(!$module->createDhlDeliveryLabel($receiver, 'V01PAK:01', array(), $neighbourOptions, 11, 'CONFLICT', false, false, 0, 1, true)
        && count($api->requests) === $requests && !empty($api->errors), 'Contradictory neighbour services accepted');
    $api->errors = array();

    $eu = $api->getDefinedProducts('V54EPAK', 'AT', 'DE', '2.1');
    checkFlow(in_array('BulkyGoods', $eu['services'], true), 'Sperrgut is missing from the Europaket service selector');
    $api->response = array();
    $bulkyOptions = $options;
    $bulkyOptions['addit_services']['BulkyGoods'] = 1;
    $austria = array('countryISOCode' => 'AT');
    $module->createDhlDeliveryLabel($austria, 'V54EPAK:01', array(), $bulkyOptions, 11, 'EU', false, false, 0, 1, true);
    $request = end($api->requests);
    checkFlow($request['ShipmentOrder']['services']['bulkyGoods'] === true && $request['printFormat'] === '910-300-600'
        && !isset($request['retourePrintFormat']), 'Europaket lost Sperrgut or inherited a return format');
    Configuration::$shops[1]['DHLDP_DHL_LABEL_FORMAT'] = '100x70mm';
    $module->createDhlDeliveryLabel($austria, 'V54EPAK:01', array(), $options, 11, 'EU', false, false, 0, 1, true);
    $request = end($api->requests);
    checkFlow(!isset($request['ShipmentOrder']['services']['bulkyGoods']) && !isset($request['printFormat']), 'Europaket added an unselected service or an incompatible format');
    $module->createDhlDeliveryLabel($receiver, 'V62KP:01', array(), $bulkyOptions, 11, 'KP', false, false, 0, 1, true);
    $request = end($api->requests);
    checkFlow($request['printFormat'] === '100x70mm' && !isset($request['ShipmentOrder']['services']['bulkyGoods']), 'Kleinpaket lost its format or inherited Sperrgut');

    // The separate Returns API must also handle PDF URL and base64 responses.
    Configuration::$values['DHLDP_DHL_RETURN_MAIL'] = 1;
    $service = new PrestaShop\Module\dhldp\Service\DHLRestService($module, $api);
    foreach (array('DE', 'FR') as $index => $country) {
        $api->response = array('shipmentNo' => 'RET' . $index, 'label' => $index ? array('url' => $returnUrl) : array('b64' => base64_encode($pdf)));
        Mail::$messages = array();
        checkFlow($service->createReturnLabel(array('country' => array('countryISOCode' => $country)), 11, 'ORDER1', 40 + $index, 1), 'Online return label failed');
        $label = Db::getInstance()->getRow("SELECT * FROM test_dhldp_label WHERE shipment_number='RET" . $index . "'");
        checkFlow((int)$label['is_return'] === 1 && (int)$label['id_order_return'] === 40 + $index, 'Return lost its order-return link');
        checkFlow(Mail::$messages[0][8]['dhl_return_label']['content'] === $pdf, 'Customer return PDF missing');
    }
    $api->response = array('shipmentNo' => 'RET-INVALID', 'label' => array('b64' => '!!!'));
    Mail::$messages = array();
    checkFlow(!$service->createReturnLabel(array('country' => array('countryISOCode' => 'DE')), 11, 'ORDER1', 50, 1), 'Invalid online-return PDF accepted');
    checkFlow($api->errors && !Mail::$messages && Db::getInstance()->getValue("SELECT COUNT(*) FROM test_dhldp_label WHERE shipment_number='RET-INVALID'") == 0, 'Invalid return PDF stored or sent');

    // Modern PrestaShop orders have no shipping_number property.
    Configuration::$values['DHLDP_DHL_INTRANSIT_MAIL'] = 1;
    foreach (array('updateOrderCarrierWithTrackingNumber', 'updateDPOrderCarrierWithTrackingNumber') as $index => $method) {
        $number = 'TRACK' . $index;
        Mail::$messages = array();
        checkFlow($module->$method(11, $number), 'Tracking number update failed');
        checkFlow(Db::getInstance()->getValue('SELECT tracking_number FROM test_order_carrier WHERE id_order_carrier=11') === $number, 'Tracking number not persisted on the carrier');
        checkFlow(Mail::$messages[0][3]['{shipping_number}'] === $number, 'Tracking number missing from the in-transit email');
    }
    echo "Critical shipping flow checks passed (SQLite persistence, tracking, return PDFs and mail attachments).\n";
} finally {
    foreach (glob($directory . 'pdfs/*') as $file) { unlink($file); }
    rmdir($directory . 'pdfs');
    rmdir($directory);
}
