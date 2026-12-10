<?php

namespace App\Controllers;

/** Settings > PMS: the preventive maintenance schedule. */
class PmsController extends BaseController
{
    public const UNITS = ['day' => 'Day(s)', 'week' => 'Week(s)', 'month' => 'Month(s)', 'year' => 'Year(s)'];

    private function role(): string
    {
        return strtolower((string) session()->get('role'));
    }

    private function back(string $type, string $message)
    {
        return redirect()->to('/settings#pms')->with($type, $message);
    }

    private function date($value): ?string
    {
        $value = (string) $value;
        return preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1]) ? $value : null;
    }

    // Adds a task, or saves the changes to one (administrator).
    public function save()
    {
        if (!session()->get('isLoggedIn')) return redirect()->to('/login');
        if ($this->role() !== 'administrator') return $this->back('error', 'Only an administrator can change the schedule.');

        $title = trim((string) $this->request->getPost('title'));
        $unit  = (string) $this->request->getPost('every_unit');
        $due   = $this->date($this->request->getPost('next_due'));
        if ($title === '' || !$due || !isset(self::UNITS[$unit])) return $this->back('error', 'Give the task a name, how often it repeats and its next due date.');

        $data = [
            'title'       => mb_substr($title, 0, 100),
            'area'        => mb_substr(trim((string) $this->request->getPost('area')), 0, 150) ?: null,
            'every_count' => max(1, min(99, (int) $this->request->getPost('every_count'))),
            'every_unit'  => $unit,
            'next_due'    => $due,
            'remind_days' => max(0, min(365, (int) $this->request->getPost('remind_days'))),
            'assigned_to' => mb_substr(trim((string) $this->request->getPost('assigned_to')), 0, 120) ?: null,
        ];
        $table = db_connect()->table('pms_schedules');
        $id = (int) $this->request->getPost('id');
        $id ? $table->where('id', $id)->update($data) : $table->insert($data + ['created_at' => date('Y-m-d H:i:s')]);

        cache()->delete('pms_sync_ran');
        $this->logActivity('Settings', ($id ? 'Edited' : 'Added') . " the PMS task {$data['title']}");

        return $this->back('success', "Task \"{$data['title']}\" saved.");
    }

    // Records that a task was done and moves it to its next date.
    public function done($id)
    {
        if (!session()->get('isLoggedIn')) return redirect()->to('/login');
        if (!in_array($this->role(), ['administrator', 'safety', 'security', 'facilities'], true)) return $this->back('error', 'You cannot mark tasks as done.');

        $db = db_connect();
        $task = $db->table('pms_schedules')->where('id', (int) $id)->get()->getRowArray();
        $doneOn = $this->date($this->request->getPost('done_on'));
        if (!$task) return $this->back('error', 'That task no longer exists.');
        if (!$doneOn || $doneOn > date('Y-m-d')) return $this->back('error', 'Pick the date it was done (today or earlier).');

        $next = date('Y-m-d', strtotime("{$doneOn} +{$task['every_count']} {$task['every_unit']}"));
        $db->table('pms_logs')->insert([
            'schedule_id' => $task['id'],
            'title'       => $task['title'],
            'area'        => $task['area'],
            'due_on'      => $task['next_due'],
            'done_on'     => $doneOn,
            'done_by'     => session()->get('full_name') ?: 'Unknown',
            'notes'       => mb_substr(trim((string) $this->request->getPost('notes')), 0, 255) ?: null,
            'created_at'  => date('Y-m-d H:i:s'),
        ]);
        $db->table('pms_schedules')->where('id', $task['id'])->update(['next_due' => $next]);

        cache()->delete('pms_sync_ran');
        $this->logActivity('Settings', "Completed the PMS task {$task['title']}");

        return $this->back('success', "\"{$task['title']}\" done. Next due " . date('M d, Y', strtotime($next)) . '.');
    }

    // Removes a task. What was already done stays in the history.
    public function delete($id)
    {
        if (!session()->get('isLoggedIn')) return redirect()->to('/login');
        if ($this->role() !== 'administrator') return $this->back('error', 'Only an administrator can delete tasks.');

        db_connect()->table('pms_schedules')->where('id', (int) $id)->delete();
        cache()->delete('pms_sync_ran');
        $this->logActivity('Settings', "Deleted PMS task #{$id}");

        return $this->back('success', 'Task deleted.');
    }
}
