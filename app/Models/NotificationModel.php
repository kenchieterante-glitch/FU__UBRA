<?php
namespace App\Models;
use CodeIgniter\Model;

class NotificationModel extends Model
{
    protected $table         = 'notifications';
    protected $primaryKey    = 'id';
    protected $useTimestamps = false;
    protected $allowedFields = [
        'category', 'description', 'recipient', 'priority', 'status', 'channel', 'is_read', 'read_at', 'created_at'
    ];

    /** A notification is either Active (still needs action) or Inactive (dealt with). */
    public const STATUS_ACTIVE   = 'Active';
    public const STATUS_INACTIVE = 'Inactive';

    // Statuses older records may still carry: these all mean "waiting for action".
    private const ACTIVE_LIKE = ['active', 'pending', 'notified', ''];

    public static function isActiveStatus(?string $status): bool
    {
        return in_array(strtolower(trim((string) $status)), self::ACTIVE_LIKE, true);
    }

    /** Active, Inactive, or Draft (a message still being written, not yet an alert). */
    public static function normalizeStatus(?string $status): string
    {
        if (strtolower(trim((string) $status)) === 'draft') {
            return 'Draft';
        }
        return self::isActiveStatus($status) ? self::STATUS_ACTIVE : self::STATUS_INACTIVE;
    }

    // Settings > Notifications switches: which categories each one shows or hides.
    public const TYPE_TOGGLES = [
        'notif_maintenance' => ['Maintenance Scheduled', 'Aircon Needs Cleaning', 'Air-Con Cleaning', 'Aircon Unit Registered',
                                'Fire Extinguisher Expiring Soon', 'Fire Extinguisher Installed', 'Motor Pool Work Order',
                                'Equipment Needs Repair', 'Vehicle Service Due', 'Preventive Maintenance Due'],
        'notif_replacement' => ['Safety Equipment Replacement'],
        'notif_vehicle'     => ['Vehicle Inspection', 'Vehicle Expiry', 'Trip Ticket Request', 'Trip Ticket Assignment', 'Travel Reminder'],
        'notif_janitorial'  => ['Janitorial Assignment', 'Cleaning Scheduled', 'Urgent Cleaning Scheduled', 'Consumable Low Stock'],
        'notif_asset'       => ['Tool Borrowed', 'Tool Due Soon', 'Tool Overdue', 'Sports Equipment Borrowed',
                                'Sports Equipment Due Soon', 'Sports Equipment Overdue'],
    ];

    public const REPLACEMENT_CATEGORY = 'Safety Equipment Replacement';

    private static ?array $hiddenCategories = null;

    /** Categories switched off in Settings > Notifications. */
    public static function hiddenCategories(): array
    {
        if (self::$hiddenCategories !== null) {
            return self::$hiddenCategories;
        }
        $hidden = [];
        try {
            $rows = db_connect()->table('system_settings')->whereIn('setting_key', array_keys(self::TYPE_TOGGLES))->get()->getResultArray();
            foreach ($rows as $r) {
                if ((string) $r['setting_value'] === '0') {
                    $hidden = array_merge($hidden, self::TYPE_TOGGLES[$r['setting_key']]);
                }
            }
        } catch (\Throwable $e) {
            // no settings yet: everything stays visible
        }
        return self::$hiddenCategories = $hidden;
    }

    // Category -> module, matching the same mapping the Notification Center
    // view uses to route a row click to its owning page. Shared single
    // source of truth for scoping notifications to a restricted role's
    // sidebar, used by both NotificationController and the topbar badge
    // in layouts/main.php.
    public const CATEGORY_MODULE = [
        'Vehicle Inspection'               => 'vehicles',
        'Vehicle Expiry'                   => 'vehicles',
        'Trip Ticket Request'              => 'vehicles',
        'Trip Ticket Assignment'           => 'vehicles',
        'Travel Reminder'                  => 'vehicles',
        'Vehicle Service Due'              => 'motorpool',
        'Motor Pool Work Order'            => 'motorpool',
        'Equipment Needs Repair'           => 'motorpool',
        'Sports Equipment Borrowed'        => 'sports',
        'Sports Equipment Overdue'         => 'sports',
        'Sports Equipment Needs Repair'    => 'sports',
        'Inventory Low Stock'              => 'tools',
        'Tool Borrowed'                    => 'tools',
        'Tool Due Soon'                    => 'tools',
        'Tool Overdue'                     => 'tools',
        'Sports Equipment Due Soon'        => 'sports',
        'Hazardous Waste Alert'            => 'waste',
        'Janitorial Assignment'            => 'janitorial',
        'Cleaning Scheduled'               => 'janitorial',
        'Urgent Cleaning Scheduled'        => 'janitorial',
        'Consumable Low Stock'             => 'janitorial',
        'Air-Con Cleaning'                 => 'aircon',
        'Fire Extinguisher Installed'      => 'firesafety',
        'Fire Extinguisher Expiring Soon'  => 'firesafety',
        'Safety Equipment Replacement'     => 'firesafety',
        'Preventive Maintenance Due'       => 'safety',
        'Aircon Unit Registered'           => 'aircon',
        'Aircon Needs Cleaning'            => 'aircon',
        'Maintenance Scheduled'            => 'safety',
        'Job Order Expiring Soon'          => 'personnel',
        'Job Order Expired'                => 'personnel',
        'Contract Expiring Soon'           => 'personnel',
        'Contract Expired'                 => 'personnel',
        'Personnel Document Incomplete'    => 'personnel',
    ];

