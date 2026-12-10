<?php
namespace App\Models;

use CodeIgniter\Model;

class ModuleStatusModel extends Model
{
    protected $table         = 'module_statuses';
    protected $primaryKey    = 'id';
    protected $useTimestamps = false;
    protected $allowedFields = ['module', 'label', 'color', 'meaning', 'builtin_key', 'created_at'];

    /** Colours offered for an added status (styled as .ms-<key> in base.css). Green, yellow and red stay with the built-in ones. */
    public const COLORS = ['blue' => 'Blue', 'purple' => 'Purple', 'teal' => 'Teal', 'orange' => 'Orange', 'gray' => 'Gray'];

    /**
     * The statuses the system came with, as [stored value => wording]. All can be reworded. Those without 'locked'
     * can also be deleted (no longer offered; records keep it) and restored. 'locked' ones are set by the system itself.
     */
    public const BUILTINS = [
        'waste' => [
            'Logged'  => ['label' => 'Done',   'meaning' => 'The 3 bins were weighed today.', 'locked' => true],
            'Pending' => ['label' => 'To do',  'meaning' => 'Not weighed yet today.', 'locked' => true],
            'Overdue' => ['label' => 'Missed', 'meaning' => 'No weigh-in yesterday or today.', 'locked' => true],
        ],
        'personnel' => [
            'Active'   => ['label' => 'Active',   'meaning' => 'Currently employed and on the list.', 'locked' => true],
            'Inactive' => ['label' => 'Inactive', 'meaning' => 'No longer on the active list.'],
        ],
        'condition' => [
            'Excellent' => ['label' => 'Excellent', 'meaning' => 'Like new.', 'locked' => true],
            'Good'      => ['label' => 'Good',      'meaning' => 'Works well.', 'locked' => true],
            'Fair'      => ['label' => 'Fair',      'meaning' => 'Usable, with some wear.'],
            'Poor'      => ['label' => 'Poor',      'meaning' => 'Needs attention.'],
        ],
        'vehicle' => [
            'Available'   => ['label' => 'Available',   'meaning' => 'Free to be used.', 'locked' => true],
            'In Use'      => ['label' => 'In Use',      'meaning' => 'Out on a trip.', 'locked' => true],
            'Maintenance' => ['label' => 'Maintenance', 'meaning' => 'Being repaired or serviced.'],
            'Reserved'    => ['label' => 'Reserved',    'meaning' => 'Booked ahead.'],
            'Inactive'    => ['label' => 'Inactive',    'meaning' => 'Not in service.'],
        ],
        'inspection' => [
            'Completed' => ['label' => 'Completed', 'meaning' => 'Inspection done.'],
            'Due Soon'  => ['label' => 'Due Soon',  'meaning' => 'Inspection is coming up.', 'locked' => true],
            'Expired'   => ['label' => 'Expired',   'meaning' => 'Inspection has lapsed.'],
        ],
        'extinguisher' => [
            'New'        => ['label' => 'Good',       'meaning' => 'Ready for use.', 'locked' => true],
            'Refillable' => ['label' => 'Refillable', 'meaning' => 'Needs a refill.'],
            'Defective'  => ['label' => 'Defective',  'meaning' => 'Does not work.'],
            'Missing'    => ['label' => 'Missing',    'meaning' => 'Not at its place.'],
        ],
    ];

    /** Pages whose drop-downs and badges show each module's built-in wording. */
    private const PAGES = [
        'personnel'    => '#^personnel(/view/\d+)?$#',
        'condition'    => '#^(tools|sports-dept)(/(?!borrowing)[a-z\-]+)?$#',
        'vehicle'      => '#^(vehicles|gps|assets-dept)(/[a-z\-]+)?$#',
        'inspection'   => '#^(vehicles|gps|assets-dept)(/[a-z\-]+)?$#',
        'extinguisher' => '#^safety(/floor-plans)?$#',
    ];

    /**
     * Modules that take added statuses. Apart from Waste Watch (kept per station per day), the status is
     * saved as text in 'column', and a deleted one falls back to 'default'.
     */
    public const MODULES = [
        'waste'        => ['name' => 'Waste Watch'],
        'personnel'    => ['name' => 'Personnel',             'table' => 'personnel',          'column' => 'status',            'default' => 'Active'],
        'condition'    => ['name' => 'Equipment condition',   'table' => 'tools',              'column' => 'condition_status',  'default' => 'Good'],
        'vehicle'      => ['name' => 'Vehicle availability',  'table' => 'vehicles',           'column' => 'availability',      'default' => 'Available'],
        'inspection'   => ['name' => 'Vehicle inspection',    'table' => 'vehicles',           'column' => 'inspection_status', 'default' => 'Due Soon'],
        'extinguisher' => ['name' => 'Fire extinguisher',     'table' => 'fire_extinguishers', 'column' => 'status',            'default' => 'New'],
    ];

