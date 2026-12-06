<?php

class DHLDPDeliveryPreferences
{
    public static function install()
    {
        return Db::getInstance()->execute('CREATE TABLE IF NOT EXISTS ' . _DB_PREFIX_ . 'dhldp_delivery_preference (
            id_cart INT UNSIGNED NOT NULL, id_address INT UNSIGNED NOT NULL, id_carrier INT UNSIGNED NOT NULL,
            id_order INT UNSIGNED NOT NULL DEFAULT 0, destination CHAR(64) NOT NULL,
            PreferredLocation VARCHAR(100) NOT NULL, PreferredNeighbour VARCHAR(100) NOT NULL, PreferredDay VARCHAR(10) NOT NULL,
            PRIMARY KEY (id_cart, id_address, id_carrier, id_order), KEY order_carrier (id_order, id_carrier)
        ) ENGINE=' . _MYSQL_ENGINE_ . ' DEFAULT CHARSET=utf8mb4');
    }

    public static function destination($address)
    {
        return hash('sha256', implode('|', array($address->id_country, $address->postcode, $address->city,
            $address->address1, $address->address2, $address->firstname, $address->lastname)));
    }

    private static function rowKey($cart, $address, $carrier, $order)
    {
        return 'id_cart=' . (int)$cart . ' AND id_address=' . (int)$address . ' AND id_carrier=' . (int)$carrier
            . ' AND id_order=' . (int)$order;
    }

    public static function read($cart, $address, $carrier, $order = 0)
    {
        $row = Db::getInstance()->getRow('SELECT PreferredLocation, PreferredNeighbour, PreferredDay FROM '
            . _DB_PREFIX_ . 'dhldp_delivery_preference WHERE ' . self::rowKey($cart, $address->id, $carrier, $order)
            . " AND destination='" . self::destination($address) . "'", false);
        return $row ?: array();
    }

    public static function forOrder($order, $carrier, $addressId)
    {
        if (empty($order->id_cart) || !$addressId || !$carrier) {
            return array();
        }
        return self::read($order->id_cart, new Address((int)$addressId), $carrier, $order->id);
    }

