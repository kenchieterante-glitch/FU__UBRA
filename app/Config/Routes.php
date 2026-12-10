<?php

namespace Config;

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */
$routes = service('routes');

// Load the system's routing file first, so that the app and ENVIRONMENT
// can override as needed.
if (file_exists(SYSTEMPATH . 'Config/Routes.php')) {
    require SYSTEMPATH . 'Config/Routes.php';
}

/*
 * --------------------------------------------------------------------
 * Router Setup
 * --------------------------------------------------------------------
 */
$routes->setDefaultNamespace('App\Controllers');
$routes->setDefaultController('Home');
$routes->setDefaultMethod('index');
$routes->setTranslateURIDashes(false);
$routes->set404Override();

// The Auto Routing (Legacy) is very dangerous. It is easy to accidentally
// create routes that match the directories and controller names, so the
// legacy *auto* Routing is globally disabled by default.
// $routes->setAutoRoute(true);

/*
 * --------------------------------------------------------------------
 * Route Definitions
 * --------------------------------------------------------------------
 */

// ============================================================
// DASHBOARD
// ============================================================
$routes->get('dashboard', 'Dashboard::index');
$routes->get('dashboard/refresh', 'Dashboard::refreshData');
$routes->get('security-dashboard', 'SecurityDashboardController::index');
$routes->get('tools-dashboard', 'ToolsDashboardController::index');
$routes->get('facilities-dashboard', 'FacilitiesDashboardController::index');
$routes->get('janitorial-dashboard', 'JanitorialDashboardController::index');
// The department portal picker is gone: everyone signs in directly and lands on their own department.
// Old /portals links keep working by sending people to the sign-in page.
// Public: students and visitors can view the evacuation map without signing in.
$routes->get('evacuation-map', 'EvacuationController::index');
$routes->get('portals', static fn () => redirect()->to(base_url('login')));
$routes->get('portals/(:segment)', static fn () => redirect()->to(base_url('login')));
// Guard Station: the guard account's own desk (keys + gate), desktop version of the guard app
$routes->get ('guard-station', 'GuardStationController::station');
$routes->get ('guard-station/lookup', 'GuardStationController::deskLookup');
$routes->get ('guard-station/lookup/(:any)', 'GuardStationController::deskLookup/$1');
$routes->get ('guard-station/barcodes', 'GuardStationController::deskBarcodes');
$routes->get ('guard-station/barcodes/pdf', 'GuardStationController::deskBarcodesPdf');
$routes->get ('guard-station/scanner-test', 'GuardStationController::scannerTest');
$routes->post('guard-station/borrow', 'GuardStationController::deskBorrow');
$routes->post('guard-station/return', 'GuardStationController::deskReturn');
$routes->get('security-dept', 'SecurityDeptController::overview');
$routes->get('security-dept/status', 'SecurityDeptController::status');
$routes->get('security-dept/plan-image', 'SecurityDeptController::planImage');
$routes->get('security-dept/barcodes', 'SecurityDeptController::barcodes');
$routes->get('security-dept/barcodes/pdf', 'SecurityDeptController::barcodesPdf');
$routes->get('security-dept/keys', 'SecurityDeptController::keyList');
$routes->get('security-dept/buildings', 'SecurityDeptController::buildings');
$routes->post('security-dept/keys', 'SecurityDeptController::storeKey');
$routes->post('security-dept/keys/pdf', 'SecurityDeptController::keysPdf');
$routes->post('security-dept/keys/(:num)/delete', 'SecurityDeptController::deleteKey/$1');
$routes->get('security-dept/(:segment)', 'SecurityDeptController::index/$1');
$routes->get('security-dept/guard/lookup', 'SecurityDeptController::guardLookup');
$routes->get('security-dept/guard/lookup/(:any)', 'SecurityDeptController::guardLookup/$1');
$routes->post('security-dept/guard/borrow', 'SecurityDeptController::guardBorrow');
$routes->post('security-dept/guard/return', 'SecurityDeptController::guardReturn');
$routes->post('security-dept/markers', 'SecurityDeptController::storeMarker');
$routes->post('security-dept/markers/(:num)/status', 'SecurityDeptController::markerStatus/$1');
$routes->post('security-dept/markers/(:num)/delete', 'SecurityDeptController::deleteMarker/$1');
$routes->post('security-dept/equipment', 'SecurityDeptController::storeEquipment');
$routes->post('security-dept/replacements', 'SecurityDeptController::storeReplacement');
$routes->post('security-dept/inspections', 'SecurityDeptController::storeInspection');

