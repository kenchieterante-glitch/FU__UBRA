<?php

namespace App\Controllers;

use App\Libraries\TraccarSync;
use App\Models\VehicleModel;
use App\Models\GPSModel;
use App\Models\PersonnelModel;
use App\Models\DepartmentModel;
use App\Models\FuelLogModel;
use App\Models\TravelModel;
use App\Models\VehicleNoteModel;

class VehicleController extends BaseController
{
    protected $vehicleModel;
    protected $gpsModel;
    protected $personnelModel;
    protected $departmentModel;
    protected $fuelLogModel;
    protected $travelModel;
    protected $noteModel;

    public function __construct()
    {
        $this->vehicleModel = new VehicleModel();
        $this->gpsModel     = new GPSModel();
        $this->personnelModel = new PersonnelModel();
        $this->departmentModel = new DepartmentModel();
        $this->fuelLogModel = new FuelLogModel();
        $this->travelModel = new TravelModel();
        $this->noteModel = new VehicleNoteModel();
    }

    // Vehicle Management dashboard: the whole fleet at a glance, each box opens its own list.
    public function dashboard()
    {
        if (!session()->get('isLoggedIn')) {
            return redirect()->to('/login');
        }

        (new TraccarSync())->run();

        $vehicles = $this->vehicleModel->getAllWithDetails();
        $vehicles = array_values(array_filter($vehicles, fn($v) => empty($v['is_archived'])));
        $trips    = $this->travelModel->getAllWithDetails();

        $vrow = fn($v) => [
            $v['vehicle_name'] ?? '—',
            $v['plate_no'] ?? '—',
            $v['driver_name'] ?? 'Unassigned',
            $v['gps_status'] ?? 'Offline',
            $v['inspection_status'] ?? '—',
            $v['availability'] ?? '—',
        ];
        $vcols = ['Vehicle', 'Plate No.', 'Assigned Driver', 'GPS', 'Inspection', 'Availability'];
        $by = fn(callable $f) => array_map($vrow, array_values(array_filter($vehicles, $f)));

        $trow = fn($t) => [
            $t['trip_id'] ?? '—',
            $t['destination'] ?? '—',
            $t['requester_name'] ?? '—',
            !empty($t['travel_date']) ? date('M d, Y', strtotime($t['travel_date'])) : '—',
            !empty($t['vehicle_name']) ? $t['vehicle_name'] . ' (' . ($t['plate_no'] ?? '') . ')' : 'Unassigned',
            $t['status'] ?? '—',
        ];
        $tcols = ['Trip ID', 'Destination', 'Requester', 'Date', 'Vehicle', 'Status'];
        $tby = fn(array $statuses) => array_map($trow, array_values(array_filter($trips, fn($t) => in_array($t['status'] ?? '', $statuses, true))));

        $cards = [
            ['key' => 'total', 'label' => 'Total Vehicles', 'icon' => 'bi-truck', 'tone' => 'maroon', 'title' => 'All vehicles', 'columns' => $vcols, 'rows' => $by(fn($v) => true)],
            ['key' => 'available', 'label' => 'Available', 'icon' => 'bi-check-circle-fill', 'tone' => 'green', 'title' => 'Available vehicles', 'columns' => $vcols, 'rows' => $by(fn($v) => ($v['availability'] ?? '') === 'Available')],
            ['key' => 'inuse', 'label' => 'In Use', 'icon' => 'bi-speedometer2', 'tone' => 'gold', 'title' => 'Vehicles in use', 'columns' => $vcols, 'rows' => $by(fn($v) => ($v['availability'] ?? '') === 'In Use')],
            ['key' => 'maint', 'label' => 'Reserved / Maintenance', 'icon' => 'bi-wrench-adjustable', 'tone' => 'red', 'title' => 'Reserved or under maintenance', 'columns' => $vcols, 'rows' => $by(fn($v) => in_array($v['availability'] ?? '', ['Reserved', 'Maintenance'], true))],
            ['key' => 'gps_on', 'label' => 'GPS Online', 'icon' => 'bi-broadcast', 'tone' => 'green', 'title' => 'Vehicles with GPS online', 'columns' => $vcols, 'rows' => $by(fn($v) => ($v['gps_status'] ?? '') === 'Online')],
            ['key' => 'gps_off', 'label' => 'GPS Offline', 'icon' => 'bi-wifi-off', 'tone' => 'red', 'title' => 'Vehicles with GPS offline', 'columns' => $vcols, 'rows' => $by(fn($v) => ($v['gps_status'] ?? 'Offline') !== 'Online')],
            ['key' => 'insp', 'label' => 'Inspection Due', 'icon' => 'bi-clipboard2-check', 'tone' => 'gold', 'title' => 'Vehicles with an inspection due', 'columns' => $vcols, 'rows' => $by(fn($v) => ($v['inspection_status'] ?? '') !== 'Completed')],
            ['key' => 'trips_open', 'label' => 'Trips Waiting / Approved', 'icon' => 'bi-ticket-perforated', 'tone' => 'gold', 'title' => 'Trip tickets waiting or approved', 'columns' => $tcols, 'rows' => $tby(['Pending', 'Reviewed', 'Approved'])],
            ['key' => 'trips_live', 'label' => 'Trips In Transit', 'icon' => 'bi-signpost-2', 'tone' => 'maroon', 'title' => 'Trips in transit', 'columns' => $tcols, 'rows' => $tby(['In Transit'])],
        ];

        return view('vehicles/dashboard', [
            'title'   => 'Vehicle Management Dashboard',
            'pageCss' => 'safety.css',
            'cards'   => $cards,
        ]);
    }