    // Notification category -> [main category, type]; same three-category grouping as the Report Center and the dashboard.
    public const CATEGORY_GROUP = [
        'Air-Con Cleaning'                => ['Facilities', 'Repairs & Aircon'],
        'Aircon Unit Registered'          => ['Facilities', 'Repairs & Aircon'],
        'Aircon Needs Cleaning'           => ['Facilities', 'Repairs & Aircon'],
        'Maintenance Scheduled'           => ['Facilities', 'Repairs & Aircon'],
        'Janitorial Assignment'           => ['Facilities', 'Janitorial'],
        'Cleaning Scheduled'              => ['Facilities', 'Janitorial'],
        'Urgent Cleaning Scheduled'       => ['Facilities', 'Janitorial'],
        'Consumable Low Stock'            => ['Facilities', 'Janitorial'],
        'Hazardous Waste Alert'           => ['Facilities', 'Waste Watch'],
        'Sports Equipment Borrowed'       => ['Facilities', 'Sports'],
        'Sports Equipment Overdue'        => ['Facilities', 'Sports'],
        'Sports Equipment Due Soon'       => ['Facilities', 'Sports'],
        'Sports Equipment Needs Repair'   => ['Facilities', 'Sports'],
        'Job Order Expiring Soon'         => ['Facilities', 'Personnel'],
        'Job Order Expired'               => ['Facilities', 'Personnel'],
        'Contract Expiring Soon'          => ['Facilities', 'Personnel'],
        'Contract Expired'                => ['Facilities', 'Personnel'],
        'Personnel Document Incomplete'   => ['Facilities', 'Personnel'],
        'Inventory Low Stock'             => ['Equipment', 'Tools'],
        'Tool Borrowed'                   => ['Equipment', 'Tools'],
        'Tool Due Soon'                   => ['Equipment', 'Tools'],
        'Tool Overdue'                    => ['Equipment', 'Tools'],
        'Vehicle Inspection'              => ['Equipment', 'Vehicle'],
        'Vehicle Expiry'                  => ['Equipment', 'Vehicle'],
        'Trip Ticket Request'             => ['Equipment', 'Vehicle'],
        'Trip Ticket Assignment'          => ['Equipment', 'Vehicle'],
        'Travel Reminder'                 => ['Equipment', 'Vehicle'],
        'Vehicle Service Due'             => ['Equipment', 'Motor Pool'],
        'Motor Pool Work Order'           => ['Equipment', 'Motor Pool'],
        'Equipment Needs Repair'          => ['Equipment', 'Motor Pool'],
        'Fire Extinguisher Installed'     => ['Safety and Security', 'Fire Safety'],
        'Fire Extinguisher Expiring Soon' => ['Safety and Security', 'Fire Safety'],
        'Safety Equipment Replacement'    => ['Safety and Security', 'Fire Safety'],
        'Preventive Maintenance Due'      => ['Facilities', 'Repairs & Aircon'],
    ];