// Asset Acquisition and Monitoring Department
$routes->get('assets-dept', 'AssetDeptController::overview');
$routes->get('assets-dept/status', 'AssetDeptController::status');
$routes->get('assets-dept/(:segment)', 'AssetDeptController::index/$1');
$routes->post('assets-dept/vehicles', 'AssetDeptController::storeVehicle');
$routes->post('assets-dept/maintenance', 'AssetDeptController::storeMaintenance');
$routes->post('assets-dept/equipment', 'AssetDeptController::storeEquipment');
$routes->post('assets-dept/work-orders', 'AssetDeptController::storeWorkOrder');
$routes->post('assets-dept/work-orders/(:num)/status', 'AssetDeptController::updateWorkOrderStatus/$1');
$routes->post('assets-dept/trip-tickets', 'AssetDeptController::storeTrip');

// Sports Equipment Monitoring
$routes->get('sports-dept', 'SportsDeptController::overview');
$routes->get('sports-dept/status', 'SportsDeptController::status');
$routes->get('sports-dept/(:segment)', 'SportsDeptController::index/$1');
$routes->post('sports-dept/equipment', 'SportsDeptController::storeEquipment');
$routes->get('facilities', 'FacilitiesController::overview');
$routes->get('facilities/status', 'FacilitiesController::status');
$routes->post('facilities/details', 'FacilitiesController::saveDetails');
$routes->get('facilities/waste', 'WasteController::index');
// Disposal now lives under Reports; keep old links working.
$routes->get('facilities/disposal', static fn () => redirect()->to(base_url('reports?view=disposal')));
$routes->post('facilities/waste/log', 'WasteController::log');
$routes->post('facilities/waste/status', 'WasteController::setStatus');
$routes->get('facilities/(:segment)', 'FacilitiesController::index/$1');
$routes->post('facilities/work-orders', 'FacilitiesController::store');
$routes->post('facilities/work-orders/(:num)/status', 'FacilitiesController::updateStatus/$1');
$routes->post('facilities/tools/(:num)/toggle', 'FacilitiesController::toggleFacilitiesTool/$1');
$routes->post('facilities/inspections', 'FacilitiesController::storeInspection');
$routes->post('facilities/supplies', 'FacilitiesController::storeSupply');
$routes->post('facilities/aircon-units', 'FacilitiesController::storeAircon');
$routes->post('facilities/aircon-units/report-damaged', 'FacilitiesController::reportDamagedAircon');
$routes->post('facilities/aircon-units/dispose', 'FacilitiesController::disposeAircon');

// ============================================================
// PERSONNEL
// ============================================================
$routes->get ('personnel',          'PersonnelController::index');
$routes->get ('personnel/drivers',   'PersonnelController::drivers');
$routes->get ('personnel/janitors',  'PersonnelController::janitors');
$routes->get ('personnel/carpentries','PersonnelController::carpentries');
$routes->get ('personnel/maintenance','PersonnelController::maintenance');
$routes->get ('personnel/maintenance/(:segment)','PersonnelController::maintenance/$1');
$routes->get ('personnel/construction-workers','PersonnelController::constructionWorkers');
$routes->get ('personnel/security',  'PersonnelController::security');
$routes->post('personnel/sync-mis',  'PersonnelController::syncMis');
$routes->post('personnel/edit/(:num)','PersonnelController::edit/$1');
$routes->post('personnel/edit/(:num)/','PersonnelController::edit/$1');
$routes->post('personnel/delete/(:num)','PersonnelController::delete/$1');
$routes->post('personnel/test-sms/(:num)','PersonnelController::testSms/$1');
$routes->post('personnel/test-telegram/(:num)','PersonnelController::testTelegram/$1');
$routes->get ('personnel/view/(:num)', 'PersonnelController::view/$1');
$routes->get ('personnel/detail/(:num)', 'PersonnelController::detailJson/$1');
$routes->get ('personnel/mis-lookup', 'PersonnelController::misLookup');
$routes->get ('personnel/on-job-order', 'PersonnelController::jobOrder');
$routes->post('personnel/assign-job-order/(:num)', 'PersonnelController::assignJobOrder/$1');

