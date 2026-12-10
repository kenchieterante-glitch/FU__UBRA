<?php
namespace App\Models;

use CodeIgniter\Model;

class VehicleNoteModel extends Model
{
    protected $table         = 'vehicle_notes';
    protected $primaryKey    = 'id';
    protected $useTimestamps = false;
    protected $allowedFields = ['vehicle_id', 'note', 'posted_by', 'created_at'];

    /** Notes of every vehicle, newest first, as [vehicle_id => [['note', 'by', 'at'], ...]]. */
    public function groupedByVehicle(int $perVehicle = 30): array
    {
        try {
            $rows = $this->orderBy('id', 'DESC')->findAll();
        } catch (\Throwable $e) {
            return []; // the table is not there yet (migration not run): the popup just shows no notes
        }

        $out = [];
        foreach ($rows as $r) {
            if (count($out[$r['vehicle_id']] ?? []) >= $perVehicle) continue;
            $out[$r['vehicle_id']][] = self::format($r);
        }

        return $out;
    }

    public static function format(array $r): array
    {
        return [
            'note' => $r['note'],
            'by'   => $r['posted_by'] ?: 'Unknown',
            'at'   => date('M j, Y g:i A', strtotime($r['created_at'])),
        ];
    }
}
