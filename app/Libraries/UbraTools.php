<?php

namespace App\Libraries;

/**
 * Read-only lookups Mr. UBRA can call while answering ("which aircon units are due?", "who borrowed the drill?").
 * The model only sees the snapshot of totals in its instructions; these let it fetch the actual rows when a
 * question needs names, dates or units.
 *
 * Every lookup is read-only, returns at most MAX_ROWS rows, and is offered only to the roles listed in ACCESS,
 * so a department account can never look up another department's records. Contact numbers and emails are
 * never returned.
 */
class UbraTools
{
    private const MAX_ROWS = 20; // keeps each answer within the free-tier token budget

    /** Lookup name => roles that may use it ('administrator' may use every lookup). */
    private const ACCESS = [
        'list_aircon_units'       => ['facilities'],
        'list_supplies'           => ['facilities', 'janitorial', 'tools'],
        'list_repair_requests'    => ['facilities'],
        'list_waste_today'        => ['facilities', 'janitorial'],
        'list_cleaning_shifts'    => ['facilities', 'janitorial'],
        'list_fire_safety'        => ['security', 'safety'],
        'maintenance_forecast'    => ['security', 'safety'],
        'list_pms_tasks'          => ['facilities', 'security', 'safety'],
        'list_safety_inspections' => ['security'],
        'list_borrowed_keys'      => ['security'],
        'list_vehicles'           => ['security', 'assets'],
        'list_trip_tickets'       => ['security', 'assets'],
        'list_motor_pool_orders'  => ['assets'],
        'list_borrowed_items'     => ['tools', 'sports'],
        'list_equipment'          => ['tools', 'sports'],
        'search_personnel'        => ['facilities', 'janitorial', 'security'],
    ];

    private string $role;
    private \CodeIgniter\Database\BaseConnection $db;

    public function __construct(string $role)
    {
        $this->role = strtolower(trim($role));
        $this->db   = db_connect();
    }