    public static function save($cart, $address, $carrier, $values)
    {
        $db = Db::getInstance();
        if (!array_filter($values, 'strlen')) {
            return $db->delete('dhldp_delivery_preference', self::rowKey($cart->id, $address->id, $carrier, 0));
        }
        return $db->execute('INSERT INTO ' . _DB_PREFIX_ . 'dhldp_delivery_preference
            (id_cart, id_address, id_carrier, id_order, destination, PreferredLocation, PreferredNeighbour, PreferredDay)
            VALUES (' . (int)$cart->id . ',' . (int)$address->id . ',' . (int)$carrier . ",0,'"
            . self::destination($address) . "','" . pSQL($values['PreferredLocation']) . "','"
            . pSQL($values['PreferredNeighbour']) . "','" . pSQL($values['PreferredDay']) . "')
            ON DUPLICATE KEY UPDATE destination=VALUES(destination), PreferredLocation=VALUES(PreferredLocation),
                PreferredNeighbour=VALUES(PreferredNeighbour), PreferredDay=VALUES(PreferredDay)");
    }

    public static function snapshot($order, $services)
    {
        if (!$services) {
            return true;
        }
        $address = new Address((int)$order->id_address_delivery);
        $columns = array();
        foreach (array('PreferredLocation', 'PreferredNeighbour', 'PreferredDay') as $service) {
            $columns[] = in_array($service, $services, true) ? $service : "''";
        }
        return Db::getInstance()->execute('INSERT INTO ' . _DB_PREFIX_ . 'dhldp_delivery_preference
            (id_cart, id_address, id_carrier, id_order, destination, PreferredLocation, PreferredNeighbour, PreferredDay)
            SELECT id_cart, id_address, id_carrier,' . (int)$order->id . ', destination,' . implode(',', $columns) . ' FROM '
            . _DB_PREFIX_ . 'dhldp_delivery_preference WHERE ' . self::rowKey($order->id_cart, $address->id, $order->id_carrier, 0)
            . " AND destination='" . self::destination($address) . "' ON DUPLICATE KEY UPDATE id_order=VALUES(id_order)");
    }

    public static function offeredDays($response, $start)
    {
        $days = array();
        if (empty($response['preferredDay']['available']) || empty($response['preferredDay']['validDays'])) {
            return $days;
        }
        foreach ($response['preferredDay']['validDays'] as $slot) {
            if (!isset($slot['start']) || !is_string($slot['start'])) {
                continue;
            }
            $day = substr($slot['start'], 0, 10);
            $date = DateTime::createFromFormat('!Y-m-d', $day);
            if ($date && $date->format('Y-m-d') === $day && $day > $start && $date->format('N') != 7) {
                $days[$day] = $day;
            }
        }
        ksort($days);
        return array_values($days);
    }

    public static function deliveryDays($postcode, $shop, $cookie, $start)
    {
        $live = (bool)DhlDp::getConfig('DHL_MODE', $shop);
        $ekp = $live ? DhlDp::getConfig('DHL_LIVE_EKP', $shop) : \PrestaShop\Module\dhldp\classes\DHLDPApiRest::$dhl_sbx_ekp['2.1'];
        // Production credentials belong to the integration partner, sandbox credentials ship with the module.
        $user = $live ? (getenv('DHLDP_CHECKOUT_APP_ID') ?: Configuration::getGlobalValue('DHLDP_CHECKOUT_APP_ID')) : Configuration::get('DHL_SDX_CIGUSER');
        $pass = $live ? (getenv('DHLDP_CHECKOUT_APP_TOKEN') ?: Configuration::getGlobalValue('DHLDP_CHECKOUT_APP_TOKEN')) : Configuration::get('DHL_SDX_CIGPASS');
        if (!$user || !$pass || !preg_match('/^\d{10}$/D', (string)$ekp) || !preg_match('/^\d{5}$/D', $postcode)) {
            return array();
        }
        $key = hash('sha256', implode('|', array($shop, $live, $ekp, $postcode, $start)));
        $cache = json_decode((string)$cookie->dhldp_delivery_days, true);
        if (isset($cache['key'], $cache['expires'], $cache['days']) && $cache['key'] === $key && $cache['expires'] > time()) {
            return $cache['days'];
        }
        $url = 'https://cig.dhl.de/services/' . ($live ? 'production' : 'sandbox') . '/rest/checkout/' . $postcode
            . '/availableServices?startDate=' . $start;
        $curl = curl_init($url);
        curl_setopt_array($curl, array(CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 2, CURLOPT_TIMEOUT => 4,
            CURLOPT_HTTPAUTH => CURLAUTH_BASIC, CURLOPT_USERPWD => $user . ':' . $pass,
            CURLOPT_HTTPHEADER => array('Accept: application/json', 'X-EKP: ' . $ekp)));
        $raw = curl_exec($curl);
        $ok = curl_getinfo($curl, CURLINFO_HTTP_CODE) === 200 && $raw !== false;
        curl_close($curl);
        $days = $ok ? self::offeredDays(json_decode($raw, true), $start) : array();
        $cookie->dhldp_delivery_days = json_encode(array('key' => $key, 'expires' => time() + ($ok ? 600 : 30), 'days' => $days));
        return $days;
    }

    // Sign the actual offer so the save request needs no second DHL call and cannot add arbitrary dates.
    public static function token($cart, $address, $carrier, $mode, $services, $days, $start)
    {
        $data = array($cart->id, $cart->id_shop, $address->id, self::destination($address), (int)$carrier,
            (int)$mode, array_values($services), array_values($days), $start);
        return hash_hmac('sha256', json_encode($data), _COOKIE_KEY_);
    }

    public static function values($method, $details, $day, $services, $days)
    {
        if (!is_string($method) || !is_string($details) || !is_string($day)) {
            return false;
        }
        $details = trim($details);
        if ($method !== '' && (!in_array($method, array('PreferredLocation', 'PreferredNeighbour'), true)
            || !in_array($method, $services, true) || $details === '' || Tools::strlen($details) > 100
            || preg_match('/[\x00-\x1f\x7f<>]/u', $details))) {
            return false;
        }
        if ($day !== '' && (!in_array('PreferredDay', $services, true) || !in_array($day, $days, true))) {
            return false;
        }
        return array('PreferredLocation' => $method === 'PreferredLocation' ? $details : '',
            'PreferredNeighbour' => $method === 'PreferredNeighbour' ? $details : '', 'PreferredDay' => $day);
    }
}

