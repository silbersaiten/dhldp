# DHL Deutschepost

## Changelog
#### 3.2.23
* Bulk label creation now shows validation errors beside the affected order. A skipped or rejected shipment can no longer display the previous shipment's confirmation.
* Retained the local multilingual guides and direct links to Silbersaiten support and modules.

#### 3.2.22
* Tested on PrestaShop 9.2.1 with PHP 8.5. In the Hummingbird theme, delivery preferences and consent now appear next to the selected shipping method.
* Updated tracking number storage, bulk PDF printing, REST clients and Deutsche Post CSV import for PHP 8.5.
* Retired the unused SOAP classes. The module uses REST for DHL and Deutsche Post.

#### 3.2.21
* DHL Paket and DHL Kleinpaket recognise house numbers on the second address line for domestic German shipments. Single and bulk label forms flag addresses that need correction and retain delivery additions on the label.

#### 3.2.20
* Updated all six offline guides and module descriptions for checkout preferences, label services, returns and tracking. Documentation pages now show the module version used for the build.

#### 3.2.19
* The Contact us link in the module menu opens the contact form on silbersaiten.de.

#### 3.2.18
* DHL Paket labels now send the selected no-neighbour-delivery service to DHL.
* The Information tab opens in all multishop contexts and links to DHL business customer registration.

#### 3.2.17
* Shows DHL delivery preferences directly below the carrier list, before the order comment and Continue button. The fields follow the selected carrier when the checkout updates.

#### 3.2.16
* Repairs incomplete 3.2.15 upgrades by checking the delivery preferences table and registering the order hook with the installed module ID. Existing delivery preferences are preserved.

#### 3.2.15
* Added Sperrgut for DHL Europaket (V54). Single and bulk label creation use the shipping and enclosed-return print formats selected for each shop. An empty selection uses the printer settings in the DHL Business Customer Portal.
* Added DHL drop-off location, preferred neighbour and delivery day to checkout for eligible German home deliveries. Enable the services in the DHL miscellaneous settings and set the expected number of calendar days until handover. The order retains the buyer's selection for single and bulk labels.
* For live delivery dates, provision the partner application's DHL Checkout credentials as `DHLDP_CHECKOUT_APP_ID` and `DHLDP_CHECKOUT_APP_TOKEN` (server environment or global PrestaShop configuration). DHL availability requests use the merchant's configured EKP. The sandbox uses the module's existing sandbox access.

#### 3.2.14 (09.11.2026)
* Added pDDP support for DHL Paket International shipments to the United States and Puerto Rico.
* Clarified the difference between item net weight and shipment weight including packaging.

#### 3.2.13 (12.10.2026)
* Fixed saving options in the block `Default settings for additional services`
* Expanded descriptions of errors and messages encountered during label generation.

#### 3.2.12 (28.09.2026)
* Fixed deleting DHL product
* Fixed logging of the authorization process
* Added separate DHL sandbox client credentials

#### 3.2.11 (14.09.2026)
* Fixed the issue where order data changed after label generation.

#### 3.2.10 (07.09.2026)
* Fixed the length of the file in the server

#### 3.2.9 (28.08.2026)
* Added local user guides and module descriptions in English, German, Spanish, Polish, Italian and French.
* Added generated offline HTML documentation with Silbersaiten styling, print support and accessible tables of contents.
* Added a translated Quick start panel with local documentation, module catalogue and support links to both settings pages.
* Added documentation and release build scripts.
* Reworked the user guides around first GKP/Portokasse access, finding EKP and billing numbers, carrier mapping, first-label creation and practical troubleshooting.

#### 3.2.8 (11.08.2026)
* Replace oldest options:
 - WithElectronicExportNtfctn -> hasElectronicExportNotification
 - termsOfTrade -> shippingConditions
 - placeOfCommital -> officeOfOrigin

#### 3.2.7 (07.08.2026)
* ENV data moved
* Fix Shipment/ShipperReference
* Fix replacing $goGreenEnabled && $goGreenPlusEnabled V66WPI

#### 3.2.6 (23.06.2026)
* Now the log option is enabled regardless of authorization
* Default additional custom fees must be integer
* Remove `this->postProcess();` from the `initContent()`
* Moved log generating to the admin controllers
* Multistore for DP
* Fixed DP .png generation

#### 3.2.5 (18.06.2026)
* Add GoGreenPlus option

#### 3.2.4 (09.06.2026)
* Fixed multistore labels generation

#### 3.2.3 (26.05.2026)
* Fixed generation of export documents (in cases where the quantity of some goods is 0).

#### 3.2.2 (22.05.2026)
* Weight, Length, Width and Height can be zero
* Translations DE

#### 3.2.1 (03.03.2026)
* DHL 1.6.1.* compatible

#### 3.2.0 (10.02.2026)
* Added upgrade script with registration of module tabs

#### 3.1.2 (15.01.2026)
* Deutsche Post INTERNETMARKE to REST API

#### 3.1.1 (11.12.2025)
* Fixed `dhldp_translation`, transform to object

#### 3.1.0 (11.11.2025)
* Refactoring
* Remove old code
* Fixed API to the REST

#### 3.0.5 (20.10.2025)
* Fixed tracking number in the email

#### 3.0.4 (17.10.2025)
* Fixed return label
* Fixed countries list for labels generating
* Separate the auth settings