// ------------------------------------------------------------
// Job Order Personnel Monitoring (nested under personnel/* so the
// existing 'facilities' role AuthFilter allowance covers it automatically)
// ------------------------------------------------------------
$routes->get ('personnel/monitoring', 'PersonnelMonitoringController::index');

$routes->get ('personnel/job-orders',                'JobOrderController::index');
$routes->get ('personnel/job-orders/view/(:num)',    'JobOrderController::view/$1');
$routes->post('personnel/job-orders/add',            'JobOrderController::add');
$routes->post('personnel/job-orders/edit/(:num)',    'JobOrderController::edit/$1');
$routes->post('personnel/job-orders/archive/(:num)', 'JobOrderController::archive/$1');
$routes->post('personnel/job-orders/assign/(:num)',  'JobOrderController::assignPersonnel/$1');
$routes->post('personnel/assignments/end/(:num)',    'JobOrderController::endAssignment/$1');

$routes->post('personnel/documents/add',           'PersonnelDocumentController::add');
$routes->post('personnel/documents/verify/(:num)', 'PersonnelDocumentController::verify/$1');
$routes->post('personnel/documents/reject/(:num)', 'PersonnelDocumentController::reject/$1');

// ============================================================
// TOOLS & EQUIPMENT
// ============================================================
$routes->get ('tools',                  'ToolsController::index');
$routes->get ('tools/refresh',          'ToolsController::refreshData');
$routes->get ('tools/power-tools',      'ToolsController::powerTools');
$routes->get ('tools/consumable',       'ToolsController::consumable');
$routes->get ('tools/sports-equipment', 'ToolsController::sportsEquipment');
$routes->get ('tools/borrowing',        'ToolsController::borrowing');
$routes->get ('tools/borrowing/refresh','ToolsController::borrowingRefresh');
// "Tools Equipment" was merged into Power Tools — redirect any old
// bookmarks/links instead of leaving them as a dead 404.
$routes->get ('tools/equipment', static fn () => redirect()->to(base_url('tools/power-tools')));
$routes->post('tools/qr-pdf',          'ToolsController::qrPdf');
$routes->post('tools/add',              'ToolsController::add');
$routes->post('tools/edit/(:num)',      'ToolsController::edit/$1');
$routes->post('tools/delete/(:num)',    'ToolsController::delete/$1');
$routes->post('tools/borrow/(:num)',    'ToolsController::borrow/$1');
$routes->post('tools/returnTool/(:num)','ToolsController::returnTool/$1');
$routes->post('tools/refillStock/(:num)','ToolsController::refillStock/$1');

// ============================================================
// FACILITIES MAINTENANCE PROGRAM FORMS
// ============================================================
$routes->get ('maintenance-forms/facility',                       'MaintenanceFormsController::facilityChecklist');
$routes->post('maintenance-forms/facility/add',                   'MaintenanceFormsController::facilityChecklistAdd');
$routes->post('maintenance-forms/facility/updateItems/(:num)',    'MaintenanceFormsController::facilityChecklistUpdateItems/$1');
$routes->post('maintenance-forms/facility/updateHeader/(:num)',   'MaintenanceFormsController::facilityChecklistUpdateHeader/$1');
$routes->post('maintenance-forms/facility/delete/(:num)',         'MaintenanceFormsController::facilityChecklistDelete/$1');

$routes->get ('maintenance-forms/equipment-log',                  'MaintenanceFormsController::equipmentLog');
$routes->post('maintenance-forms/equipment-log/add',              'MaintenanceFormsController::equipmentLogAdd');
$routes->post('maintenance-forms/equipment-log/addEntry/(:num)',  'MaintenanceFormsController::equipmentLogAddEntry/$1');
$routes->post('maintenance-forms/equipment-log/editEntry/(:num)', 'MaintenanceFormsController::equipmentLogEditEntry/$1');
$routes->post('maintenance-forms/equipment-log/deleteEntry/(:num)', 'MaintenanceFormsController::equipmentLogDeleteEntry/$1');
$routes->post('maintenance-forms/equipment-log/delete/(:num)',    'MaintenanceFormsController::equipmentLogDelete/$1');
$routes->post('maintenance-forms/equipment-log/updateHeader/(:num)', 'MaintenanceFormsController::equipmentLogUpdateHeader/$1');

