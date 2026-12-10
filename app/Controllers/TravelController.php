<?php

namespace App\Controllers;

use App\Models\TravelModel;
use App\Models\PersonnelModel;
use App\Models\VehicleModel;
use App\Models\DepartmentModel;
use App\Models\NotificationModel;
use App\Models\TripStatusLogModel;

class TravelController extends BaseController
{
    protected $travelModel;
    protected $personnelModel;
    protected $vehicleModel;
    protected $departmentModel;
    protected $notificationModel;
    protected $statusLogModel;

    public function __construct()
    {
        $this->travelModel      = new TravelModel();
        $this->personnelModel   = new PersonnelModel();
        $this->vehicleModel     = new VehicleModel();
        $this->departmentModel  = new DepartmentModel();
        $this->notificationModel = new NotificationModel();
        $this->statusLogModel   = new TripStatusLogModel();
    }

    // Every status transition — Submitted, Reviewed, Approved, In Transit,
    // Completed, Rejected, Cancelled — writes one permanent row here. This
    // is the only place that ever inserts into trip_status_log, and nothing
    // in the app ever updates or deletes from it, so a ticket's history
    // can't be edited or backdated after the fact.
    private function logStatus($tripId, string $status, ?string $notes = null): void
    {
        $this->statusLogModel->insert([
            'travel_request_id' => $tripId,
            'status'            => $status,
            'changed_by'        => (string) (session()->get('full_name') ?? session()->get('emp_id') ?? 'System'),
            'changed_at'        => date('Y-m-d H:i:s'),
            'notes'             => $notes,
        ]);
    }

    public function index()
    {
        if (!session()->get('isLoggedIn')) {
            return redirect()->to('/login');
        }

        $trips = $this->travelModel->getAllWithDetails();
        $today = date('Y-m-d');

        // Monitoring-only categorization — mirrors the same rule the view
        // uses per-row: Completed always wins, then today's still-active
        // trips, then anything not yet reviewed/approved counts as Pending.
        // (Approved-but-not-today trips only show under the Requests tab.)
        $pendingCount = $todayCount = $completedCount = 0;
        foreach ($trips as $t) {
            if ($t['status'] === 'Completed') {
                $completedCount++;
            } elseif ($t['travel_date'] === $today && !in_array($t['status'], ['Rejected', 'Cancelled'], true)) {
                $todayCount++;
            } elseif (in_array($t['status'], ['Submitted', 'Reviewed'], true)) {
                $pendingCount++;
            }
        }

        return view('travel/index', [
            'title'           => "Driver's Trip Ticket",
            'pageCss'         => 'travel.css',
            'openModule'      => 'vehicles',
            'trips'           => $trips,
            'personnel'       => $this->personnelModel->where('is_archived', 0)->findAll(),
            'drivers'         => $this->personnelModel->getDrivers(),
            'vehicles'        => $this->vehicleModel->where('is_archived', 0)->findAll(),
            'departments'     => $this->departmentModel->findAll(),
            'pending_count'   => $pendingCount,
            'today_count'     => $todayCount,
            'completed_count' => $completedCount,
        ]);
    }

    public function getTrip($id)
    {
        if (!session()->get('isLoggedIn')) {
            return $this->response->setStatusCode(403);
        }

        $trip = $this->travelModel->getTripWithDetails($id);
        if (!$trip) {
            return $this->response->setStatusCode(404);
        }

        $trip['status_log'] = $this->statusLogModel->getForTrip((int) $id);

        return $this->response->setJSON($trip);
    }

