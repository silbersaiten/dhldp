<?php

class DHLDPDomesticAddress
{
    const PRODUCTS = array('V01PAK', 'V62KP');
    // Also used by the order forms to display the same warning while the merchant edits.
    const HOUSE_NUMBER = '[0-9]+(?:[ ]?[a-z])?(?:[ ]*[-–/][ ]*(?:[0-9]+(?:[ ]?[a-z])?|[a-z])|[ ]+1/2|[ ]?½)?';

    public static function resolve($street, $addition)
    {
        if (!is_string($street) || !is_string($addition)) {
            return false;
        }
        $street = trim(preg_replace('/\s+/u', ' ', $street));
        $addition = trim(preg_replace('/\s+/u', ' ', $addition));
        $houseOnly = '~^' . self::HOUSE_NUMBER . '$~iuD';
        if ($street === '' || preg_match($houseOnly, $street)) {
            return false;
        }
        $inStreet = preg_match('~\S\s+' . self::HOUSE_NUMBER . '$~iuD', $street);
        $inAddition = preg_match($houseOnly, $addition);
        if ($inStreet && !$inAddition) {
            $address = array('addressStreet' => $street);
            if ($addition !== '') {
                $address['name3'] = $addition;
            }
            return $address;
        }
        // A number attached to the street (e.g. "Hauptstr.12") can also conflict with line two.
        if ($inAddition && Tools::strlen($addition) <= 10 && !preg_match('~' . self::HOUSE_NUMBER . '$~iuD', $street)) {
            return array('addressStreet' => $street, 'addressHouse' => $addition);
        }
        return false;
    }
}