    /** Other names a status may not take, because the page already uses them. */
    public const RESERVED = [
        'waste'        => ['done today', 'to do today', 'logged', 'pending', 'overdue', 'all', 'all stations', 'automatic'],
        'personnel'    => ['active', 'inactive'],
        'condition'    => ['excellent', 'good', 'fair', 'poor'],
        'vehicle'      => ['available', 'in use', 'maintenance', 'reserved', 'inactive'],
        'inspection'   => ['completed', 'due soon', 'expired', 'pending'],
        'extinguisher' => ['new', 'good', 'refillable', 'defective', 'missing', 'overdue', 'working', 'needs refill'],
    ];

    private static array $cache = [];

    /** Added statuses of a module as [label => colour]. */
    public static function added(string $module): array
    {
        return self::$cache[$module] ??= array_column((new self())->activeFor($module), 'color', 'label');
    }

    /** Colour of every added status of every module, as [label => colour], for painting badges. */
    public static function allColors(): array
    {
        $out = [];
        foreach (array_keys(self::MODULES) as $module) $out += self::added($module);

        return $out;
    }

    /** <option> tags for the added statuses of a module, to sit after the built-in ones in a drop-down. */
    public static function options(string $module, ?string $selected = null): string
    {
        $html = '';
        foreach (array_keys(self::added($module)) as $label) {
            $v = esc((string) $label);
            $html .= '<option value="' . $v . '"' . ((string) $label === (string) $selected ? ' selected' : '') . '>' . $v . '</option>';
        }

        return $html;
    }

    /** The added statuses of a module, as [id => row]. */
    public function activeFor(string $module): array
    {
        try {
            $rows = $this->where('module', $module)->where('builtin_key', null)->orderBy('label', 'ASC')->findAll();
        } catch (\Throwable $e) {
            return []; // the table is not there yet (migration not run): only the built-in statuses show
        }

        return array_column($rows, null, 'id');
    }

    /** The built-in statuses with the administrator's wording, as [key => ['label', 'meaning', 'renamed']]. */
    public function builtinsFor(string $module): array
    {
        $out = array_map(fn($b) => $b + ['renamed' => false, 'locked' => false, 'deleted' => false], self::BUILTINS[$module] ?? []);
        try {
            $rows = $this->where('module', $module)->where('builtin_key !=', null)->findAll();
        } catch (\Throwable $e) {
            return $out;
        }

        foreach ($rows as $r) {
            $key = $r['builtin_key'];
            if (!isset($out[$key])) continue;
            $out[$key] = array_merge($out[$key], [
                'label'   => $r['label'],
                'meaning' => $r['meaning'] ?: $out[$key]['meaning'],
                'renamed' => $r['label'] !== self::BUILTINS[$module][$key]['label'],
                'deleted' => $r['color'] === 'deleted' && !$out[$key]['locked'], // 'color' marks a deleted built-in
            ]);
        }

        return $out;
    }

    /** Reworded and deleted built-ins of the modules shown on a page, for the script in the layout. */
    public static function wordingFor(string $path): array
    {
        $out = [];
        foreach (self::PAGES as $module => $pattern) {
            if (!preg_match($pattern, trim($path, '/'))) continue;
            $list = [];
            foreach ((new self())->builtinsFor($module) as $key => $b) {
                if ($b['renamed'] || $b['deleted']) $list[] = ['key' => $key, 'was' => self::BUILTINS[$module][$key]['label'], 'label' => $b['label'], 'deleted' => $b['deleted']];
            }
            if ($list) $out[] = ['keys' => array_keys(self::BUILTINS[$module]), 'list' => $list];
        }

        return $out;
    }

    /** Why a name cannot be used, or null when it can. $skipId / $skipKey is the status being edited. */
    public function nameProblem(string $module, string $label, int $skipId = 0, string $skipKey = ''): ?string
    {
        if (!preg_match('/^[A-Za-z0-9][A-Za-z0-9 \-\/()&]{1,29}$/', $label)) return 'Name the status with 2 to 30 letters or numbers.';

        $name = strtolower($label);
        $taken = self::RESERVED[$module] ?? [];
        // A built-in being edited may keep, or go back to, its own name.
        if ($skipKey !== '') $taken = array_diff($taken, [strtolower($skipKey), strtolower(self::BUILTINS[$module][$skipKey]['label'])]);
        foreach ($this->builtinsFor($module) as $key => $b) {
            if ($key !== $skipKey) array_push($taken, strtolower($key), strtolower($b['label']), strtolower(self::BUILTINS[$module][$key]['label']));
        }
        foreach ($this->activeFor($module) as $id => $s) {
            if ($id !== $skipId) $taken[] = strtolower($s['label']);
        }

        return in_array($name, $taken, true) ? "\"{$label}\" is already used by another status." : null;
    }
}