    public function index()
    {
        if (!session()->get('isLoggedIn')) {
            return redirect()->to('/login');
        }

        // Refresh gps_status / gps_logs from the physical trackers first so the
        // GPS column below agrees with the GPS Tracker page.
        (new TraccarSync())->run();

        $data = $this->buildVehicleData();
        $data['pageCss'] = 'vehicle.css';

        return view('vehicles/index', $data);
    }

    /**
     * GET /vehicles/refresh — same data as index() but as JSON, for the
     * page's polling script to pick up fleet/GPS/fuel changes without a
     * full reload. Deliberately skips TraccarSync()->run(): that's an
     * external network call, and every open tab polling it every ~15s
     * would hammer the GPS provider — index()'s own load (and the GPS
     * Tracker page) already keep gps_status reasonably fresh.
     *
     * The table rows come back pre-rendered HTML (rows_html), not raw JSON
     * data the page would have to re-template in JS — Vehicles/_rows.php is
     * the one place that knows how to draw a row (GPS/availability badges,
     * fuel prediction text), shared by the normal page load and this
     * endpoint, so there's no second copy of that logic to keep in sync.
     */
    public function refreshData()
    {
        if (!session()->get('isLoggedIn')) {
            return $this->response->setStatusCode(401)->setJSON(['error' => 'Unauthorized']);
        }

        $data = $this->buildVehicleData();
        $data['rows_html'] = view('Vehicles/_rows', $data);

        return $this->response->setJSON($data);
    }

