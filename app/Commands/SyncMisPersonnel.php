<?php

namespace App\Commands;

use App\Libraries\FuMisClient;
use App\Libraries\PersonnelScope;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * Copies facilities employees from the FU MIS into the Personnel list.
 *
 * Only people whose position falls in a Personnel category are copied. Safe to
 * run again: name, position and department are refreshed from the MIS, while
 * details kept only in UBRA (contact number, email, task, status, archive) stay.
 */
class SyncMisPersonnel extends BaseCommand
{
    protected $group       = 'UBRA';
    protected $name        = 'personnel:sync-mis';
    protected $description = 'Imports Drivers, Janitors, Carpentry, Maintenance, Construction and Security staff from the FU MIS.';
    protected $usage       = 'personnel:sync-mis [--dry-run] [--archive-others]';
    protected $options     = [
        '--dry-run'        => 'Show what would change without saving anything.',
        '--archive-others' => 'Also archive listed personnel whose Employee ID is not in the FU MIS (sample records).',
    ];

    public function run(array $params)
    {
        $dryRun        = CLI::getOption('dry-run') !== null;
        $archiveOthers = CLI::getOption('archive-others') !== null;

        $res = (new FuMisClient())->allEmployees();
        if (!$res['ok']) {
            CLI::error('Nothing was changed. ' . ($res['error'] ?? 'Could not read the FU MIS.'));
            return EXIT_ERROR;
        }

        $staff = array_filter(
            $res['employees'],
            static fn($e) => $e['employee_id'] !== '' && PersonnelScope::categoryOf($e['position']) !== null
        );
        // An empty answer must never be treated as "everyone left" and archive the whole list.
        if (!$staff) {
            CLI::error('Nothing was changed. The FU MIS returned no facilities employees.');
            return EXIT_ERROR;
        }

        $db = db_connect();
        $db->transStart();

        $departments = array_column($db->table('departments')->get()->getResultArray(), 'id', 'name');
        $departments = array_change_key_case($departments);
        $added = $updated = $unchanged = $newDepartments = 0;
        $byCategory = [];

        foreach ($staff as $e) {
            $departmentId = null;
            $department   = mb_substr($e['department_name'], 0, 100);
            if ($department !== '') {
                $key = strtolower($department);
                if (!isset($departments[$key])) {
                    if (!$dryRun) {
                        $db->table('departments')->insert(['name' => $department]);
                    }
                    $departments[$key] = $dryRun ? 0 : $db->insertID();
                    $newDepartments++;
                }
                $departmentId = $departments[$key] ?: null;
            }

            $fromMis = [
                'full_name'     => mb_substr($e['full_name'], 0, 100),
                'position'      => mb_substr($e['position'], 0, 100),
                'department_id' => $departmentId,
            ];
            $category              = PersonnelScope::categoryOf($e['position']);
            $byCategory[$category] = ($byCategory[$category] ?? 0) + 1;

            $existing = $db->table('personnel')->where('emp_id', $e['employee_id'])->get()->getRowArray();
            if (!$existing) {
                if (!$dryRun) {
                    $db->table('personnel')->insert($fromMis + [
                        'emp_id'      => $e['employee_id'],
                        'status'      => 'Active',
                        'is_archived' => 0,
                        'created_at'  => date('Y-m-d H:i:s'),
                    ]);
                }
                $added++;
            } elseif ($existing['full_name'] !== $fromMis['full_name'] || $existing['position'] !== $fromMis['position']
                || (int) $existing['department_id'] !== (int) $fromMis['department_id']) {
                if (!$dryRun) {
                    $db->table('personnel')->where('id', $existing['id'])->update($fromMis);
                }
                $updated++;
            } else {
                $unchanged++;
            }
        }

        $archived = 0;
        if ($archiveOthers) {
            $misIds = array_values(array_filter(array_column($res['employees'], 'employee_id'), 'strlen'));
            $others = $db->table('personnel')->where('is_archived', 0)->whereNotIn('emp_id', $misIds);
            if ($dryRun) {
                $archived = $others->countAllResults();
            } else {
                $others->update(['is_archived' => 1, 'archived_at' => date('Y-m-d H:i:s')]);
                $archived = $db->affectedRows();
            }
        }

        $db->transComplete();
        if (!$db->transStatus()) {
            CLI::error('The database rejected the changes, so nothing was saved.');
            return EXIT_ERROR;
        }

        CLI::write(($dryRun ? '[dry run, nothing saved] ' : '') . count($res['employees']) . ' employees in the FU MIS, ' . count($staff) . ' in Personnel categories.', 'green');
        foreach ($byCategory as $category => $count) {
            CLI::write("  {$category}: {$count}");
        }
        CLI::write("Added {$added}, updated {$updated}, unchanged {$unchanged}, new departments {$newDepartments}, archived {$archived}.");

        return EXIT_SUCCESS;
    }
}