$routes->get ('maintenance-forms/aircon-log',                     'MaintenanceFormsController::airconLog');
$routes->post('maintenance-forms/aircon-log/add',                 'MaintenanceFormsController::airconLogAdd');
$routes->post('maintenance-forms/aircon-log/addEntry/(:num)',     'MaintenanceFormsController::airconLogAddEntry/$1');
$routes->post('maintenance-forms/aircon-log/editEntry/(:num)',    'MaintenanceFormsController::airconLogEditEntry/$1');
$routes->post('maintenance-forms/aircon-log/deleteEntry/(:num)',  'MaintenanceFormsController::airconLogDeleteEntry/$1');
$routes->post('maintenance-forms/aircon-log/delete/(:num)',       'MaintenanceFormsController::airconLogDelete/$1');
$routes->post('maintenance-forms/aircon-log/updateHeader/(:num)', 'MaintenanceFormsController::airconLogUpdateHeader/$1');

$routes->get ('maintenance-forms/vehicle-checklist',               'MaintenanceFormsController::vehicleChecklist');
$routes->post('maintenance-forms/vehicle-checklist/add',           'MaintenanceFormsController::vehicleChecklistAdd');
$routes->post('maintenance-forms/vehicle-checklist/updateItems/(:num)', 'MaintenanceFormsController::vehicleChecklistUpdateItems/$1');
$routes->post('maintenance-forms/vehicle-checklist/delete/(:num)', 'MaintenanceFormsController::vehicleChecklistDelete/$1');

$routes->get ('maintenance-forms/restroom',                        'MaintenanceFormsController::restroomChecklist');
$routes->post('maintenance-forms/restroom/add',                    'MaintenanceFormsController::restroomChecklistAdd');
$routes->post('maintenance-forms/restroom/addEntry/(:num)',        'MaintenanceFormsController::restroomChecklistAddEntry/$1');
$routes->post('maintenance-forms/restroom/editEntry/(:num)',       'MaintenanceFormsController::restroomChecklistEditEntry/$1');
$routes->post('maintenance-forms/restroom/deleteEntry/(:num)',     'MaintenanceFormsController::restroomChecklistDeleteEntry/$1');
$routes->post('maintenance-forms/restroom/delete/(:num)',          'MaintenanceFormsController::restroomChecklistDelete/$1');
$routes->post('maintenance-forms/restroom/updateHeader/(:num)',    'MaintenanceFormsController::restroomChecklistUpdateHeader/$1');

// ============================================================
// VEHICLE MANAGEMENT
// ============================================================
$routes->get ('vehicles/dashboard',    'VehicleController::dashboard');
$routes->get ('vehicles',              'VehicleController::index');
$routes->get ('vehicles/refresh',      'VehicleController::refreshData');
$routes->post('vehicles/add',          'VehicleController::add');
$routes->post('vehicles/edit/(:num)',  'VehicleController::edit/$1');
$routes->post('vehicles/delete/(:num)','VehicleController::delete/$1');
$routes->post('vehicles/logFuel/(:num)', 'VehicleController::logFuel/$1');
$routes->post('vehicles/notes/(:num)', 'VehicleController::addNote/$1');

// ============================================================
// DRIVER'S TRIP TICKET
// ============================================================
$routes->get ('travel',                 'TravelController::index');
$routes->get ('travel/getTrip/(:num)',  'TravelController::getTrip/$1');
$routes->post('travel/add',             'TravelController::add');
$routes->post('travel/review/(:num)',   'TravelController::review/$1');
$routes->post('travel/approve/(:num)',  'TravelController::approve/$1');
$routes->post('travel/reject/(:num)',   'TravelController::reject/$1');
$routes->post('travel/cancel/(:num)',   'TravelController::cancel/$1');
$routes->post('travel/complete/(:num)', 'TravelController::complete/$1');
$routes->post('travel/delete/(:num)',   'TravelController::delete/$1');
$routes->post('travel/checkin/(:num)',  'TravelController::checkIn/$1');
$routes->post('travel/checkout/(:num)', 'TravelController::checkOut/$1');


