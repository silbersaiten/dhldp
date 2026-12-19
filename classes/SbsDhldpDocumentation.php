<?php
if (!defined('_PS_VERSION_')) {
    exit;
}

class SbsDhldpDocumentation
{
    // Use fixed filenames, never a request parameter, to resolve a local guide.
    public static function links($iso, $base)
    {
        $languages = array(
            'de' => array(
                'guide_file' => 'benutzerhandbuch-de.html',
                'description_file' => 'modulbeschreibung-de.html',
                'guide' => 'Benutzerhandbuch',
                'description' => 'Modulbeschreibung',
                'title' => 'Schnellstart und Hilfe',
                'tip' => 'Die Anleitung und die Modulbeschreibung öffnen sich in einem neuen Tab. Über die Sprachwahl wechseln Sie die Sprache, ohne die Einstellungen im Shop zu ändern.',
                'contact' => 'Support kontaktieren',
                'modules' => 'Weitere Module',
                'paid' => 'Kostenpflichtiger Support',
                'contact_url' => 'https://www.silbersaiten.de/de/kontakt',
                'modules_url' => 'https://www.silbersaiten.de/de/28-prestashop-module',
                'paid_url' => 'https://www.silbersaiten.de/de/44-support',
            ),
            'en' => array(
                'guide_file' => 'user-guide-en.html',
                'description_file' => 'module-description-en.html',
                'guide' => 'User guide',
                'description' => 'Module description',
                'title' => 'Quick start and help',
                'tip' => 'The guide and module description open in a new tab. Use the language links there without changing your shop settings.',
                'contact' => 'Contact support',
                'modules' => 'More modules',
                'paid' => 'Paid support',
                'contact_url' => 'https://www.silbersaiten.de/en/contact-us',
                'modules_url' => 'https://www.silbersaiten.de/en/28-prestashop-modules',
                'paid_url' => 'https://www.silbersaiten.de/en/44-support',
            ),
            'fr' => array(
                'guide_file' => 'guide-utilisateur-fr.html',
                'description_file' => 'description-module-fr.html',
                'guide' => 'Guide utilisateur',
                'description' => 'Description du module',
                'title' => 'Prise en main et aide',
                'tip' => 'Le guide et la description s’ouvrent dans un nouvel onglet. Vous pouvez y changer de langue sans modifier la boutique.',
                'contact' => 'Contacter le support',
                'modules' => 'Autres modules',
                'paid' => 'Assistance payante',
                'contact_url' => 'https://www.silbersaiten.de/fr/nous-contacter',
                'modules_url' => 'https://www.silbersaiten.de/fr/28-module',
                'paid_url' => 'https://www.silbersaiten.de/fr/44-support',
            ),
            'es' => array(
                'guide_file' => 'manual-de-usuario-es.html',
                'description_file' => 'descripcion-del-modulo-es.html',
                'guide' => 'Manual de usuario',
                'description' => 'Descripción del módulo',
                'title' => 'Primeros pasos y ayuda',
                'tip' => 'La guía y la descripción se abren en otra pestaña. Puede cambiar de idioma allí sin modificar los ajustes de la tienda.',
                'contact' => 'Contactar con soporte',
                'modules' => 'Otros módulos',
                'paid' => 'Soporte de pago',
                'contact_url' => 'https://www.silbersaiten.de/es/contactenos',
                'modules_url' => 'https://www.silbersaiten.de/es/28-modulos-prestashop',
                'paid_url' => 'https://www.silbersaiten.de/es/44-support',
            ),
            'it' => array(
                'guide_file' => 'manuale-utente-it.html',
                'description_file' => 'descrizione-modulo-it.html',
                'guide' => 'Manuale utente',
                'description' => 'Descrizione del modulo',
                'title' => 'Guida rapida e assistenza',
                'tip' => 'Il manuale e la descrizione si aprono in una nuova scheda. Puoi cambiare lingua nella scheda senza modificare il negozio.',
                'contact' => 'Contatta l’assistenza',
                'modules' => 'Altri moduli',
                'paid' => 'Assistenza a pagamento',
                'contact_url' => 'https://www.silbersaiten.de/it/contattaci',
                'modules_url' => 'https://www.silbersaiten.de/it/28-prestashop-module',
                'paid_url' => 'https://www.silbersaiten.de/it/44-support',
            ),
            'pl' => array(
                'guide_file' => 'podrecznik-uzytkownika-pl.html',
                'description_file' => 'opis-modulu-pl.html',
                'guide' => 'Podręcznik użytkownika',
                'description' => 'Opis modułu',
                'title' => 'Pierwsze kroki i pomoc',
                'tip' => 'Instrukcja i opis modułu otwierają się w nowej karcie. Możesz w niej zmienić język bez zmiany ustawień sklepu.',
                'contact' => 'Kontakt z pomocą techniczną',
                'modules' => 'Inne moduły',
                'paid' => 'Płatne wsparcie',
                'contact_url' => 'https://www.silbersaiten.de/pl/kontakt',
                'modules_url' => 'https://www.silbersaiten.de/pl/28-prestashop-module',
                'paid_url' => 'https://www.silbersaiten.de/pl/44-support',
            ),
        );
        $language = strtolower(substr((string) $iso, 0, 2));
        $links = isset($languages[$language]) ? $languages[$language] : $languages['en'];
        $docs = rtrim($base, '/') . '/docs/';
        $links['guide_url'] = $docs . $links['guide_file'];
        $links['description_url'] = $docs . $links['description_file'];

        return $links;
    }
}