    public function add()
    {
        $destination = trim((string) $this->request->getPost('destination'));
        $purpose     = trim((string) $this->request->getPost('purpose'));
        $requesterId = $this->request->getPost('requester_id');
        $travelDate  = $this->request->getPost('travel_date');
        $departure   = $this->request->getPost('departure_time');
        $return      = $this->request->getPost('return_time');

        if ($destination === '' || $purpose === '' || !$requesterId || !$travelDate || !$departure || !$return) {
            return redirect()->back()->withInput()->with('error', 'Requester, destination, purpose, travel date, departure time, and return time are all required.');
        }

        if ($travelDate < date('Y-m-d')) {
            return redirect()->back()->withInput()->with('error', 'The travel date cannot be in the past.');
        }
        if ($return <= $departure) {
            return redirect()->back()->withInput()->with('error', 'The return time must be later than the departure time.');
        }

        $requester = $this->personnelModel->find($requesterId);
        $tripId    = $this->travelModel->generateTripId();

        $newId = $this->travelModel->insert([
            'trip_id'             => $tripId,
            'requester_id'        => $requesterId,
            'destination'         => $destination,
            'purpose'             => $purpose,
            'travel_date'         => $travelDate,
            'departure_time'      => $departure,
            'return_time'         => $return,
            'department_id'       => $requester['department_id'] ?? null,
            'assigned_driver_id'  => $this->request->getPost('assigned_driver_id') ?: null,
            'assigned_vehicle_id' => $this->request->getPost('assigned_vehicle_id') ?: null,
            'status'              => 'Submitted',
            'last_activity_at'    => date('Y-m-d H:i:s'),
        ], true);

        $this->logStatus($newId, 'Submitted', 'Trip ticket requested by ' . ($requester['full_name'] ?? 'requester'));
        $this->logActivity('Vehicle', "Requested trip ticket {$tripId} to {$destination}");

        $this->notificationModel->insert([
            'category'    => 'Trip Ticket Request',
            'description' => "Trip ticket {$tripId} requested by {$requester['full_name']} to {$destination} on " . date('M j, Y', strtotime($travelDate)) . '.',
            'recipient'   => 'Operations Office',
            'priority'    => 'MODERATE',
            'status'      => 'Pending',
            'is_read'     => 0,
            'created_at'  => date('Y-m-d H:i:s'),
        ]);

        return redirect()->to('/travel')->with('success', 'Trip ticket created successfully.');
    }

    // The only thing an admin does with a trip ticket notification is approve
    // or deny it here — approving auto-resolves the notification (nothing
    // left to verify); denying leaves it Pending/unread so it still shows up
    // needing review in the Notification Center.
    private function findTripNotification(string $tripId)
    {
        return $this->notificationModel->where('category', 'Trip Ticket Request')
            ->like('description', $tripId)
            ->orderBy('id', 'DESC')
            ->first();
    }

    // Operations marks a submitted ticket as reviewed — a distinct step
    // before Approve, so the log shows someone actually looked at it rather
    // than jumping straight from Submitted to a decision.
    public function review($id)
    {
        if (!session()->get('isLoggedIn')) {
            return redirect()->to('/login');
        }

        $trip = $this->travelModel->find($id);
        if (!$trip || $trip['status'] !== 'Submitted') {
            return redirect()->to('/travel')->with('error', 'Only a submitted trip ticket can be marked reviewed.');
        }

        $this->travelModel->update($id, [
            'status'           => 'Reviewed',
            'last_activity_at' => date('Y-m-d H:i:s'),
        ]);
        $this->logStatus($id, 'Reviewed', 'Marked reviewed, pending approval decision.');

        return redirect()->to('/travel')->with('success', 'Trip ticket marked as reviewed.');
    }

    // Cancels a ticket any time before it's dispatched (Submitted, Reviewed,
    // or Approved but not yet checked in at the gate) — distinct from
    // Reject, which is specifically Operations declining the request.
    public function cancel($id)
    {
        if (!session()->get('isLoggedIn')) {
            return redirect()->to('/login');
        }

        $trip = $this->travelModel->find($id);
        if (!$trip || !in_array($trip['status'], ['Submitted', 'Reviewed', 'Approved'], true)) {
            return redirect()->to('/travel')->with('error', 'Only a trip ticket that has not yet been dispatched can be cancelled.');
        }

        $this->freeAssignedVehicle($id);
        $this->travelModel->update($id, [
            'status'           => 'Cancelled',
            'last_activity_at' => date('Y-m-d H:i:s'),
        ]);
        $this->logStatus($id, 'Cancelled', $this->request->getPost('reason') ?: null);
        $this->logActivity('Vehicle', "Cancelled trip ticket {$trip['trip_id']}");

        return redirect()->to('/travel')->with('success', 'Trip ticket cancelled.');
    }