// ============================================================
// GPS
// ============================================================
$routes->get ('gps',                     'GPSController::index');
$routes->get ('gps/fleet',               'GPSController::fleet');
$routes->get ('gps/getVehicle/(:num)',   'GPSController::getVehicle/$1');
$routes->get ('gps/route/(:num)',        'GPSController::getRoute/$1');
$routes->get ('gps/sync/(:num)',         'GPSController::sync/$1');
$routes->post('gps/logPing',             'GPSController::logPing');

// ============================================================
// SAFETY MONITORING (Separated from Janitorial)
// ============================================================
$routes->get ('safety',                        'SafetyController::index');
$routes->get ('safety/floor-plans',            'SafetyController::floorPlans');
$routes->post('safety/replacements',            'SecurityDeptController::storeReplacement');
$routes->get ('safety/guard-dashboard',        'SafetyController::guardDashboard');
$routes->get ('safety/keylogs',                'SafetyController::keylogs');
$routes->get ('safety/keylogs/lookup/(:any)',  'SafetyController::lookupBorrower/$1');
$routes->post('safety/keylogs/scan-borrow',    'SafetyController::scanBorrow');
$routes->post('safety/keylogs/scan-return',    'SafetyController::scanReturn');
$routes->post('safety/addExtinguisher',           'SafetyController::addExtinguisher');
$routes->post('safety/addAirconUnit',             'SafetyController::addAirconUnit');
$routes->post('safety/setInstaller/(:num)',       'SafetyController::setInstaller/$1');
$routes->post('safety/setAirconInstaller/(:num)', 'SafetyController::setAirconInstaller/$1');
$routes->post('safety/setDepartment/(:num)',      'SafetyController::setDepartment/$1');

// ============================================================
// JANITORIAL MONITORING (Separated from Safety)
// ============================================================
$routes->get('janitorial',            'JanitorialController::index');
$routes->get('janitorial/checklists', 'JanitorialController::checklists');
$routes->get('janitorial/refresh',    'JanitorialController::refreshData');
$routes->post('janitorial/refillInventory/(:num)', 'JanitorialController::refillInventory/$1');
$routes->post('janitorial/addInventoryItem',       'JanitorialController::addInventoryItem');
$routes->post('janitorial/assignStaff',            'JanitorialController::assignStaff');
$routes->post('janitorial/updateAssignment/(:num)', 'JanitorialController::updateAssignment/$1');
$routes->post('janitorial/deleteAssignment/(:num)', 'JanitorialController::deleteAssignment/$1');

// ============================================================
// CALENDAR
// ============================================================
$routes->get ('calendar',                   'CalendarController::index');
$routes->post('calendar/scheduleCleaning',  'CalendarController::scheduleCleaning');
$routes->post('calendar/scheduleMaintenance','CalendarController::scheduleMaintenance');
$routes->post('calendar/notify',            'CalendarController::notify');

// ============================================================
// NOTIFICATIONS
// ============================================================
$routes->get ('notifications',                 'NotificationController::index');
$routes->post('notifications/markAllRead',     'NotificationController::markAllRead');
$routes->get ('notifications/export',          'NotificationController::export');
$routes->get ('notifications/sms-outbox',      'NotificationController::smsOutbox');
$routes->post('notifications/markRead/(:num)', 'NotificationController::markRead/$1');
$routes->post('notifications/dismiss/(:num)',  'NotificationController::dismiss/$1');
$routes->post('notifications/action/(:num)',   'NotificationController::action/$1');
$routes->get ('notifications/unreadCount',     'NotificationController::unreadCount');
$routes->get ('notifications/pulse',           'NotificationController::pulse');
$routes->post('notifications/saveDraft',       'NotificationController::saveDraft');
$routes->post('notifications/sendDraft/(:num)', 'NotificationController::sendDraft/$1');
$routes->post('notifications/deleteDraft/(:num)', 'NotificationController::deleteDraft/$1');

