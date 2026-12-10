<?php

namespace App\Libraries;

/**
 * What safety equipment will need replacing, and how the preventive maintenance schedule is doing.
 * Everything is counted from recorded dates, so the figures need no AI; Mr. UBRA only explains them.
 */
class MaintenanceForecast
{
    /** Roles that may see replaceable safety equipment figures. */
    public const ROLES = ['administrator', 'security', 'safety'];

    public static function build(): array
    {
        $db = db_connect();
        $today = date('Y-m-d');
        $in = fn(int $days) => date('Y-m-d', strtotime("+{$days} days"));

        $items = array_filter((new \App\Controllers\SecurityDeptController())->equipmentRows(),
            fn($r) => !empty($r['repl']) && !empty($r['expires']));

        $out = ['today' => $today, 'tracked' => count($items), 'expired' => 0, 'within_30_days' => 0, 'within_90_days' => 0, 'within_12_months' => 0];
        $months = [];
        for ($i = 0; $i < 6; $i++) $months[date('Y-m', strtotime(date('Y-m-01') . " +{$i} months"))] = 0;
        $buildings = [];
        $types = [];
        foreach ($items as $r) {
            $date = $r['expires'];
            if ($date < $today) {
                $out['expired']++;
            } else {
                if ($date <= $in(30))  $out['within_30_days']++;
                if ($date <= $in(90))  $out['within_90_days']++;
                if ($date <= $in(365)) $out['within_12_months']++;
                $m = substr($date, 0, 7);
                if (isset($months[$m])) $months[$m]++;
            }
            if ($date <= $in(90)) {
                $key = strtolower(trim((string) $r['building'])); // same building, different capitals
                $buildings[$key] ??= ['building' => $r['building'], 'expired' => 0, 'due_in_90_days' => 0];
                $buildings[$key][$date < $today ? 'expired' : 'due_in_90_days']++;
                $types[$r['type']] = ($types[$r['type']] ?? 0) + 1;
            }
        }
        usort($buildings, fn($a, $b) => [$b['expired'], $b['due_in_90_days']] <=> [$a['expired'], $a['due_in_90_days']]);
        arsort($types);
        $out['upcoming_by_month'] = $months;
        $out['priority_buildings'] = array_slice($buildings, 0, 5);
        $out['by_type_expired_or_due_in_90_days'] = $types;

        $out['replaced_last_12_months'] = 0;
        $out['pms'] = ['tasks' => 0, 'overdue' => [], 'due_in_30_days' => [], 'done_last_90_days' => 0, 'done_late_last_90_days' => 0];
        try {
            $out['replaced_last_12_months'] = $db->table('equipment_replacements')->where('replaced_on >=', date('Y-m-d', strtotime('-12 months')))->countAllResults();
            foreach ($db->table('pms_schedules')->orderBy('next_due', 'ASC')->get()->getResultArray() as $t) {
                $out['pms']['tasks']++;
                $line = $t['title'] . ($t['area'] ? " ({$t['area']})" : '') . ', due ' . $t['next_due'];
                if ($t['next_due'] < $today) $out['pms']['overdue'][] = $line;
                elseif ($t['next_due'] <= $in(30)) $out['pms']['due_in_30_days'][] = $line;
            }
            foreach ($db->table('pms_logs')->where('done_on >=', date('Y-m-d', strtotime('-90 days')))->get()->getResultArray() as $l) {
                $out['pms']['done_last_90_days']++;
                if ($l['due_on'] && $l['done_on'] > $l['due_on']) $out['pms']['done_late_last_90_days']++;
            }
        } catch (\Throwable $e) {
            // history or schedule tables not there yet (migrations not run)
        }

        $out['recommendations'] = self::recommend($out);

        return $out;
    }

    private static function recommend(array $f): array
    {
        $tips = [];
        if ($f['expired']) {
            $first = $f['priority_buildings'][0] ?? null;
            $tips[] = "Replace the {$f['expired']} expired item(s) first" . ($first && $first['expired'] ? ", starting with {$first['building']} ({$first['expired']})" : '') . '.';
        }
        if ($f['within_90_days']) $tips[] = "Order ahead: {$f['within_90_days']} more item(s) expire in the next 90 days.";
        $peak = $f['upcoming_by_month'] ? array_search(max($f['upcoming_by_month']), $f['upcoming_by_month'], true) : null;
        if ($peak && $f['upcoming_by_month'][$peak] > 0) {
            $tips[] = 'Busiest month ahead: ' . date('F Y', strtotime($peak . '-01')) . " ({$f['upcoming_by_month'][$peak]} item(s)).";
        }
        if ($f['expired'] && !$f['replaced_last_12_months']) $tips[] = 'No replacements are recorded yet. Press Record Replacement after each one so the figures stay correct.';
        if (!$f['pms']['tasks']) $tips[] = 'The PMS has no tasks. Add a recurring check, for example a monthly fire extinguisher inspection.';
        if ($f['pms']['overdue']) $tips[] = count($f['pms']['overdue']) . ' PMS task(s) are overdue.';

        return $tips;
    }
}