    // Only roles with a restricted sidebar are scoped here — everyone else
    // (Administrator — the only "general", unfiltered view of the log — and
    // any other existing role) keeps seeing everything, unchanged.
    public static function allowedModulesForRole(string $role): ?array
    {
        return match (strtolower($role)) {
            'facilities' => ['tools', 'personnel', 'aircon', 'safety', 'waste'],
            // Safety & Security also covers Vehicle Management (vehicle list, GPS, trip tickets), so vehicle and trip notifications come here too.
            'security'   => ['firesafety', 'vehicles'],
            // Asset Acquisition and Monitoring: vehicles, trips and the motor pool.
            'assets'     => ['vehicles', 'motorpool'],
            // Sports Equipment Monitoring: only sports equipment notifications.
            'sports'     => ['sports'],
            // Tools Head = the Equipment / "Maintenance" office —
            // only its own inventory/borrow notifications.
            'tools'      => ['tools'],
            'janitorial' => ['janitorial', 'waste'],
            'safety'     => ['safety', 'firesafety', 'aircon'],
            'guard'      => ['guard'], // nothing is routed to the guard account yet
            'personnel & tools' => ['personnel', 'tools'],
            default      => null,
        };
    }

    // A notification whose category isn't in CATEGORY_MODULE (general/
    // unclassified, e.g. a hand-composed draft) is always kept rather than
    // silently hidden.
    public static function scopeToRole(array $rows, string $role): array
    {
        // Types switched off in Settings are left out for everyone.
        $hidden = self::hiddenCategories();
        if ($hidden) {
            $rows = array_values(array_filter($rows, fn($n) => !in_array($n['category'] ?? '', $hidden, true)));
        }

        $allowed = self::allowedModulesForRole($role);
        if ($allowed === null) {
            return $rows;
        }

        return array_values(array_filter($rows, function ($n) use ($allowed) {
            $module = self::CATEGORY_MODULE[$n['category'] ?? ''] ?? null;
            return $module === null || in_array($module, $allowed, true);
        }));
    }

    /**
     * Has this alert already been raised? True while one is still Active, or if one was raised in the
     * last 7 days (so verifying an alert does not bring the same one straight back on the next check).
     * $needle is matched inside the description, or must equal it when $exact is set.
     */
    public function alreadyRaised(string $category, string $needle, bool $exact = false): bool
    {
        $b = $this->where('category', $category);
        $exact ? $b->where('description', $needle) : $b->like('description', $needle);

        return $b->groupStart()
                    ->whereIn('status', ['Active', 'Pending', 'Notified', ''])
                    ->orWhere('created_at >=', date('Y-m-d H:i:s', strtotime('-7 days')))
                 ->groupEnd()
                 ->countAllResults() > 0;
    }

    /**
     * Inserts a notification unless an identical unread one (same category +
     * description) is already waiting, so repeated syncs / re-scans don't
     * pile up duplicates.
     */
    public function notifyOnce(string $category, string $description, string $recipient, string $priority, string $status = 'Active'): void
    {
        if ($this->alreadyRaised($category, $description, true)) {
            return;
        }

        $this->insert([
            'category'    => $category,
            'description' => $description,
            'recipient'   => $recipient,
            'priority'    => $priority,
            'status'      => $status,
            'channel'     => 'system',
            'is_read'     => 0,
            'created_at'  => date('Y-m-d H:i:s'),
        ]);
    }

    /**
     * "Consumable Low Stock" alert (CRITICAL at zero, MODERATE at/below the
     * reorder threshold). No-op while stock is still above the threshold.
     * Shared by every path that can lower consumable stock — the mobile
     * app's stock report and scan-borrow — so they all raise the same alert.
     */
    public function notifyLowStock(string $itemName, float $qty, float $threshold, string $unit, string $note = ''): void
    {
        if ($qty > $threshold) {
            return;
        }

        $state = $qty <= 0 ? 'is out of stock' : 'is running low';
        $this->notifyOnce(
            'Consumable Low Stock',
            "{$itemName} {$state}{$note} — {$qty} {$unit} left, reorder threshold is {$threshold} {$unit}.",
            'Facilities Team',
            $qty <= 0 ? 'CRITICAL' : 'MODERATE'
        );
    }

    /** Sports Equipment Monitoring alerts (borrowed / overdue / needs repair). */
    public function notifySports(string $category, string $description, string $priority = 'ROUTINE'): void
    {
        $this->notifyOnce($category, $description, 'Sports Equipment Office', $priority);
    }