// ============================================================
// RECORDS, ARCHIVING & REPORTS
// ============================================================
$routes->get ('reports',                    'RecordsController::index');
$routes->post('reports/update',             'ReportController::update');
$routes->post('reports/submit',             'ReportController::submit');
$routes->post('reports/update/(:num)',      'ReportController::update/$1');
$routes->get ('reports/chartData',          'ReportController::chartData');

// ============================================================
// MR. UBRA AI
// ============================================================
$routes->get ('ubra', 'UbraController::index');
$routes->post('ubra/chat', 'UbraController::chat');
$routes->post('ubra/quickAction', 'UbraController::quickAction');
$routes->get ('ubra/history', 'UbraController::history');
$routes->post('ubra/clearHistory', 'UbraController::clearHistory');

// ============================================================
// SETTINGS
// ============================================================
$routes->get ('settings',                 'SettingsController::index');
$routes->post('settings/saveGeneral',     'SettingsController::saveGeneral');
$routes->post('settings/saveAI',          'SettingsController::saveAI');
$routes->post('settings/saveEmail',       'SettingsController::saveEmail');
$routes->post('settings/saveNotifications','SettingsController::saveNotifications');
$routes->post('settings/saveRoles',       'SettingsController::saveRoles');
$routes->post('settings/statuses/add',    'SettingsController::addStatus');
$routes->post('settings/statuses/update', 'SettingsController::updateStatus');
$routes->post('settings/statuses/builtin', 'SettingsController::toggleBuiltin');
$routes->post('settings/statuses/remove/(:num)','SettingsController::removeStatus/$1');
$routes->post('settings/addUser',         'SettingsController::addUser');
$routes->post('settings/deleteUser/(:num)','SettingsController::deleteUser/$1');
$routes->post('settings/pms/analyze',     'UbraController::analyzeMaintenance');
$routes->post('settings/pms/save',        'PmsController::save');
$routes->post('settings/pms/done/(:num)',  'PmsController::done/$1');
$routes->post('settings/pms/delete/(:num)','PmsController::delete/$1');
$routes->get ('settings/getSetting/(:any)','SettingsController::getSetting/$1');

// ============================================================
// RECORDS, ARCHIVING & DISPOSAL
// ============================================================
$routes->get ('records', 'RecordsController::index');
$routes->post('records/markForDisposal/(:any)/(:num)', 'RecordsController::markForDisposal/$1/$2');
$routes->post('records/authorizeDisposal', 'RecordsController::authorizeDisposal');
$routes->post('records/retention', 'RecordsController::saveRetention');
$routes->post('records/purge-archive', 'RecordsController::purgeArchive'); // answers that archived records are kept
$routes->post('records/bulk', 'RecordsController::bulk');
$routes->get ('records/export/(:any)', 'RecordsController::exportReport/$1');

// ============================================================
// PROFILE
// ============================================================
$routes->get ('profile', 'ProfileController::index');
$routes->post('profile', 'ProfileController::index');
$routes->post('profile/updateProfile',    'ProfileController::updateProfile');
$routes->post('profile/changePassword',   'ProfileController::changePassword');
$routes->post('profile/change-password',  'ProfileController::changePassword');
$routes->post('profile/updateSettings',   'ProfileController::updateSettings');

