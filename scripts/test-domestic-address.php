<?php
/** Run with: php scripts/test-domestic-address.php */
require_once dirname(__DIR__) . '/classes/DHLDPDomesticAddress.php';

class Tools
{
    public static function strlen($value) { return mb_strlen($value, 'UTF-8'); }
}

$examples = array(
    array('Chausseestr.', '2a', array('addressStreet' => 'Chausseestr.', 'addressHouse' => '2a')),
    array('Chausseestr. 2a', 'Hinterhaus, 2. OG', array('addressStreet' => 'Chausseestr. 2a', 'name3' => 'Hinterhaus, 2. OG')),
    array('Chausseestr. 2a', '', array('addressStreet' => 'Chausseestr. 2a')),
    array('Straße des 17. Juni', '12–14', array('addressStreet' => 'Straße des 17. Juni', 'addressHouse' => '12–14')),
    array('Straße des 17. Juni 12/1', 'Wohnung 4', array('addressStreet' => 'Straße des 17. Juni 12/1', 'name3' => 'Wohnung 4')),
    array('Chausseestr.', "2\xC2\xA0a", array('addressStreet' => 'Chausseestr.', 'addressHouse' => '2 a')),
    array('Chausseestr.', '2. OG', false),
    array('Chausseestr.', '2a, Hinterhaus', false),
    array('Chausseestr. 2a', '14', false),
    array('Chausseestr.2a', '14', false),
    array('Chausseestr.', '', false),
    array('', '2a', false),
    array('2a', '', false),
);
foreach ($examples as $example) {
    list($street, $addition, $expected) = $example;
    if (DHLDPDomesticAddress::resolve($street, $addition) !== $expected) {
        throw new RuntimeException('Unexpected result for ' . $street . ' / ' . $addition);
    }
}
echo "Domestic recipient address checks passed.\n";