    /** Lookups this role may call, as [name, description, JSON-schema parameters]. */
    public function definitions(): array
    {
        $all = [
            ['list_aircon_units', 'Aircon units with building, floor, condition, last cleaning and next schedule.', [
                'filter'   => ['type' => 'string', 'enum' => ['due', 'needs_cleaning', 'not_working', 'all'], 'description' => 'due = next cleaning within 7 days or overdue'],
                'building' => ['type' => 'string', 'description' => 'Optional building name or part of it'],
            ]],
            ['list_supplies', 'Supplies and materials with stock and reorder level.', [
                'filter' => ['type' => 'string', 'enum' => ['low', 'out', 'all'], 'description' => 'low = at or below reorder level'],
            ]],
            ['list_repair_requests', 'Facilities repair requests (work orders) with building, priority, status and date.', [
                'status' => ['type' => 'string', 'enum' => ['open', 'urgent', 'completed', 'all'], 'description' => 'open = not completed'],
            ]],
            ['list_waste_today', 'Waste Watch stations with today\'s weigh-in status (Done / To do) and kg per bin.', []],
            ['list_cleaning_shifts', 'Janitorial shift assignments: staff, zone, floor, shift time and status.', [
                'date' => ['type' => 'string', 'description' => 'YYYY-MM-DD; default today'],
            ]],
            ['list_fire_safety', 'Fire extinguishers or other safety equipment (alarms, smoke detectors, exit signs) by status and dates.', [
                'kind'     => ['type' => 'string', 'enum' => ['extinguishers', 'other_equipment']],
                'filter'   => ['type' => 'string', 'enum' => ['expired', 'inspection_due', 'problem', 'all'], 'description' => 'expired = past expiry; inspection_due = next check within 30 days or overdue; problem = defective, missing or needs repair'],
                'building' => ['type' => 'string', 'description' => 'Optional building name or part of it'],
            ]],
            ['maintenance_forecast', 'Prediction and analysis of replaceable safety equipment (expired, expiring in 30 / 90 days and 12 months, by month, priority buildings, replacements done) and of the PMS preventive maintenance schedule, with recommendations.', []],
            ['list_pms_tasks', 'PMS preventive maintenance tasks with how often they repeat, next due date and assignee, and the latest completed ones.', []],
            ['list_safety_inspections', 'Monthly building safety inspection results, plus buildings not yet inspected that month.', [
                'month' => ['type' => 'string', 'description' => 'YYYY-MM; default this month'],
            ]],
            ['list_borrowed_keys', 'Keys currently lent out by the guard: key, borrower, department and time out.', []],
            ['list_vehicles', 'Vehicles with plate, type, driver, availability and GPS status.', [
                'filter' => ['type' => 'string', 'enum' => ['all', 'available', 'in_use', 'gps_offline', 'maintenance']],
            ]],
            ['list_trip_tickets', 'Trip tickets with requester, destination, date, times, vehicle, driver and status.', [
                'date'   => ['type' => 'string', 'description' => 'YYYY-MM-DD; omit for upcoming and open trips'],
                'status' => ['type' => 'string', 'description' => 'Optional: Submitted, Reviewed, Approved, In Transit, Completed, Rejected or Cancelled'],
            ]],
            ['list_motor_pool_orders', 'Motor pool work orders with vehicle, issue, priority, status and assignee.', [
                'status' => ['type' => 'string', 'enum' => ['open', 'urgent', 'completed', 'all']],
            ]],
            ['list_borrowed_items', 'Equipment currently borrowed: item, code, borrower, department, borrowed and due dates.', [
                'overdue_only' => ['type' => 'boolean'],
                'category'     => ['type' => 'string', 'description' => 'Optional: Power Tools, Tools, Sports Equipment, IT Equipment, Media Studio, Janitorial'],
            ]],
            ['list_equipment', 'Equipment records: name, code, category, location, condition and availability.', [
                'search'    => ['type' => 'string', 'description' => 'Optional name or code'],
                'condition' => ['type' => 'string', 'description' => 'Optional, e.g. Poor or Good'],
                'category'  => ['type' => 'string'],
            ]],
            ['search_personnel', 'Find staff by name or position: employee ID, name, position, department and status.', [
                'query' => ['type' => 'string', 'description' => 'Name or position, e.g. "driver" or "Santos"'],
            ]],
        ];

        $out = [];
        foreach ($all as [$name, $description, $props]) {
            if ($this->allowed($name)) {
                $out[] = ['name' => $name, 'description' => $description, 'parameters' => ['type' => 'object', 'properties' => (object) $props]];
            }
        }

        return $out;
    }

    public function allowed(string $name): bool
    {
        return isset(self::ACCESS[$name]) && ($this->role === 'administrator' || in_array($this->role, self::ACCESS[$name], true));
    }

    /** Runs one lookup and returns a JSON string for the model. */
    public function run(string $name, array $args): string
    {
        if (!$this->allowed($name) || !method_exists($this, $name)) {
            return json_encode(['error' => 'This lookup is not available for this account.']);
        }
        try {
            return json_encode($this->{$name}($args), JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        } catch (\Throwable $e) {
            log_message('error', 'Mr. UBRA lookup {name} failed: {msg}', ['name' => $name, 'msg' => $e->getMessage()]);
            return json_encode(['error' => 'The lookup failed. Suggest checking the page in UBRA instead.']);
        }
    }

    // ---- helpers --------------------------------------------------------------------------------

    /** Rows capped at MAX_ROWS, with the real total so the model can say "and N more". */
    private function rows(\CodeIgniter\Database\BaseBuilder $q): array
    {
        $total = (clone $q)->countAllResults(false);
        $rows  = $q->limit(self::MAX_ROWS)->get()->getResultArray();

        return ['total' => $total, 'shown' => count($rows), 'rows' => $rows]
            + ($total > count($rows) ? ['note' => 'Only the first ' . count($rows) . ' are listed; the full list is on the page in UBRA.'] : []);
    }

    private function str(array $a, string $k): string
    {
        return trim((string) ($a[$k] ?? ''));
    }

    private function validDate(string $d): ?string
    {
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) && strtotime($d) ? $d : null;
    }