// ============================================================
// MOBILE JSON API (FU-UBRA Expo app)
// ============================================================
$routes->group('api', function ($routes) {
    $routes->post('auth/login', 'Api::login');
    $routes->post('auth/scan-login', 'Api::scanLogin');

    $routes->get('tools', 'Api::tools');
    $routes->get('tools/categories', 'Api::toolCategories');
    $routes->get('tools/lookup/(:any)', 'Api::toolLookup/$1');
    $routes->get('tools/history/(:any)', 'Api::toolHistory/$1');
    $routes->post('tools/scan-borrow', 'Api::toolsScanBorrow');
    $routes->post('tools/scan-return', 'Api::toolsScanReturn');
    $routes->post('tools/extend', 'Api::toolsExtendBorrow');

    $routes->get('vehicles', 'Api::vehicles');
    $routes->get('vehicles/meta', 'Api::vehiclesMeta');
    $routes->post('vehicles', 'Api::addVehicle');
    $routes->get('vehicles/(:any)/location', 'Api::vehicleLocation/$1');
    $routes->get('trip-tickets/next', 'Api::nextTripTicket');
    $routes->post('trip-tickets/(:num)/scan-in', 'Api::tripScanIn/$1');
    $routes->post('trip-tickets/(:num)/scan-out', 'Api::tripScanOut/$1');

    $routes->get('safety/buildings', 'Api::safetyBuildings');
    $routes->get('safety/summary', 'Api::safetySummary');
    $routes->get('safety/extinguishers/(:any)', 'Api::safetyExtinguishers/$1');
    $routes->get('safety/aircon', 'Api::safetyAircon');
    $routes->post('safety/aircon', 'Api::saveAirconUnit');
    $routes->post('safety/aircon/checklist/(:num)', 'Api::saveAirconChecklist/$1');
    $routes->post('safety/fire-extinguishers', 'Api::saveExtinguisher');

    $routes->post('maintenance-forms/facility', 'Api::saveFacilityChecklist');
    $routes->post('maintenance-forms/equipment-log', 'Api::saveEquipmentLogEntry');
    $routes->post('maintenance-forms/aircon-log', 'Api::saveAirconInspectionEntry');
    $routes->post('maintenance-forms/vehicle-checklist', 'Api::saveVehicleChecklist');
    $routes->post('maintenance-forms/restroom', 'Api::saveRestroomChecklistEntry');

    $routes->get('janitorial/zones', 'Api::janitorialZones');
    $routes->get('janitorial/checklist/(:num)', 'Api::janitorialChecklist/$1');
    $routes->post('janitorial/checklist/(:num)', 'Api::saveJanitorialChecklist/$1');
    $routes->get('janitorial/history', 'Api::janitorialHistory');
    $routes->get('janitorial/consumables', 'Api::janitorialConsumables');
    $routes->post('janitorial/consumables/(:num)/report', 'Api::reportConsumableStock/$1');

    $routes->get('guard/keylog', 'Api::guardKeylog');
    $routes->post('guard/keylog/scan-borrow', 'Api::guardScanBorrow');
    $routes->post('guard/keylog/scan-return', 'Api::guardScanReturn');
    $routes->get('guard/keys', 'Api::guardKeysList');
    $routes->post('guard/keys/register', 'Api::guardRegisterKey');
    $routes->get('guard/trip-tickets/today', 'Api::guardTripTicketsToday');
    $routes->get('waste', 'Api::wasteWatch');
    $routes->post('waste/log', 'Api::wasteLog');
    $routes->get('guard/drivers/(:num)', 'Api::guardDriver/$1');
    $routes->post('guard/trip-tickets/(:num)/check-in', 'Api::guardTripCheckIn/$1');
    $routes->post('guard/trip-tickets/(:num)/check-out', 'Api::guardTripCheckOut/$1');

    $routes->get('notifications', 'Api::notifications');
    $routes->get('notifications/unread-count', 'Api::notificationsUnreadCount');
    $routes->post('notifications/(:num)/mark-read', 'Api::markNotificationRead/$1');
});

// ============================================================
// AUTH
// ============================================================
$routes->get ('login',        'AuthController::login');
$routes->post('login',        'AuthController::attemptLogin');
$routes->post('auth/login',   'AuthController::attemptLogin');
$routes->get ('logout',       'AuthController::logout');
$routes->get ('auth/logout',  'AuthController::logout');

// Landing page is the sign-in page; the account decides which department portal opens
$routes->get('/', function() {
    return redirect()->to(base_url('login'));
});

