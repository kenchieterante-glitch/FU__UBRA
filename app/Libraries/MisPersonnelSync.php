<?php

namespace App\Libraries;

/**
 * Copies facilities employees from the FU MIS into the Personnel list.
 * Used by the "Sync with FU MIS" button and by `php spark personnel:sync-mis`.
 *
 * Only people whose position falls in a Personnel category are copied. Safe to
 * run again: name, position and department are refreshed from the MIS, while
 * details kept only in UBRA (contact number, email, description, status, archive) stay.
 */
class MisPersonnelSync
{
    /**
     * @param string[]|null $categories Only these Personnel categories (null = all), for category-limited roles.
     * @return array{ok: bool, error?: string, employees: int, in_scope: int, by_category: array<string,int>,
     *               added: int, updated: int, unchanged: int, new_departments: int, archived: int}
     */
    public function run(bool $dryRun = false, bool $archiveOthers = false, ?array $categories = null): array
    {
        $res = (new FuMisClient())->allEmployees();
        if (!$res['ok']) {
            return ['ok' => false, 'error' => 'Nothing was changed. ' . ($res['error'] ?? 'Could not read the FU MIS.')];
        }

        $staff = array_filter($res['employees'], static function ($e) use ($categories) {
            $category = PersonnelScope::categoryOf($e['position']);
            return $e['employee_id'] !== '' && $category !== null && ($categories === null || in_array($category, $categories, true));
        });
        // An empty answer must never be treated as "everyone left" and archive the whole list.
        if (!$staff) {
            return ['ok' => false, 'error' => 'Nothing was changed. The FU MIS returned no facilities employees.'];
        }

        $db = db_connect();
        $db->transStart();

        $departments = array_change_key_case(array_column($db->table('departments')->get()->getResultArray(), 'id', 'name'));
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
            return ['ok' => false, 'error' => 'The database rejected the changes, so nothing was saved.'];
        }

        return [
            'ok'              => true,
            'employees'       => count($res['employees']),
            'in_scope'        => count($staff),
            'by_category'     => $byCategory,
            'added'           => $added,
            'updated'         => $updated,
            'unchanged'       => $unchanged,
            'new_departments' => $newDepartments,
            'archived'        => $archived,
        ];
    }
}
