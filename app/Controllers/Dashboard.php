<?php

namespace App\Controllers;

use App\Models\VehicleModel;
use App\Models\BorrowModel;
use App\Models\ToolsModel;
use App\Models\FireExtinguisherModel;
use App\Models\SafetyWorkOrderModel;
use App\Models\JanitorialAssignmentModel;
use App\Models\JanitorialTaskModel;
use App\Models\TravelModel;
use App\Models\WorkOrderModel;
use App\Models\AirconUnitModel;
use App\Models\JanitorialInspectionModel;
use App\Models\KeyBorrowLogModel;

class Dashboard extends BaseController
{
    public function index()
    {
        return view('dashboard/index', $this->buildDashboardData());
    }

    /**
     * GET /dashboard/refresh — same data as index() but as JSON, so the KPI
     * cards, alerts, and activity/travel feeds can pick up whatever's
     * changed (borrows, work orders, janitorial tasks, trips) since page
     * load without a full reload. Same pattern as Janitorial Monitoring's
     * own refreshData() — see JanitorialController.
     */
    public function refreshData()
    {
        if (!session()->get('isLoggedIn')) {
            return $this->response->setStatusCode(401)->setJSON(['error' => 'Unauthorized']);
        }

        return $this->response->setJSON($this->buildDashboardData());
    }