    public function approve($id)
    {
        $trip = $this->travelModel->find($id);
        if (!$trip) {
            return redirect()->to('/travel')->with('error', 'Trip ticket not found.');
        }

        if (!in_array($trip['status'], ['Submitted', 'Reviewed'], true)) {
            return redirect()->to('/travel')->with('error', "Only a submitted or reviewed ticket can be approved (this one is {$trip['status']}).");
        }

        $data = [
            'status'            => 'Approved',
            'last_activity_at'  => date('Y-m-d H:i:s'),
        ];

        if ($driverId = $this->request->getPost('assigned_driver_id')) {
            $data['assigned_driver_id'] = $driverId;
        }

        $vehicleId = $this->request->getPost('assigned_vehicle_id');
        if ($vehicleId) {
            // Prevent double-booking: refuse to assign a vehicle already out on another trip.
            $vehicle = $this->vehicleModel->find($vehicleId);
            if ($vehicle && $vehicle['availability'] === 'In Use') {
                return redirect()->to('/travel')->with('error', 'That vehicle is already in use on another trip.');
            }
            if ($vehicle && (in_array($vehicle['availability'], ['Maintenance', 'Inactive'], true)
                    || isset(\App\Models\ModuleStatusModel::added('vehicle')[$vehicle['availability']]))) {
                return redirect()->to('/travel')->with('error', "That vehicle is not available ({$vehicle['availability']}).");
            }
            $data['assigned_vehicle_id'] = $vehicleId;
        }

        $this->travelModel->update($id, $data);
        $this->logStatus($id, 'Approved');
        $this->logActivity('Vehicle', "Approved trip ticket {$trip['trip_id']}");

        if ($vehicleId) {
            $this->vehicleModel->update($vehicleId, ['availability' => 'In Use']);
        }

        if ($notif = $this->findTripNotification($trip['trip_id'])) {
            $this->notificationModel->update($notif['id'], [
                'status'  => 'Approved',
                'is_read' => 1,
                'read_at' => date('Y-m-d H:i:s'),
            ]);
        }

        // Whichever driver ends up assigned — just now, or already set when
        // the ticket was created — gets notified the ticket is dispatched to
        // them, and the admin sees a pop verification confirming it was sent.
        $finalDriverId = $driverId ?: $trip['assigned_driver_id'];
        $redirect = redirect()->to('/travel')->with('success', 'Trip approved.');

        if ($finalDriverId && ($driver = $this->personnelModel->find($finalDriverId))) {
            $this->notificationModel->insert([
                'category'    => 'Trip Ticket Assignment',
                'description' => "Trip ticket {$trip['trip_id']} to {$trip['destination']} on " . date('M j, Y', strtotime($trip['travel_date'])) . " has been assigned to you. Report to the gate for dispatch clearance.",
                'recipient'   => $driver['full_name'],
                'priority'    => 'MODERATE',
                'status'      => 'Pending',
                'is_read'     => 0,
                'created_at'  => date('Y-m-d H:i:s'),
            ]);

            // Text the driver too (real SMS when a gateway is connected, otherwise saved in the SMS Outbox as Simulated).
            (new \App\Libraries\SmsGateway())->deliver(
                (int) $driver['id'], $driver['full_name'], $driver['contact_number'] ?? '',
                "FU-UBRA: Trip {$trip['trip_id']} to {$trip['destination']} on " . date('M j', strtotime($trip['travel_date'])) . ' is assigned to you. Report to the gate for dispatch.',
                'Trip assignment'
            );

            $bot = new \App\Libraries\TelegramBot();
            if ($bot->isConfigured()) {
                $bot->notifyPerson($driver, "FU-UBRA: Trip {$trip['trip_id']} to {$trip['destination']} on " . date('M j', strtotime($trip['travel_date'])) . ' is assigned to you. Report to the gate for dispatch.');
            }

            $redirect = $redirect->with('ticket_sent', [
                'trip_id'     => $trip['trip_id'],
                'driver'      => $driver['full_name'],
                'destination' => $trip['destination'],
            ]);
        }

        return $redirect;
    }

