<?php

require_once dirname(__DIR__) . '/classes/DHLDPDeliveryPreferences.php';
require_once dirname(__DIR__) . '/classes/DHLDPApiRest.php';

class Tools
{
    public static function strlen($value) { return mb_strlen($value, 'UTF-8'); }
    public static function substr($value, $start, $length) { return mb_substr($value, $start, $length, 'UTF-8'); }
}

function expectPreference($condition, $message)
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$available = array('preferredDay' => array('available' => true, 'validDays' => array(
    array('start' => '2026-11-28T00:00:00+01:00'),
    array('start' => '2026-11-26T00:00:00+01:00'),
    array('start' => '2026-11-26T00:00:00+01:00'),
    array('start' => '2026-11-29T00:00:00+01:00'),
    array('start' => '2026-11-31T00:00:00+01:00'),
    array('start' => '2026-11-23T00:00:00+01:00'),
)));
$days = DHLDPDeliveryPreferences::offeredDays($available, '2026-11-24');
expectPreference($days === array('2026-11-26', '2026-11-28'), 'Use the offered German local dates, including Saturday.');
$available['preferredDay']['available'] = false;
expectPreference(DHLDPDeliveryPreferences::offeredDays($available, '2026-11-24') === array(), 'Unavailable service offered dates.');
$services = array('PreferredLocation', 'PreferredNeighbour', 'PreferredDay');
$text = str_repeat('ä', 100);
$values = DHLDPDeliveryPreferences::values('PreferredNeighbour', $text, $days[0], $services, $days);
expectPreference($values['PreferredLocation'] === '' && $values['PreferredNeighbour'] === $text, 'Store exactly one handover instruction.');
expectPreference(!DHLDPDeliveryPreferences::values('PreferredLocation', $text . 'x', '', $services, $days), 'Overlong location accepted.');
expectPreference(!DHLDPDeliveryPreferences::values('PreferredNeighbour', '  ', '', $services, $days), 'Empty neighbour accepted.');
expectPreference(!DHLDPDeliveryPreferences::values('PreferredLocation', 'Carport', '2026-11-27', $services, $days), 'Unoffered date accepted.');
expectPreference(!DHLDPDeliveryPreferences::values('PreferredNeighbour', 'Frau Muster', '', array('PreferredDay'), $days), 'Disabled service accepted.');
expectPreference(DHLDPDeliveryPreferences::values('', '', '', array(), array()) === array_fill_keys($services, ''), 'Cannot clear all preferences.');

$api = (new ReflectionClass('PrestaShop\Module\dhldp\classes\DHLDPApiRest'))->newInstanceWithoutConstructor();
foreach (array('PreferredNeighbour' => 'preferredNeighbour', 'PreferredLocation' => 'preferredLocation') as $name => $key) {
    $rest = $api->getPreparationServices(array('Service' => array(
        $name => array('active' => '1', 'details' => $text),
        'PreferredDay' => array('active' => '1', 'details' => $days[0]),
    )));
    expectPreference($rest[$key] === $text && $rest['preferredDay'] === $days[0], 'The REST label changed the confirmed choice.');
}
echo "DHL checkout preferences and REST service mapping passed.\n";