    /**
     * Raises "Sports Equipment Overdue" for every open sports borrow past its
     * due date. The description is stable per borrow (it names the due
     * date, not "N days ago") so notifyOnce() raises it once, not daily.
     */
    public function syncSportsOverdue(): void
    {
        $rows = db_connect()->query(
            "SELECT t.asset_name, b.borrower, b.department, b.expected_return
               FROM borrow_records b JOIN tools t ON t.id = b.tool_id
              WHERE t.category = 'Sports Equipment' AND b.status = 'Borrowed' AND b.is_archived = 0
                AND b.expected_return IS NOT NULL AND b.expected_return < CURDATE()"
        )->getResultArray();

        foreach ($rows as $r) {
            $who = ($r['borrower'] ?: 'an unrecorded borrower') . ($r['department'] ? " ({$r['department']})" : '');
            $this->notifySports(
                'Sports Equipment Overdue',
                "{$r['asset_name']} was due back on " . date('M j, Y', strtotime($r['expected_return'])) . " — borrowed by {$who}.",
                'CRITICAL'
            );
        }
    }

    /** How many days ahead to warn about safety equipment (Settings > Notifications). 30 unless changed. */
    public static function replacementLeadDays(): int
    {
        try {
            $row = db_connect()->table('system_settings')->where('setting_key', 'replace_alert_days')->get()->getRowArray();
        } catch (\Throwable $e) {
            $row = null;
        }

        return $row ? max(1, min(365, (int) $row['setting_value'])) : 30;
    }

    /**
     * Safety equipment that has passed, or is close to, its replacement date. One alert per building,
     * kept up to date, so a hundred items do not become a hundred alerts.
     */
    public function syncReplacementAlerts(): void
    {
        $cache = cache();
        if ($cache->get('replacement_sync_ran') || in_array(self::REPLACEMENT_CATEGORY, self::hiddenCategories(), true)) {
            return;
        }
        $cache->save('replacement_sync_ran', 1, 300);

        try {
            $items = (new \App\Controllers\SecurityDeptController())->equipmentRows();
        } catch (\Throwable $e) {
            log_message('error', 'Replacement alerts: ' . $e->getMessage());
            return;
        }

        $days  = self::replacementLeadDays();
        $today = date('Y-m-d');
        $limit = date('Y-m-d', strtotime("+{$days} days"));
        $byBuilding = [];
        foreach ($items as $item) {
            $date = $item['expires'] ?? null;
            if (!$date || $date > $limit) continue;
            $when = $date < $today ? 'expired' : 'soon';
            $building = $item['building'] ?: 'Unknown building';
            // the same building may be typed with different capitals
            $key = strtolower(trim($building));
            $byBuilding[$key]['name'] ??= $building;
            $byBuilding[$key][$when][] = $item['type'];
        }

        $list = fn(array $types) => implode(', ', array_map(fn($type, $n) => "{$n} {$type}", array_keys(array_count_values($types)), array_count_values($types)));
        foreach ($byBuilding as $found) {
            $building = $found['name'];
            $parts = [];
            if (!empty($found['expired'])) $parts[] = 'replace now: ' . $list($found['expired']);
            if (!empty($found['soon']))    $parts[] = "due within {$days} days: " . $list($found['soon']);
            $text = "{$building}: " . implode('; ', $parts) . '.';
            $priority = empty($found['expired']) ? 'MODERATE' : 'CRITICAL';

            $open = $this->where('category', self::REPLACEMENT_CATEGORY)->like('description', "{$building}:", 'after')
                         ->whereIn('status', ['Active', 'Pending', 'Notified', ''])->first();
            if ($open) {
                if ($open['description'] !== $text) $this->update($open['id'], ['description' => $text, 'priority' => $priority]);
                continue;
            }
            $this->notifyOnce(self::REPLACEMENT_CATEGORY, $text, 'Safety Team', $priority);
        }

        // A building with nothing left to replace has its alert closed.
        foreach ($this->where('category', self::REPLACEMENT_CATEGORY)->whereIn('status', ['Active', 'Pending', 'Notified', ''])->findAll() as $alert) {
            if (!isset($byBuilding[strtolower(explode(':', $alert['description'], 2)[0])])) $this->update($alert['id'], ['status' => self::STATUS_INACTIVE]);
        }
    }