    private function buildDashboardData(): array
    {
        $vehicleModel     = new VehicleModel();
        $borrowModel      = new BorrowModel();
        $toolsModel       = new ToolsModel();
        $fireModel        = new FireExtinguisherModel();
        $workOrderModel   = new SafetyWorkOrderModel();
        $assignmentModel  = new JanitorialAssignmentModel();
        $taskModel        = new JanitorialTaskModel();
        $travelModel      = new TravelModel();

        $today = date('Y-m-d');

        $allBorrowRecords = $borrowModel->getAllWithDetails();

        // ── Pending Requests: real open items across Tools and Maintenance ──
        // Source of truth is tools.availability, same as Equipment Management —
        // not borrow_records — so this number matches exactly what shows up
        // when you click through and filter the Tools table to "Borrowed".
        $borrowedToolRows   = $toolsModel->where('availability', 'Borrowed')->where('is_archived', 0)->findAll();
        $openWorkOrdersList = $workOrderModel->where('stage !=', 'Completed/Verified')->orderBy('priority', 'DESC')->findAll();

        // Not every "Borrowed" tool necessarily has a matching open borrow_records
        // row (the two can drift) — match up what we can, and say so when we can't.
        $openBorrowByTool = [];
        foreach ($allBorrowRecords as $b) {
            if ($b['status'] === 'Borrowed') {
                $openBorrowByTool[$b['tool_id']] = $b;
            }
        }
        $borrowedToolsList = array_map(function ($t) use ($openBorrowByTool) {
            $record = $openBorrowByTool[$t['id']] ?? null;
            return [
                'name'     => $t['asset_name'],
                'borrower' => $record['borrower'] ?? 'Not on record',
                'due'      => $record['expected_return'] ?? null,
            ];
        }, $borrowedToolRows);

        $borrowedTools   = count($borrowedToolRows);
        $openWorkOrders  = count($openWorkOrdersList);
        $pendingRequests = $borrowedTools + $openWorkOrders;

        // ── Active Borrowings — same tools.availability count as above, so
        // both boxes agree with each other and with the Tools page. ──
        $activeBorrowings = $borrowedTools;
        $dueBackToday     = $borrowModel->where('status', 'Borrowed')->where('expected_return', $today)->countAllResults();

        // ── Vehicles in Use — same shared query used by Vehicle Management and GPS Tracker ──
        $fleetStats       = $vehicleModel->getFleetStats();

        // ── Maintenance Due: open work orders + fire extinguishers overdue for inspection ──
        $overdueFe       = $fireModel->where('next_due <', $today)->countAllResults();
        // Same shared calculation Security Dashboard's own "Building
        // Coverage" card uses (FireExtinguisherModel::getBuildingCoverage())
        // — "every real campus building has at least one fire extinguisher
        // installed", not just a raw unit total.
        $buildingCoverage = $fireModel->getBuildingCoverage();
        // Same idea, one floor finer: a building can already count as
        // "covered" above from just one Ground Floor unit while its upper
        // floors have none — this catches that.
        $floorCoverage    = $fireModel->getFloorCoverage();
        $maintenanceDue  = $openWorkOrders + $overdueFe;

        // ── Cleaning Completion: same zones/tasks data used by Janitorial Monitoring ──
        $assignments = $assignmentModel->findAll();
        $allTasks    = $taskModel->findAll();
        $assignmentsById = [];
        foreach ($assignments as $a) {
            $assignmentsById[$a['id']] = $a;
        }
        $tasksByAssignment = [];
        foreach ($allTasks as $task) {
            $tasksByAssignment[$task['assignment_id']][] = $task;
        }
        // A zone can have more than one shift/assignment (e.g. two staff
        // covering the same building) — count it once, and as cleaned as
        // soon as ANY ONE assignment mapped to it is done (a zone with
        // several staff doesn't wait on everyone). Same rule as
        // JanitorialAssignmentModel::getZoneCleanCounts() and
        // JanitorialController::index(), so this box, the incomplete-zones
        // list below it, and the Janitorial page's own "Janitorial
        // Completion" stat can never disagree with each other.
        $zoneShifts = [];
        foreach ($assignments as $a) {
            $tasks = $tasksByAssignment[$a['id']] ?? [];
            $done  = count(array_filter($tasks, fn($t) => (int) $t['is_done'] === 1));
            $zoneShifts[$a['assigned_zone']][] = ['done' => $done, 'total' => count($tasks)];
        }
        $zoneIsDone = function (array $shifts): bool {
            foreach ($shifts as $s) {
                if ($s['total'] > 0 && $s['done'] === $s['total']) return true;
            }
            return false;
        };
        $totalZones   = count($zoneShifts);
        $cleanedZones = count(array_filter($zoneShifts, $zoneIsDone));

        // ── Waste Watch: stations weighed today / still to do / missed (replaces the janitorial cleaning box) ──
        $wdb = db_connect();
        $wasteStations = $wdb->table('waste_stations')->where('is_archived', 0)->orderBy('building', 'ASC')->get()->getResultArray();
        $wasteLast = [];
        foreach ($wdb->query('SELECT station_id, MAX(log_date) AS last_date FROM waste_logs GROUP BY station_id')->getResultArray() as $w) $wasteLast[$w['station_id']] = $w['last_date'];
        $yesterday = date('Y-m-d', strtotime('-1 day'));
        $wasteTodoList = [];
        $wasteDone = 0; $wasteMissed = 0;
        foreach ($wasteStations as $ws) {
            $last = $wasteLast[$ws['id']] ?? null;
            if ($last === $today) { $wasteDone++; continue; }
            $missed = $last === null || $last < $yesterday;
            if ($missed) $wasteMissed++;
            $wasteTodoList[] = [
                'title'    => $ws['building'],
                'subtitle' => $missed ? 'Missed — last weighed ' . ($last ? date('M j', strtotime($last)) : 'never') : 'To do — not weighed yet today',
            ];
        }
        $wasteTotal = count($wasteStations);
        $wastePending = count($wasteTodoList);
        $wasteHazToday = (float) ($wdb->query('SELECT COALESCE(SUM(hazardous_kg),0) AS h FROM waste_logs WHERE log_date = ?', [$today])->getRow()->h ?? 0);

        // ── Detail lists behind each KPI banner — same idea as the Pending
        // Requests panel's two columns, just one real itemized list per
        // card instead of repeating the card's own summary text back to itself. ──
        $vehiclesInUseList = array_map(fn($v) => [
            'title'    => $v['vehicle_name'] . ' (' . $v['plate_no'] . ')',
            'subtitle' => 'Driver: ' . ($v['driver_name'] ?? 'Unassigned'),
        ], array_values(array_filter($vehicleModel->getAllWithDetails(), fn($v) => $v['availability'] === 'In Use')));

        $overdueFeRows = $fireModel->where('next_due <', $today)->findAll();
        $maintenanceDueList = array_merge(
            array_map(fn($w) => [
                'title'    => $w['wo_number'] . ' — ' . $w['issue'],
                'subtitle' => $w['location'] . ' · ' . $w['priority'] . ' priority',
            ], $openWorkOrdersList),
            array_map(fn($f) => [
                'title'    => 'FE ' . $f['unit_id'] . ' overdue',
                'subtitle' => $f['location'] . ' · due ' . $f['next_due'],
            ], $overdueFeRows)
        );

        $activeBorrowingsList = array_map(fn($t) => [
            'title'    => $t['name'],
            'subtitle' => $t['borrower'] . ' · due ' . ($t['due'] ?? '—'),
        ], $borrowedToolsList);

        // ── Recent Activity: merged from real timestamped events (no activity_logs data exists yet) ──
        $activityFeed = [];
        foreach ($allBorrowRecords as $b) {
            if (empty($b['last_activity_at'])) continue;
            $activityFeed[] = [
                'ts'   => $b['last_activity_at'],
                'tag'  => 'Tools',
                'text' => ($b['status'] === 'Returned')
                    ? "{$b['asset_name']} returned by {$b['borrower']}."
                    : "{$b['asset_name']} borrowed by {$b['borrower']}.",
            ];
        }
        foreach ($wdb->query('SELECT l.*, s.building FROM waste_logs l JOIN waste_stations s ON s.id = l.station_id ORDER BY l.created_at DESC LIMIT 8')->getResultArray() as $wl) {
            $activityFeed[] = [
                'ts'   => $wl['created_at'],
                'tag'  => 'Waste',
                'text' => "{$wl['building']}: " . round((float) $wl['non_bio_kg'] + (float) $wl['bio_kg'] + (float) $wl['hazardous_kg'], 1) . ' kg weighed' . (!empty($wl['checked_by']) ? " by {$wl['checked_by']}." : '.'),
            ];
        }
        usort($activityFeed, fn($a, $b) => strcmp($b['ts'], $a['ts']));
        $activity = array_map(fn($a) => [
            'time' => date('H:i', strtotime($a['ts'])),
            'tag'  => $a['tag'],
            'text' => $a['text'],
        ], array_slice($activityFeed, 0, 20)); // the panel shows as many as fit

        // ── Travel History: same TravelModel/travel_requests data used by the
        // Driver's Trip Ticket page and the Guard page, so all three
        // always agree on trip status. ──
        $recentTrips = $travelModel->getAllWithDetails();
        usort($recentTrips, fn($a, $b) => strcmp($b['last_activity_at'], $a['last_activity_at']));

        // Department sections: one card per sidebar group, with its sub-pages and a live count where there is one.
        $month = date('Y-m');
        $facOpen  = (new WorkOrderModel())->whereIn('status', ['Pending', 'In Progress'])->countAllResults();
        $facAir   = (new AirconUnitModel())->where('next_schedule <=', date('Y-m-d', strtotime('+7 days')))->countAllResults();
        $facCheck = (new JanitorialInspectionModel())->where('inspection_month', $month)->where('result', 'Urgent')->countAllResults();
        $keysOut  = (new KeyBorrowLogModel())->where('status', 'Active')->countAllResults();
        $gpsOnline = $vehicleModel->where('is_archived', 0)->where('gps_status', 'Online')->countAllResults();
        $tripsOpen = $travelModel->whereIn('status', ['Pending', 'Reviewed', 'Approved', 'In Transit'])->countAllResults();
        $scansToday  = (new KeyBorrowLogModel())->where('scan_in >=', $today . ' 00:00:00')->countAllResults();
        $inspThisMo  = (new \App\Models\SafetyInspectionModel())->where('inspection_month', $month)->countAllResults();
        $activePersonnel = (new \App\Models\PersonnelModel())->where('is_archived', 0)->where('status !=', 'Inactive')->countAllResults();
        $tripCount = static fn(array $statuses) => count(array_filter($recentTrips, static fn($t) => in_array($t['status'], $statuses, true)));
        $figure = static fn(string $key, $value, string $label, string $url) => compact('key', 'value', 'label', 'url');

        // Summary tiles: a few headline figures each; the full lists are on the pages they link to.
        $deptSections = [
            ['title' => 'Facilities Monitoring', 'icon' => 'bi-building-gear', 'url' => 'facilities/status', 'figures' => [
                $figure('aircon_due', $facAir, 'Aircon units due', 'facilities/aircon'),
                $figure('waste_todo', $wastePending, 'Waste stations to weigh', 'facilities/waste'),
                $figure('building_urgent', $facCheck, 'Urgent building checks', 'facilities/buildings'),
                $figure('personnel', $activePersonnel, 'Active personnel', 'personnel'),
            ]],
            ['title' => 'Equipment Management', 'icon' => 'bi-tools', 'url' => 'tools', 'figures' => [
                $figure('borrowed', $borrowedTools, 'Tools borrowed', 'tools?filter=borrowed'),
                $figure('due_today', $dueBackToday, 'Due back today', 'tools/borrowing'),
                $figure('gps_online', $gpsOnline . '/' . $fleetStats['total'], 'Vehicles with GPS online', 'gps'),
                $figure('trips_open', $tripsOpen, 'Open trip tickets', 'travel'),
            ]],
            ['title' => 'Safety and Security', 'icon' => 'bi-shield-fill-check', 'url' => 'safety', 'figures' => [
                $figure('fire_overdue', $overdueFe, 'Fire checks overdue', 'safety'),
                $figure('inspections', $inspThisMo, 'Inspections this month', 'security-dept/inspection'),
                $figure('keys_out', $keysOut, 'Keys out', 'security-dept/keys'),
                $figure('key_scans', $scansToday, 'Key scans today', 'safety/guard-dashboard'),
            ]],
        ];
        $tripSummary = [
            $figure('trip_waiting', $tripCount(['Submitted', 'Reviewed', 'Pending']), 'Waiting for approval', 'travel'),
            $figure('trip_approved', $tripCount(['Approved']), 'Approved', 'travel'),
            $figure('trip_transit', $tripCount(['In Transit']), 'In transit', 'travel'),
            $figure('trip_done', $tripCount(['Completed']), 'Completed', 'travel'),
        ];
        // Every figure by key, so the 20-second refresh can update the numbers in place.
        $figures = array_column(array_merge($tripSummary, ...array_column($deptSections, 'figures')), 'value', 'key');

        $data = [
            'dept_sections' => $deptSections,
            'trip_summary'  => $tripSummary,
            'figures_json'  => $this->jsonForScript($figures),
            'title' => 'UBRA Monitoring Dashboard',
            'pageCss' => 'dashboard.css',
            'showTopbar' => true,
            // Time only — the date directly above it in the topbar already
            // shows the full date, so repeating it here was redundant.
            'last_updated' => date('g:i A'),
            'kpis' => [
                [
                    'label' => 'Open Items',
                    'value' => (string) $pendingRequests,
                    'meta' => "{$borrowedTools} tools · {$openWorkOrders} work orders",
                    'sub' => 'Borrowed tools + open work orders',
                    'tone' => 'tone-gold',
                    'icon' => 'bi-clipboard2-check',
                    'expand' => 'pending',
                ],
                [
                    'label' => 'Unreturned Items',
                    'value' => (string) $activeBorrowings,
                    'meta' => "{$dueBackToday} due back today",
                    'sub' => 'Tracked across campus',
                    'tone' => 'tone-neutral',
                    'icon' => 'bi-hand-index-thumb-fill',
                    'url' => 'tools?filter=borrowed',
                    'listKey' => 'activeBorrowingsList',
                ],
                [
                    'label' => 'Vehicles in Use',
                    'value' => "{$fleetStats['in_use']}/{$fleetStats['total']}",
                    'meta' => "{$fleetStats['available']} available",
                    'sub' => 'Dispatch coverage',
                    'tone' => 'tone-neutral',
                    'icon' => 'bi-truck',
                    'url' => 'vehicles?filter=inuse',
                    'listKey' => 'vehiclesInUseList',
                ],
                [
                    'label' => 'Maintenance Due',
                    'value' => (string) $maintenanceDue,
                    'meta' => "{$overdueFe} overdue",
                    'sub' => 'Immediate attention',
                    'tone' => 'tone-red',
                    'icon' => 'bi-wrench-adjustable',
                    'url' => 'safety?filter=duework',
                    'listKey' => 'maintenanceDueList',
                ],
                [
                    'label' => 'Waste Stations Done',
                    'value' => "{$wasteDone}/{$wasteTotal}",
                    'meta' => "{$wastePending} to do · {$wasteMissed} missed",
                    'sub' => 'Weighed today',
                    'tone' => $wastePending === 0 ? 'tone-green' : 'tone-gold',
                    'icon' => 'bi-recycle',
                    'url' => 'facilities/waste',
                    'listKey' => 'wasteTodoList',
                ],
                [
                    'label' => 'Buildings Covered',
                    'value' => "{$buildingCoverage['covered']}/{$buildingCoverage['total']}",
                    'meta' => 'Fire extinguisher installed',
                    'sub' => 'Campus-wide',
                    'tone' => 'tone-green',
                    'icon' => 'bi-building-check',
                    'url' => 'safety',
                    'listKey' => 'buildingsNotCoveredList',
                ],
                [
                    'label' => 'Floors Covered',
                    'value' => "{$floorCoverage['covered']}/{$floorCoverage['total']}",
                    'meta' => ($floorCoverage['total'] - $floorCoverage['covered']) . ' floors need one',
                    'sub' => 'Per-floor, campus-wide',
                    'tone' => $floorCoverage['covered'] === $floorCoverage['total'] ? 'tone-green' : 'tone-gold',
                    'icon' => 'bi-layers-half',
                    'url' => 'safety',
                    'listKey' => 'floorsNotCoveredList',
                ],
            ],
            'pending_tools_json' => $this->jsonForScript($borrowedToolsList),
            'pending_workorders_json' => $this->jsonForScript(array_map(fn($w) => [
                'id'       => $w['wo_number'],
                'issue'    => $w['issue'],
                'loc'      => $w['location'],
                'priority' => $w['priority'],
            ], $openWorkOrdersList)),
            'active_borrowings_json'   => $this->jsonForScript($activeBorrowingsList),
            'vehicles_inuse_json'      => $this->jsonForScript($vehiclesInUseList),
            'maintenance_due_json'     => $this->jsonForScript($maintenanceDueList),
            'waste_todo_json' => $this->jsonForScript($wasteTodoList),
            'buildings_not_covered_json' => $this->jsonForScript(array_map(fn($b) => [
                'title'    => $b,
                'subtitle' => 'No fire extinguisher recorded yet',
            ], array_values(array_diff(FireExtinguisherModel::BUILDINGS, array_unique(array_column($fireModel->getBuildingCounts(), 'location')))))),
            'floors_not_covered_json' => $this->jsonForScript(array_map(fn($m) => [
                'title'    => $m['building'],
                'subtitle' => $m['floor'] . ' — no fire extinguisher recorded yet',
            ], $floorCoverage['missing'])),
            'activity' => $activity,
            'activity_json' => $this->jsonForScript($activity),
        ];

        return $data;
    }
}
