<?php

namespace App\Controllers;

use App\Models\FireExtinguisherModel;
use App\Models\ModuleStatusModel;
use App\Models\NotificationModel;

// Waste Watch: the supervisor weighs the segregated waste (non-biodegradable, biodegradable, hazardous)
// at every campus waste station at the end of the day, and each weigh-in is logged here.
class WasteController extends BaseController
{
    public const HAZARD_LIMIT_KG = 3.0; // one day's hazardous waste at a station above this raises an alert

    private function me(): string
    {
        return (string) (session()->get('full_name') ?? 'Supervisor');
    }

    public function index()
    {
        if (!session()->get('isLoggedIn')) return redirect()->to('/login');

        $db = db_connect();
        $today = date('Y-m-d');
        $yesterday = date('Y-m-d', strtotime('-1 day'));
        $weekFrom = date('Y-m-d', strtotime('-6 days'));
        $monthFrom = date('Y-m-d', strtotime('-29 days'));

        $stations = $db->table('waste_stations')->where('is_archived', 0)->orderBy('building', 'ASC')->get()->getResultArray();
        $logs = $db->table('waste_logs')->where('log_date >=', $monthFrom)->orderBy('log_date', 'DESC')->orderBy('id', 'DESC')->get()->getResultArray();
        // A year of weigh-ins, for the Segregation Summary's Date / Month filter.
        $allLogs = $db->table('waste_logs')->where('log_date >=', date('Y-m-d', strtotime('-365 days')))->orderBy('log_date', 'DESC')->get()->getResultArray();

        $byStation = [];
        foreach ($logs as $l) $byStation[$l['station_id']][] = $l;
        $stationNames = [];
        foreach ($stations as $s) $stationNames[$s['id']] = $s;

        $rows = [];
        $totals = ['today' => 0.0, 'haz_today' => 0.0, 'logged' => 0, 'pending' => 0, 'overdue' => 0];
        $custom = (new ModuleStatusModel())->activeFor('waste');
        $picked = $this->pickedToday();
        foreach ($stations as $s) {
            $list = $byStation[$s['id']] ?? [];
            $todayLog = null; $last = null;
            $wk = ['nb' => 0.0, 'b' => 0.0, 'h' => 0.0];
            $mo = ['nb' => 0.0, 'b' => 0.0, 'h' => 0.0];
            foreach ($list as $l) {
                if ($l['log_date'] === $today) $todayLog = $l;
                if ($last === null) $last = $l;
                $mo['nb'] += (float) $l['non_bio_kg']; $mo['b'] += (float) $l['bio_kg']; $mo['h'] += (float) $l['hazardous_kg'];
                if ($l['log_date'] >= $weekFrom) { $wk['nb'] += (float) $l['non_bio_kg']; $wk['b'] += (float) $l['bio_kg']; $wk['h'] += (float) $l['hazardous_kg']; }
            }
            if ($todayLog) {
                $status = 'Logged';
                $totals['logged']++;
                $totals['today'] += (float) $todayLog['non_bio_kg'] + (float) $todayLog['bio_kg'] + (float) $todayLog['hazardous_kg'];
                $totals['haz_today'] += (float) $todayLog['hazardous_kg'];
            } elseif ($last === null || $last['log_date'] < $yesterday) {
                $status = 'Overdue';
                $totals['overdue']++;
            } else {
                $status = 'Pending';
                $totals['pending']++;
            }
            // A status picked by hand for today (one the administrator added) replaces the automatic one.
            $manual = $custom[$picked[$s['id']] ?? 0] ?? null;
            if ($manual) $totals[strtolower($status)]--;

            $rows[] = [
                'custom'   => $manual ? ['id' => (int) $manual['id'], 'label' => $manual['label'], 'color' => $manual['color']] : null,
                'id'       => (int) $s['id'],
                'building' => $s['building'],
                'location' => $s['location'] ?: '—',
                'status'   => $manual ? 'custom-' . $manual['id'] : $status,
                'high_haz' => $todayLog && (float) $todayLog['hazardous_kg'] >= self::HAZARD_LIMIT_KG,
                'today'    => $todayLog ? ['nb' => (float) $todayLog['non_bio_kg'], 'b' => (float) $todayLog['bio_kg'], 'h' => (float) $todayLog['hazardous_kg'], 'by' => $todayLog['checked_by'], 'notes' => $todayLog['notes']] : null,
                'last'     => $last ? $last['log_date'] : null,
                'week'     => $wk,
                'month'    => $mo,
            ];
        }

        $logRows = array_map(fn($l) => [
            'date'     => $l['log_date'],
            'building' => $stationNames[$l['station_id']]['building'] ?? '—',
            'nb'       => (float) $l['non_bio_kg'],
            'b'        => (float) $l['bio_kg'],
            'h'        => (float) $l['hazardous_kg'],
            'by'       => $l['checked_by'] ?: '—',
            'notes'    => $l['notes'] ?: '—',
        ], $logs);

        $role = strtolower((string) session()->get('role'));
        $org = $role === 'facilities' ? 'Facilities Administration and General Services' : 'Unified Buildings Resources Administration';

        return view('facilities/waste', [
            'title'     => 'Waste Watch',
            'pageCss'   => 'safety.css',
            'org'       => $org,
            'today'     => $today,
            'rows'      => $rows,
            'custom_statuses' => array_values($custom),
            'builtins' => (new ModuleStatusModel())->builtinsFor('waste'),
            'totals'    => $totals,
            'log_rows'  => $logRows,
            'all_logs'  => array_map(fn($l) => [$l['log_date'], (int) $l['station_id'], (float) $l['non_bio_kg'], (float) $l['bio_kg'], (float) $l['hazardous_kg']], $allLogs),
            'station_names' => array_column($stationNames, 'building', 'id'),
            'buildings' => FireExtinguisherModel::BUILDINGS,
            'limit'     => self::HAZARD_LIMIT_KG,
            'flash_success' => session()->getFlashdata('success'),
            'flash_error'   => session()->getFlashdata('error'),
        ]);
    }