    /** One alert per PMS task that is due soon or overdue; closed once the task is done, changed or deleted. */
    public function syncPmsAlerts(): void
    {
        $cache = cache();
        if ($cache->get('pms_sync_ran') || in_array('Preventive Maintenance Due', self::hiddenCategories(), true)) {
            return;
        }
        $cache->save('pms_sync_ran', 1, 300);

        try {
            $tasks = db_connect()->table('pms_schedules')->get()->getResultArray();
        } catch (\Throwable $e) {
            return; // the table is not there yet (migration not run)
        }

        $today = date('Y-m-d');
        $current = [];
        foreach ($tasks as $t) {
            if ($t['next_due'] > date('Y-m-d', strtotime("+{$t['remind_days']} days"))) continue;
            $where = $t['area'] ? " ({$t['area']})" : '';
            $due = date('M j, Y', strtotime($t['next_due']));
            $text = "PMS: {$t['title']}{$where} " . ($t['next_due'] < $today ? "was due on {$due}." : "is due on {$due}.");
            $current[$text] = true;
            $this->notifyOnce('Preventive Maintenance Due', $text, 'Maintenance Team', $t['next_due'] < $today ? 'CRITICAL' : 'MODERATE');
        }

        foreach ($this->where('category', 'Preventive Maintenance Due')->whereIn('status', ['Active', 'Pending', 'Notified', ''])->findAll() as $alert) {
            if (!isset($current[$alert['description']])) $this->update($alert['id'], ['status' => self::STATUS_INACTIVE]);
        }
    }

    /**
     * Raises "due soon" (due today or tomorrow) and "overdue" alerts for every
     * open, non-consumable borrow - tools and sports equipment alike. Runs
     * from the shared layout on page loads, throttled so it's one cheap query
     * every few minutes rather than one per request. Descriptions name the
     * due date, so notifyOnce() raises each alert once; an extension moves
     * the due date and therefore (correctly) raises a fresh alert later.
     * Sports overdue keeps its existing category via syncSportsOverdue().
     */
    public function syncBorrowDueAlerts(): void
    {
        $cache = cache();
        if ($cache->get('borrow_due_sync_ran')) {
            return;
        }
        $cache->save('borrow_due_sync_ran', 1, 300);

        $rows = db_connect()->query(
            "SELECT t.asset_name, t.category, b.borrower, b.department, b.expected_return
               FROM borrow_records b JOIN tools t ON t.id = b.tool_id
              WHERE b.status = 'Borrowed' AND b.is_archived = 0 AND t.is_archived = 0
                AND t.category <> 'Consumable'
                AND b.expected_return IS NOT NULL
                AND b.expected_return <= DATE_ADD(CURDATE(), INTERVAL 1 DAY)"
        )->getResultArray();

        $today = date('Y-m-d');
        foreach ($rows as $r) {
            $isSports = $r['category'] === 'Sports Equipment';
            $who  = ($r['borrower'] ?: 'an unrecorded borrower') . ($r['department'] ? " ({$r['department']})" : '');
            $due  = date('M j, Y', strtotime($r['expected_return']));
            $over = $r['expected_return'] < $today;

            if ($over && $isSports) {
                continue; // handled by syncSportsOverdue() under its own category
            }

            $category  = $over ? 'Tool Overdue' : ($isSports ? 'Sports Equipment Due Soon' : 'Tool Due Soon');
            $text      = $over
                ? "{$r['asset_name']} was due back on {$due} - borrowed by {$who}."
                : "{$r['asset_name']} is due back on {$due} - borrowed by {$who}.";
            $recipient = $isSports ? 'Sports Equipment Office' : 'Equipment Office';

            $this->notifyOnce($category, $text, $recipient, $over ? 'CRITICAL' : 'MODERATE');
        }

        $this->syncSportsOverdue();
    }

    public function getAllSorted()
    {
        $rows = $this->where('status !=', 'Draft')->orderBy('created_at', 'DESC')->findAll();
        // Older rows may carry other words (Pending, Verified...): everyone sees only Active or Inactive.
        foreach ($rows as &$r) {
            $r['status'] = self::normalizeStatus($r['status'] ?? '');
        }
        unset($r);

        return $rows;
    }

    public function getDrafts()
    {
        return $this->where('status', 'Draft')->orderBy('created_at', 'DESC')->findAll();
    }

    public function getUnreadCount()
    {
        return $this->where('is_read', 0)->where('status !=', 'Draft')->countAllResults();
    }

    public function getUnreadCountForRole(string $role): int
    {
        $rows = self::scopeToRole($this->getAllSorted(), $role);
        return count(array_filter($rows, fn($n) => (int) ($n['is_read'] ?? 0) === 0));
    }

    public function markAllRead()
    {
        $this->where('is_read', 0)->set(['is_read' => 1, 'read_at' => date('Y-m-d H:i:s')])->update();
    }
}