    public function reject($id)
    {
        $trip = $this->travelModel->find($id);
        if (!$trip) {
            return redirect()->to('/travel')->with('error', 'Trip ticket not found.');
        }

        if (!in_array($trip['status'], ['Submitted', 'Reviewed', 'Approved'], true)) {
            return redirect()->to('/travel')->with('error', "A ticket that is {$trip['status']} can no longer be rejected.");
        }

        $this->freeAssignedVehicle($id);
        $this->travelModel->update($id, [
            'status'           => 'Rejected',
            'last_activity_at' => date('Y-m-d H:i:s'),
        ]);
        $this->logStatus($id, 'Rejected');
        $this->logActivity('Vehicle', "Rejected trip ticket {$trip['trip_id']}");

        if ($notif = $this->findTripNotification($trip['trip_id'])) {
            $this->notificationModel->update($notif['id'], [
                'description' => "Trip ticket {$trip['trip_id']} was denied and still needs review.",
            ]);
        }

        return redirect()->to('/travel')->with('success', 'Trip rejected.');
    }

    public function complete($id)
    {
        $trip = $this->travelModel->find($id);
        $this->freeAssignedVehicle($id);
        $this->travelModel->update($id, [
            'status'           => 'Completed',
            'last_activity_at' => date('Y-m-d H:i:s'),
        ]);
        $this->logStatus($id, 'Completed');
        $this->logActivity('Vehicle', 'Completed trip ticket ' . ($trip['trip_id'] ?? "#{$id}"));
        return redirect()->to('/travel')->with('success', 'Trip marked as completed.');
    }

    public function delete($id)
    {
        if ($resp = $this->requireAdmin()) return $resp;

        $trip = $this->travelModel->find($id);
        $this->freeAssignedVehicle($id);
        $this->travelModel->update($id, [
            'is_archived' => 1,
            'archived_at' => date('Y-m-d H:i:s'),
        ]);
        $this->logActivity('Vehicle', 'Archived trip ticket ' . ($trip['trip_id'] ?? "#{$id}"));
        return redirect()->to('/travel')->with('success', 'Trip ticket archived.');
    }

    // Guard-side: driver departs campus with an approved trip ticket.
    public function checkIn($id)
    {
        if ($resp = $this->requireGuard()) return $resp;

        $trip = $this->travelModel->find($id);
        if (!$trip) {
            return redirect()->back()->with('error', 'Trip ticket not found.');
        }

        if ($trip['status'] !== 'Approved' || !empty($trip['check_in_time'])) {
            return redirect()->back()->with('error', 'Only an approved trip that has not left yet can be checked in.');
        }

        $this->travelModel->update($id, [
            'check_in_time'    => date('Y-m-d H:i:s'),
            'status'           => 'In Transit',
            'last_activity_at' => date('Y-m-d H:i:s'),
        ]);
        $this->logStatus($id, 'In Transit', 'Driver checked in at the gate for dispatch.');
        $this->logActivity('Vehicle', "Driver checked in for trip ticket {$trip['trip_id']}");

        return redirect()->back()->with('success', 'Driver checked in at the gate for dispatch.');
    }

    // Guard-side: driver returns to campus — trip is now complete.
    public function checkOut($id)
    {
        if ($resp = $this->requireGuard()) return $resp;

        $trip = $this->travelModel->find($id);
        if (!$trip) {
            return redirect()->back()->with('error', 'Trip ticket not found.');
        }

        if ($trip['status'] !== 'In Transit' || !empty($trip['check_out_time'])) {
            return redirect()->back()->with('error', 'Only a trip that is in transit can be checked out.');
        }

        $this->freeAssignedVehicle($id);
        $this->travelModel->update($id, [
            'check_out_time'   => date('Y-m-d H:i:s'),
            'status'           => 'Completed',
            'last_activity_at' => date('Y-m-d H:i:s'),
        ]);
        $this->logStatus($id, 'Completed', 'Driver checked out at the gate — trip completed.');
        $this->logActivity('Vehicle', "Driver checked out for trip ticket {$trip['trip_id']}");

        return redirect()->back()->with('success', 'Driver checked out — trip completed.');
    }

    // Returning/cancelling a trip frees its vehicle back to Available.
    private function freeAssignedVehicle($tripId)
    {
        $trip = $this->travelModel->find($tripId);
        if ($trip && !empty($trip['assigned_vehicle_id'])) {
            $this->vehicleModel->update($trip['assigned_vehicle_id'], ['availability' => 'Available']);
        }
    }
}