    /** Tool categories this role may see in Equipment lookups (null = all). */
    private function equipmentCategories(): ?array
    {
        return $this->role === 'sports' ? ['Sports Equipment'] : null;
    }

    // ---- lookups --------------------------------------------------------------------------------

    private function list_aircon_units(array $a): array
    {
        $q = $this->db->table('aircon_units')->select('unit_name, location AS building, floor, condition_status, last_cleaning, next_schedule, assigned_tech')
            ->orderBy('next_schedule', 'ASC');
        match ($this->str($a, 'filter')) {
            'due'            => $q->where('next_schedule <=', date('Y-m-d', strtotime('+7 days'))),
            'needs_cleaning' => $q->where('condition_status', 'Needs Cleaning'),
            'not_working'    => $q->where('condition_status', 'Not Working'),
            default          => null,
        };
        if ($b = $this->str($a, 'building')) $q->like('location', $b);

        return $this->rows($q) + ['today' => date('Y-m-d')];
    }

    private function list_supplies(array $a): array
    {
        $filter = $this->str($a, 'filter');
        if ($this->role === 'tools') {
            $q = $this->db->table('tools')->select('asset_name AS item, asset_code AS code, current_stock, reorder_threshold, unit, location')
                ->where('category', 'Consumable')->where('is_archived', 0)->orderBy('current_stock', 'ASC');
        } else {
            $q = $this->db->table('consumable_inventory')->select('item_name AS item, category, current_stock, reorder_threshold, unit, building, floor, last_refill')
                ->where('department', 'Facilities')->orderBy('current_stock', 'ASC');
        }
        if ($filter === 'out') $q->where('current_stock <=', 0);
        if ($filter === 'low') $q->where('current_stock <= reorder_threshold', null, false);

        return $this->rows($q);
    }

    private function list_repair_requests(array $a): array
    {
        $q = $this->db->table('work_orders')->select('title, building, floor, priority, status, requested_by, created_at, completed_at')->orderBy('created_at', 'DESC');
        match ($this->str($a, 'status') ?: 'open') {
            'open'      => $q->where('status !=', 'Completed'),
            'urgent'    => $q->where('status !=', 'Completed')->where('priority', 'Urgent'),
            'completed' => $q->where('status', 'Completed'),
            default     => null,
        };

        return $this->rows($q);
    }