    // Today's hand-picked status per station, as [station_id => status_id].
    private function pickedToday(): array
    {
        try {
            $rows = db_connect()->table('waste_station_status')->where('status_date', date('Y-m-d'))->get()->getResultArray();
        } catch (\Throwable $e) {
            return []; // the table is not there yet (migration not run)
        }

        return array_column($rows, 'status_id', 'station_id');
    }

    // Sets one of the added statuses on a station for today, or goes back to the automatic one.
    public function setStatus()
    {
        if (!session()->get('isLoggedIn')) return redirect()->to('/login');

        $db = db_connect();
        $stationId = (int) $this->request->getPost('station_id');
        $statusId = (int) $this->request->getPost('status_id');
        $station = $db->table('waste_stations')->where('id', $stationId)->where('is_archived', 0)->get()->getRowArray();
        $statuses = (new ModuleStatusModel())->activeFor('waste');

        if (!$station || ($statusId !== 0 && !isset($statuses[$statusId]))) {
            return redirect()->to('/facilities/waste')->with('error', 'Pick a station and a status from the list.');
        }

        $today = date('Y-m-d');
        $table = $db->table('waste_station_status');
        $existing = $table->where('station_id', $stationId)->where('status_date', $today)->get()->getRowArray();

        if ($statusId === 0) {
            if ($existing) $table->where('id', $existing['id'])->delete();
            return redirect()->to('/facilities/waste')->with('success', "{$station['building']} is back to the automatic status.");
        }

        $data = ['status_id' => $statusId, 'set_by' => $this->me(), 'updated_at' => date('Y-m-d H:i:s')];
        if ($existing) {
            $table->where('id', $existing['id'])->update($data);
        } else {
            $table->insert($data + ['station_id' => $stationId, 'status_date' => $today]);
        }

        return redirect()->to('/facilities/waste')->with('success', "{$station['building']} set to {$statuses[$statusId]['label']} for today.");
    }

    // Saves (or corrects) one station's end-of-day weigh-in.
    public function log()
    {
        if (!session()->get('isLoggedIn')) return redirect()->to('/login');

        $db = db_connect();
        $stationId = (int) $this->request->getPost('station_id');
        $date = (string) $this->request->getPost('log_date') ?: date('Y-m-d');
        $station = $db->table('waste_stations')->where('id', $stationId)->get()->getRowArray();

        if (!$station || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || $date > date('Y-m-d')) {
            return redirect()->to('/facilities/waste')->with('error', 'Pick a station and a date that is today or earlier.');
        }

        foreach (['non_bio_kg', 'bio_kg', 'hazardous_kg'] as $k) {
            $raw = trim((string) $this->request->getPost($k));
            if ($raw !== '' && (!is_numeric($raw) || (float) $raw < 0)) {
                return redirect()->to('/facilities/waste')->with('error', 'Weights must be numbers of 0 or more (kg).');
            }
        }

        $num = fn($k) => max(0, round((float) $this->request->getPost($k), 2));
        $nb = $num('non_bio_kg'); $b = $num('bio_kg'); $h = $num('hazardous_kg');
        $data = [
            'non_bio_kg' => $nb, 'bio_kg' => $b, 'hazardous_kg' => $h,
            'checked_by' => $this->me(),
            'notes'      => trim((string) $this->request->getPost('notes')) ?: null,
        ];

        $existing = $db->table('waste_logs')->where('station_id', $stationId)->where('log_date', $date)->get()->getRowArray();
        if ($existing) {
            $db->table('waste_logs')->where('id', $existing['id'])->update($data);
        } else {
            $db->table('waste_logs')->insert($data + ['station_id' => $stationId, 'log_date' => $date, 'created_at' => date('Y-m-d H:i:s')]);
        }

        if ($h >= self::HAZARD_LIMIT_KG) {
            (new NotificationModel())->insert([
                'category'    => 'Hazardous Waste Alert',
                'description' => "{$station['building']}: {$h} kg of hazardous waste weighed on " . date('M d, Y', strtotime($date)) . ' — schedule a pick-up.',
                'recipient'   => 'Facilities',
                'priority'    => 'CRITICAL',
                'status'      => 'Active',
                'channel'     => 'system',
                'is_read'     => 0,
                'created_at'  => date('Y-m-d H:i:s'),
            ]);
        }

        return redirect()->to('/facilities/waste')->with('success', "Weigh-in saved for {$station['building']}.");
    }
}