    private function buildVehicleData(): array
    {
        $vehicles = $this->vehicleModel->getAllWithDetails();
        $fleetStats = $this->vehicleModel->getFleetStats();

        // Basic average-consumption fuel prediction per vehicle, computed
        // from that vehicle's own fuel log history (see FuelLogModel::getPrediction).
        $fuelPredictions = [];
        foreach ($vehicles as $v) {
            $fuelPredictions[$v['id']] = $this->fuelLogModel->getPrediction((int) $v['id']);
        }

        // Trip history grouped by vehicle, most recent first, for the
        // per-vehicle detail popup (driver/fuel/PSI/history at a glance).
        $tripsByVehicle = [];
        foreach ($this->travelModel->getAllWithDetails() as $t) {
            if (empty($t['assigned_vehicle_id'])) continue;
            $tripsByVehicle[$t['assigned_vehicle_id']][] = [
                'date'        => date('M j, Y', strtotime($t['travel_date'])),
                'destination' => $t['destination'],
                'driver'      => $t['driver_name'] ?? 'Unassigned',
                'status'      => $t['status'],
            ];
        }

        $notesByVehicle = $this->noteModel->groupedByVehicle();

        $vehicleDetails = [];
        foreach ($vehicles as $v) {
            $fuelLogs = $this->fuelLogModel->getForVehicle((int) $v['id']);
            $vehicleDetails[$v['id']] = [
                'name'         => $v['vehicle_name'],
                'plate'        => $v['plate_no'],
                'type'         => $v['type'],
                'driver'       => $v['driver_name'] ?? 'Unassigned',
                'driverId'     => $v['driver_id'],
                'department'   => $v['department_name'] ?? 'Unassigned',
                'departmentId' => $v['department_id'],
                'gpsDeviceId'  => $v['gps_device_id'] ?? '',
                'gpsStatus'    => $v['gps_status'],
                'inspection'   => $v['inspection_status'],
                'availability' => $v['availability'],
                'tirePressure' => $v['tire_pressure_psi'] !== null ? $v['tire_pressure_psi'] . ' PSI' : 'Not recorded',
                'prediction'   => $fuelPredictions[$v['id']],
                'fuelLogs'     => array_map(fn($f) => [
                    'date'    => date('M j, Y', strtotime($f['logged_at'])),
                    'liters'  => (float) $f['liters_filled'],
                    'odo'     => (float) $f['odometer_km'],
                    'by'      => $f['logged_by'],
                ], array_reverse($fuelLogs)),
                'trips' => array_slice($tripsByVehicle[$v['id']] ?? [], 0, 10),
                'notes' => $notesByVehicle[$v['id']] ?? [],
            ];
        }

        $data = [
            'title'    => 'Vehicle Management',
            'vehicles' => $vehicles,
            'total_vehicles'     => $fleetStats['total'],
            'available_vehicles' => $fleetStats['available'],
            'inuse_vehicles'     => $fleetStats['in_use'],
            'maintenance_due'    => $this->vehicleModel->where('inspection_status', 'Due Soon')->countAllResults(),
            'personnel'   => $this->personnelModel->getDrivers(),
            'departments' => $this->departmentModel->findAll(),
            'fuel_predictions' => $fuelPredictions,
            'vehicle_details_json' => $this->jsonForScript($vehicleDetails),
        ];

        return $data;
    }

    public function add()
    {
        $name  = trim((string) $this->request->getPost('vehicle_name'));
        $plate = trim((string) $this->request->getPost('plate_no'));
        if ($name === '' || $plate === '') {
            return redirect()->back()->withInput()->with('error', 'Vehicle name and plate number are required.');
        }
        if ($this->vehicleModel->where('plate_no', $plate)->countAllResults() > 0) {
            return redirect()->back()->withInput()->with('error', "Plate number {$plate} is already registered.");
        }
        $deviceId = trim((string) $this->request->getPost('gps_device_id'));
        if ($error = $this->gpsDeviceError($deviceId)) {
            return redirect()->back()->withInput()->with('error', $error);
        }
        $this->vehicleModel->insert([
            'vehicle_name'      => $name,
            'plate_no'          => $plate,
            'gps_device_id'     => $deviceId !== '' ? $deviceId : null,
            'type'              => $this->request->getPost('type'),
            'driver_id'         => $this->request->getPost('driver_id') ?: null,
            'department_id'     => $this->request->getPost('department_id') ?: null,
            // With a tracker the status comes from the GPS server (see TraccarSync); otherwise it is the chosen one.
            'gps_status'        => $deviceId === '' && $this->request->getPost('gps_status') === 'Online' ? 'Online' : 'Offline',
            'inspection_status' => $this->request->getPost('inspection_status') ?? 'Pending',
            'availability'      => $this->request->getPost('availability') ?? 'Available',
        ]);
        $this->logActivity('Vehicle', "Registered vehicle {$name} ({$this->request->getPost('plate_no')})");

        return redirect()->to('/vehicles')->with('success', 'Vehicle registered successfully.' . $this->gpsDeviceNote($deviceId));
    }