// ============================================================
// JSON API (for the Expo mobile app)
// ============================================================
$routes->group('api', ['namespace' => 'App\Controllers\Api'], function ($routes) {
    $routes->post('login', 'AuthController::login');

  $routes->group('', ['filter' => 'apiauth'], function ($routes) {
    $routes->post('logout', 'AuthController::logout');
    $routes->get('me', 'AuthController::me');

    $routes->get('dashboard', 'DashboardController::index');

    $routes->get('personnel', 'PersonnelController::index');
    $routes->get('personnel/lookup/(:any)', 'PersonnelController::lookup/$1');
    $routes->get('personnel/drivers', 'PersonnelController::drivers');
    $routes->get('personnel/janitors', 'PersonnelController::janitors');
    $routes->get('personnel/carpentries', 'PersonnelController::carpentries');
    $routes->get('personnel/construction-workers', 'PersonnelController::constructionWorkers');
    $routes->get('personnel/maintenance', 'PersonnelController::maintenance');
    $routes->get('personnel/maintenance/(:segment)', 'PersonnelController::maintenance/$1');
    $routes->post('personnel/add', 'PersonnelController::add');
    $routes->post('personnel/edit/(:num)', 'PersonnelController::edit/$1');
    $routes->post('personnel/delete/(:num)', 'PersonnelController::delete/$1');

    $routes->get('tools', 'ToolsController::index');
    $routes->post('tools/add', 'ToolsController::add');
    $routes->post('tools/edit/(:num)', 'ToolsController::edit/$1');
    $routes->post('tools/delete/(:num)', 'ToolsController::delete/$1');
    $routes->post('tools/borrow/(:num)', 'ToolsController::borrow/$1');
    $routes->post('tools/returnTool/(:num)', 'ToolsController::returnTool/$1');

    $routes->get('vehicles', 'VehicleController::index');
    $routes->post('vehicles/add', 'VehicleController::add');
    $routes->post('vehicles/edit/(:num)', 'VehicleController::edit/$1');
    $routes->post('vehicles/delete/(:num)', 'VehicleController::delete/$1');

    $routes->get('janitorial', 'JanitorialController::index');
    $routes->get('janitorial/checklists', 'JanitorialController::checklists');
    $routes->get('janitorial/my', 'JanitorialController::my');
    $routes->post('janitorial/tasks/(:num)/toggle', 'JanitorialController::toggleTask/$1');
    $routes->post('janitorial/refillInventory/(:num)', 'JanitorialController::refillInventory/$1');
    $routes->post('janitorial/addInventoryItem', 'JanitorialController::addInventoryItem');

    $routes->get('travel', 'TravelController::index');
    $routes->post('travel/add', 'TravelController::add');
    $routes->get('travel/today', 'TravelController::today');
    $routes->post('travel/(:num)/scanout', 'TravelController::scanOut/$1');
    $routes->post('travel/(:num)/scanin', 'TravelController::scanIn/$1');

    $routes->get('safety', 'SafetyController::index');
    $routes->post('safety/addExtinguisher', 'SafetyController::addExtinguisher');
    $routes->get('safety/guard-dashboard', 'SafetyController::guardDashboard');
    $routes->get('safety/keylogs', 'SafetyController::keylogs');

    $routes->get('aircon', 'AirconController::index');
    $routes->post('aircon/add', 'AirconController::add');

    $routes->get('guard/keylogs', 'GuardController::keylogs');
    $routes->post('guard/keyborrow', 'GuardController::keyBorrow');
    $routes->post('guard/keyreturn/(:num)', 'GuardController::keyReturn/$1');

    $routes->get('notifications', 'NotificationController::index');
    $routes->post('notifications/markAllRead', 'NotificationController::markAllRead');
    $routes->post('notifications/markRead/(:num)', 'NotificationController::markRead/$1');
    $routes->post('notifications/dismiss/(:num)', 'NotificationController::dismiss/$1');
    $routes->post('notifications/action/(:num)', 'NotificationController::action/$1');
    $routes->get('notifications/unreadCount', 'NotificationController::unreadCount');

    $routes->get('profile', 'ProfileController::index');
    $routes->post('profile/updateProfile', 'ProfileController::updateProfile');
    $routes->post('profile/changePassword', 'ProfileController::changePassword');
  });
});

/*
 * --------------------------------------------------------------------
 * Additional Routing
 * --------------------------------------------------------------------
 *
 * There will often be times that you need additional routing and you
 * need it to be able to override any defaults in this file. Nothing
 * prevents you from adding additional route files or just adding
 * tables here, logically, the Routes class does not care.
 */
if (file_exists(APPPATH . 'Config/' . ENVIRONMENT . '/Routes.php')) {
    require APPPATH . 'Config/' . ENVIRONMENT . '/Routes.php';
}