    private function list_waste_today(array $a): array
    {
        $today = date('Y-m-d');
        $rows  = $this->db->query(
            'SELECT s.building, s.location, l.non_bio_kg, l.bio_kg, l.hazardous_kg, l.checked_by,
                    CASE WHEN l.id IS NULL THEN "To do" ELSE "Done" END AS status
               FROM waste_stations s
               LEFT JOIN waste_logs l ON l.station_id = s.id AND l.log_date = ?
              WHERE s.is_archived = 0
              ORDER BY status DESC, s.building LIMIT ' . self::MAX_ROWS, [$today])->getResultArray();

        return ['date' => $today, 'hazardous_limit_kg_per_station' => \App\Controllers\WasteController::HAZARD_LIMIT_KG, 'rows' => $rows];
    }

    private function list_cleaning_shifts(array $a): array
    {
        $date = $this->validDate($this->str($a, 'date')) ?? date('Y-m-d');
        $q    = $this->db->table('janitorial_assignments')->select('staff_name, assigned_zone, floor, shift_start, shift_end, status, priority')
            ->where('date_assigned', $date)->orderBy('shift_start', 'ASC');

        return $this->rows($q) + ['date' => $date];
    }

    private function list_fire_safety(array $a): array
    {
        $filter = $this->str($a, 'filter') ?: 'all';
        $today  = date('Y-m-d');
        $soon   = date('Y-m-d', strtotime('+30 days'));
        $b      = $this->str($a, 'building');

        if ($this->str($a, 'kind') === 'other_equipment') {
            $q = $this->db->table('safety_equipment')->select('equipment_type, code, building, floor, location_note, status, last_checked, next_check, expires_on')->orderBy('next_check', 'ASC');
            match ($filter) {
                'expired'        => $q->where('expires_on <', $today),
                'inspection_due' => $q->where('next_check <=', $soon),
                'problem'        => $q->where('status !=', 'Working'),
                default          => null,
            };
            if ($b) $q->like('building', $b);
        } else {
            $q = $this->db->table('fire_extinguishers')->select('unit_id, type, location AS building, floor, status, last_inspection, next_due, expires_on')->orderBy('expires_on', 'ASC');
            match ($filter) {
                'expired'        => $q->where('expires_on <', $today),
                'inspection_due' => $q->where('next_due <=', $soon),
                'problem'        => $q->whereIn('status', ['Defective', 'Missing']),
                default          => null,
            };
            if ($b) $q->like('location', $b);
        }

        return $this->rows($q) + ['today' => $today];
    }

    private function maintenance_forecast(array $a): array
    {
        return MaintenanceForecast::build();
    }

    private function list_pms_tasks(array $a): array
    {
        $q = $this->db->table('pms_schedules')->select('title, area, every_count, every_unit, next_due, assigned_to')->orderBy('next_due', 'ASC');

        return $this->rows($q) + [
            'recently_done' => $this->db->table('pms_logs')->select('title, area, due_on, done_on, done_by')->orderBy('id', 'DESC')->limit(10)->get()->getResultArray(),
            'today'         => date('Y-m-d'),
        ];
    }

    private function list_safety_inspections(array $a): array
    {
        $month = preg_match('/^\d{4}-\d{2}$/', $this->str($a, 'month')) ? $this->str($a, 'month') : date('Y-m');
        $done  = $this->db->table('safety_inspections')->select('building, safety_status, remarks, inspected_by, inspected_at')
            ->where('inspection_month', $month)->orderBy('safety_status', 'DESC')->limit(self::MAX_ROWS)->get()->getResultArray();
        $seen  = array_map('strtolower', array_column($done, 'building'));
        // Same building list the Safety Inspection page uses.
        $notInspected = array_values(array_filter(\App\Models\FireExtinguisherModel::BUILDINGS, static fn($x) => !in_array(strtolower((string) $x), $seen, true)));

        return ['month' => $month, 'inspected' => $done, 'buildings_not_inspected' => $notInspected];
    }

    private function list_borrowed_keys(array $a): array
    {
        $q = $this->db->table('key_borrow_logs')->select('key_item, full_name AS borrower, department, scan_out AS time_out, guard_on_duty')
            ->where('status !=', 'Returned')->orderBy('scan_out', 'ASC');

        return $this->rows($q);
    }

    private function list_vehicles(array $a): array
    {
        $q = $this->db->table('vehicles v')->select('v.vehicle_name, v.plate_no, v.type, p.full_name AS driver, v.availability, v.gps_status, v.inspection_status')
            ->join('personnel p', 'p.id = v.driver_id', 'left')->where('v.is_archived', 0)->orderBy('v.vehicle_name');
        match ($this->str($a, 'filter')) {
            'available'   => $q->where('v.availability', 'Available'),
            'in_use'      => $q->where('v.availability', 'In Use'),
            'gps_offline' => $q->where('v.gps_status !=', 'Online'),
            'maintenance' => $q->where('v.availability', 'Maintenance'),
            default       => null,
        };

        return $this->rows($q);
    }

    private function list_trip_tickets(array $a): array
    {
        $q = $this->db->table('travel_requests t')
            ->select('t.trip_id, r.full_name AS requester, t.destination, t.purpose, t.travel_date, t.departure_time, t.return_time, v.plate_no AS vehicle, p.full_name AS driver, t.status')
            ->join('personnel r', 'r.id = t.requester_id', 'left')
            ->join('personnel p', 'p.id = t.assigned_driver_id', 'left')
            ->join('vehicles v', 'v.id = t.assigned_vehicle_id', 'left')
            ->where('t.is_archived', 0)->orderBy('t.travel_date', 'ASC')->orderBy('t.departure_time', 'ASC');
        if ($d = $this->validDate($this->str($a, 'date'))) {
            $q->where('t.travel_date', $d);
        } elseif (!$this->str($a, 'status')) {
            $q->groupStart()->where('t.travel_date >=', date('Y-m-d'))->orWhereIn('t.status', ['Submitted', 'Reviewed', 'Approved', 'In Transit'])->groupEnd();
        }
        if ($s = $this->str($a, 'status')) $q->where('t.status', $s);

        return $this->rows($q) + ['today' => date('Y-m-d')];
    }

    private function list_motor_pool_orders(array $a): array
    {
        $q = $this->db->table('motorpool_work_orders w')
            ->select('w.wo_number, w.wo_type, v.plate_no AS vehicle, w.issue, w.priority, w.status, w.assigned_to, w.created_at, w.completed_at')
            ->join('vehicles v', 'v.id = w.vehicle_id', 'left')->orderBy('w.created_at', 'DESC');
        match ($this->str($a, 'status') ?: 'open') {
            'open'      => $q->whereIn('w.status', ['Pending', 'In Progress']),
            'urgent'    => $q->whereIn('w.status', ['Pending', 'In Progress'])->where('w.priority', 'Urgent'),
            'completed' => $q->where('w.status', 'Completed'),
            default     => null,
        };

        return $this->rows($q);
    }

    private function list_borrowed_items(array $a): array
    {
        $q = $this->db->table('borrow_records b')
            ->select('t.asset_name AS item, t.asset_code AS code, t.category, b.quantity, b.borrower, b.department, b.borrowed_date, b.expected_return')
            ->join('tools t', 't.id = b.tool_id')->where('b.status', 'Borrowed')->where('b.is_archived', 0)->orderBy('b.expected_return', 'ASC');
        if (!empty($a['overdue_only'])) $q->where('b.expected_return <', date('Y-m-d'));
        if ($cats = $this->equipmentCategories()) {
            $q->whereIn('t.category', $cats);
        } elseif ($c = $this->str($a, 'category')) {
            $q->where('t.category', $c);
        }

        return $this->rows($q) + ['today' => date('Y-m-d')];
    }

    private function list_equipment(array $a): array
    {
        $q = $this->db->table('tools')->select('asset_name AS item, asset_code AS code, category, location, custodian, condition_status, availability')
            ->where('is_archived', 0)->orderBy('asset_name');
        if ($s = $this->str($a, 'search')) $q->groupStart()->like('asset_name', $s)->orLike('asset_code', $s)->groupEnd();
        if ($c = $this->str($a, 'condition')) $q->where('condition_status', $c);
        if ($cats = $this->equipmentCategories()) {
            $q->whereIn('category', $cats);
        } elseif ($c = $this->str($a, 'category')) {
            $q->where('category', $c);
        }

        return $this->rows($q);
    }

    private function search_personnel(array $a): array
    {
        $q = $this->db->table('personnel p')->select('p.emp_id, p.full_name, p.position, d.name AS department, p.status')
            ->join('departments d', 'd.id = p.department_id', 'left')->where('p.is_archived', 0)->orderBy('p.full_name');
        if ($s = $this->str($a, 'query')) $q->groupStart()->like('p.full_name', $s)->orLike('p.position', $s)->groupEnd();

        // Category-limited roles (e.g. Janitorial, Security) only see their own personnel categories:
        // narrowed in SQL by the category keywords, then checked with the same rule the Personnel pages use.
        $categories = PersonnelScope::categoriesFor($this->role);
        if ($categories === null) {
            return $this->rows($q);
        }
        $q->groupStart();
        foreach ($categories as $category) {
            foreach (PersonnelScope::CATEGORY_KEYWORDS[$category] ?? [] as $kw) {
                $q->orLike('p.position', $kw);
            }
        }
        $q->groupEnd();
        $rows = array_values(array_filter($q->limit(200)->get()->getResultArray(), fn($r) => PersonnelScope::allowsPosition($this->role, $r['position'])));

        return ['total' => count($rows), 'shown' => min(count($rows), self::MAX_ROWS), 'rows' => array_slice($rows, 0, self::MAX_ROWS)];
    }
}