    public function edit($id)
    {
        $name  = trim((string) $this->request->getPost('vehicle_name'));
        $plate = trim((string) $this->request->getPost('plate_no'));
        if ($name === '' || $plate === '') {
            return redirect()->back()->withInput()->with('error', 'Vehicle name and plate number are required.');
        }
        if ($this->vehicleModel->where('plate_no', $plate)->where('id !=', $id)->countAllResults() > 0) {
            return redirect()->back()->withInput()->with('error', "Plate number {$plate} is already registered.");
        }
        $changes = [
            'vehicle_name'      => $name,
            'plate_no'          => $plate,
            'type'              => $this->request->getPost('type'),
            'driver_id'         => $this->request->getPost('driver_id') ?: null,
            'department_id'     => $this->request->getPost('department_id') ?: null,
            'inspection_status' => $this->request->getPost('inspection_status'),
            'availability'      => $this->request->getPost('availability'),
        ];

        // Only touch the tracker link when the form sent the field, so it is never cleared by accident.
        $current    = (string) ($this->vehicleModel->find($id)['gps_device_id'] ?? '');
        $deviceId   = $current;
        $deviceNote = '';
        if ($this->request->getPost('gps_device_id') !== null) {
            $deviceId = trim((string) $this->request->getPost('gps_device_id'));
            if ($error = $this->gpsDeviceError($deviceId, (int) $id)) {
                return redirect()->back()->withInput()->with('error', $error);
            }
            if ($deviceId !== $current) {
                $changes['gps_device_id'] = $deviceId !== '' ? $deviceId : null;
                // A newly linked tracker is Offline until the GPS server says otherwise.
                if ($deviceId !== '') {
                    $changes['gps_status'] = 'Offline';
                }
                $deviceNote = $this->gpsDeviceNote($deviceId);
            }
        }

        // The GPS Status choice applies only without a tracker; with one, the GPS server sets it.
        if ($deviceId === '') {
            $status = $this->request->getPost('gps_status');
            if (in_array($status, ['Online', 'Offline'], true)) {
                $changes['gps_status'] = $status;
            } elseif ($current !== '') {
                // Tracker just removed: nothing will refresh the status, so it must not stay "Online".
                $changes['gps_status'] = 'Offline';
            }
        }
        $this->vehicleModel->update($id, $changes);
        $this->logActivity('Vehicle', "Updated vehicle {$name} (#{$id})");

        return redirect()->to('/vehicles')->with('success', 'Vehicle updated successfully.' . $deviceNote);
    }

    /** Why this tracker ID can't be saved, or null when it can (blank means "no tracker"). */
    private function gpsDeviceError(string $deviceId, ?int $vehicleId = null): ?string
    {
        if ($deviceId === '') {
            return null;
        }
        if (!preg_match('/^[A-Za-z0-9_-]{1,50}$/', $deviceId)) {
            return 'GPS Device ID may only use letters, numbers, dashes and underscores (up to 50 characters).';
        }

        $query = $this->vehicleModel->where('gps_device_id', $deviceId)->where('is_archived', 0);
        if ($vehicleId !== null) {
            $query->where('id !=', $vehicleId);
        }
        $other = $query->first();

        return $other
            ? "GPS Device ID {$deviceId} is already assigned to {$other['vehicle_name']} ({$other['plate_no']}). Remove it there first."
            : null;
    }