#### 3.0.3(22.09.2025)
* PHP 8.4 -> 7.2 fix
* Translations DE

#### 3.0.2(03.09.2025)
* PHP 8.4 compatibility (classes/fpdi/fpdi_pdf_parser.php fix)

#### 3.0.1(08.08.2025)
* PS 9.0 compatibility

#### 3.0.0(07.08.2025)
* Transition from SOAP to REST API

## Default Settings Creation
* Added a Default Settings section in the module configuration.
* Moved "Enable 'Parcel outlet routing' service by default" to this section.
* Added new option: "Choose premium service for 'Warenpost International'".

## Bulk Label Creation
* Added per-order DHL warning handling and selective label
* creation in bulk label generation
* for improved flexibility and user control.

# Improving UX
* Added scroll button to DHL block in order admin panel.
* The customs number is now optional.
* Updated product name to DHL Kleinpaket

# API Logging Security Enhancement
## Changes Made
* Implemented centralized and secure API logging system
* Added masking of sensitive data in API requests and responses
* Standardized logging format across all API operations
### Security Improvements
Data Protection:
* Masking sensitive personal information (emails, phones)
* Hiding authentication credentials (passwords, tokens, client secrets)
* Protecting API endpoints and routing codes
* Securing shipment tracking information

#### 2.0.7(24.04.2025)
* Added a new setting that disables manifest creation from orders by default

#### 2.0.6(23.01.2025)
* fixed compatibility with earlier PHP versions
* product prices update for DP: all current product prices are removed, and the new data is added afterward.

#### 2.0.5(21.01.2025)
* added "Enable Order Status Update" option in Deutschepost settings

#### 2.0.4(08.01.2025)
* change of maximum height for DHL Kleinpaket from 5 to 8
* fix for error when updating Deutsche Post product list
* in the module settings, a Clear API log file button has been added to clear the API log of DHL and DP

#### 2.0.3(04.01.2025)
* The product Warenpost will be replaced by DHL Kleinpaket

## Changelog
#### 2.0.2(16.09.2024)
* Fixed safety
* authentication data has been moved to the .env file
* SSL verification enabled
* hidden value of password field in settings
* when reformatting the label, errors with a warning status are displayed
* updated login and password in the DHL sandbox 
* fixed bug with permission to transfer email and phone

#### 2.0.1(06.03.2024) 
* Fixed the DHL_PFPS_MAP parameter

#### 2.0.0(28.11.2023) 
* using rest api instead of soap api for locator
* added new option for disabling/enabling google map for searching packstations and postfilials
* updated form for searching packstations and postfilials on frontend


#### 1.1.6(02.11.2023)
* removed extra setting of module

#### 1.1.5(08.09.2023)
* removed ShipmentDetails.Notification

#### 1.1.4(19.07.2023)
* DHL API 3.5
* added Signed For By Recipient in additional services

#### 1.1.3(25.05.2023)
* fixed update status

#### 1.1.2(05.05.2023)
* fixed saving pdf label of dhl retour portal
* fixed creating labels after repost page

#### 1.1.1(04.01.2023)
* removed tracking api settings for updating 'delivered' status of order

#### 1.1.0(10.11.2022)
* compatibility ps 8.0
* added note 2 for bank data and for COD of shipment order
* added new option in module settings: E-mail address of HP ePrint printer
* updated list of label formats
* DHL API 3.4
* removed possibility to search postoffice and postfiliale on order page
* added new option in module settings: Enable searching DHL Postfiliales and DHL Packstations in front end


#### 1.0.17(16.09.2022)
* fixed displaying block of updating address in batch mode

#### 1.0.16(04.04.2022)
* fixed state on update address

#### 1.0.15(27.01.2022)
* added Warenpost international

#### 1.0.14(05.01.2022)
* added possibility to use shipper address by Shipper reference. Company logo on label

#### 1.0.13(20.09.2021)
* fixed custom value of product in export document
* modified address parsing
* fixed link of AdminOrders controller for  ps 1.6.x

#### 1.0.12(08.09.2021):
* removed button for mass-production of Deutschepost labels
* modified logic of parsing address of receiver(finding house number in address2 field)

#### 1.0.11(20.08.2021):
* added recepient email address for notification in additional services
* renamed label formats


#### 1.0.10(22.07.2021):
* fixed 'generate labels' url for some ps1.7.7.x installations

#### 1.0.9(15.07.2021):
* added PS 1.6.x compatibility

#### 1.0.8(15.02.2021):
* fixed PS 1.7.7 compatibility

#### 1.0.7(12.02.2021):
* fixed manifest secure token

#### 1.0.6(10.02.2021):
* fixed PS 1.7.7 compatibility
* fixed manifest
* updated list of dhl products
* added export documents for GB

#### 1.0.5(30.01.2021):
* added PS 1.7.7 compatibility

#### 1.0.4(21.01.2021):
* fix dp autorization

#### 1.0.3(16.11.2020):
* change sending mails according dhlcarrieraddress v.1.0.3

#### 1.0.2(22.08.2020):
* added DHL Retoure API
* added Deutschepost
* added PostNumber for Postfiliale

#### 1.0.1(15.07.2020):
* fixed minor bug

#### 1.0.0(23.06.2020):
* init 

