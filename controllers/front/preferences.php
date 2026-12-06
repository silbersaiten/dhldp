<?php

class DhldpPreferencesModuleFrontController extends ModuleFrontController
{
    public $ssl = true;

    public function postProcess()
    {
        $saved = $_SERVER['REQUEST_METHOD'] === 'POST' && $this->module->saveDeliveryPreferences($this->context->cart);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        if (!$saved) {
            http_response_code(422);
        }
        exit(json_encode(array('saved' => (bool)$saved)));
    }
}