    /** Extra success text when the GPS server answers but doesn't list this tracker (likely a typo). */
    private function gpsDeviceNote(string $deviceId): string
    {
        if ($deviceId === '') {
            return '';
        }
        $devices = (new \App\Libraries\TraccarClient())->latestByIdentifier();

        return $devices && !isset($devices[$deviceId])
            ? " Note: the GPS server has no device with ID {$deviceId}, so please check the number."
            : '';
    }

    public function delete($id)
    {
        if ($resp = $this->requireAdmin()) return $resp;

        // Not separately logged here — Information Hub already tracks
        // archived vehicles natively via is_archived, so this stays as-is
        // to avoid a duplicate entry for the same event.
        $this->vehicleModel->update($id, [
            'is_archived' => 1,
            'archived_at' => date('Y-m-d H:i:s'),
        ]);

        return redirect()->to('/vehicles')->with('success', 'Vehicle archived.');
    }

    // Logs a refuel (odometer reading + liters filled) so the fuel-need
    // prediction has real history to compute an average consumption rate from.
    /** POST vehicles/notes/{id} - a note posted on a vehicle record. Answers with the saved note as JSON. */
    public function addNote($vehicleId)
    {
        if (!session()->get('isLoggedIn')) {
            return $this->response->setStatusCode(401)->setJSON(['ok' => false, 'error' => 'Please sign in again.']);
        }
        $vehicle = $this->vehicleModel->find($vehicleId);
        if (!$vehicle) {
            return $this->response->setStatusCode(404)->setJSON(['ok' => false, 'error' => 'That vehicle was not found.']);
        }

        $text = trim((string) $this->request->getPost('note'));
        if ($text === '') {
            return $this->response->setStatusCode(422)->setJSON(['ok' => false, 'error' => 'Write a note first.']);
        }
        if (mb_strlen($text) > 1000) {
            return $this->response->setStatusCode(422)->setJSON(['ok' => false, 'error' => 'A note can be up to 1000 characters.']);
        }

        $row = [
            'vehicle_id' => (int) $vehicleId,
            'note'       => $text,
            'posted_by'  => (string) (session()->get('full_name') ?? session()->get('emp_id') ?? 'Unknown'),
            'created_at' => date('Y-m-d H:i:s'),
        ];
        try {
            $this->noteModel->insert($row);
        } catch (\Throwable $e) {
            log_message('error', 'Vehicle note not saved: ' . $e->getMessage());
            return $this->response->setStatusCode(500)->setJSON(['ok' => false, 'error' => 'The note could not be saved.']);
        }
        $this->logActivity('Vehicle', 'Posted a note on ' . $vehicle['vehicle_name'] . ' (' . $vehicle['plate_no'] . ')');

        return $this->response->setJSON(['ok' => true, 'note' => VehicleNoteModel::format($row)]);
    }

    public function logFuel($vehicleId)
    {
        $odometer = $this->request->getPost('odometer_km');
        $liters   = $this->request->getPost('liters_filled');
        $loggedAt = $this->request->getPost('logged_at') ?: date('Y-m-d');

        if (!is_numeric($odometer) || !is_numeric($liters) || (float) $liters <= 0) {
            return redirect()->to('/vehicles')->with('error', 'Enter a valid odometer reading and liters filled.');
        }

        $this->fuelLogModel->insert([
            'vehicle_id'    => $vehicleId,
            'odometer_km'   => (float) $odometer,
            'liters_filled' => (float) $liters,
            'logged_at'     => $loggedAt,
            'logged_by'     => (string) (session()->get('full_name') ?? session()->get('emp_id') ?? 'Unknown'),
            'notes'         => $this->request->getPost('notes'),
            'created_at'    => date('Y-m-d H:i:s'),
        ]);
        $vehicle = $this->vehicleModel->find($vehicleId);
        $this->logActivity('Vehicle', 'Logged fuel for ' . ($vehicle['vehicle_name'] ?? "#{$vehicleId}") . " — {$liters}L at {$odometer}km");

        return redirect()->to('/vehicles')->with('success', 'Fuel log recorded.');
    }
}