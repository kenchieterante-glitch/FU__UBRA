<?php

namespace App\Controllers;

use App\Libraries\QrSheetPdf;
use App\Libraries\ToolsScope;
use App\Models\ToolsModel;
use App\Models\BorrowModel;
use App\Models\NotificationModel;
use App\Models\PersonnelModel;
use App\Models\ToolsRefillLogModel;
use App\Models\ReturnModel;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

class ToolsController extends BaseController
{
    protected $toolsModel;
    protected $borrowModel;
    protected $personnelModel;
    protected $refillLogModel;

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);
        $this->toolsModel = new ToolsModel();
        $this->borrowModel = new BorrowModel();
        $this->personnelModel = new PersonnelModel();
        $this->refillLogModel = new ToolsRefillLogModel();
    }

    public function index()
    {
        if (!session()->get('isLoggedIn')) {
            return redirect()->to('/login');
        }

        $data = $this->buildToolsData(null);
        $data['pageCss'] = 'tools.css';

        return view('tools/index', $data);
    }

    /**
     * GET /tools/refresh?category=<name> — same data as index()/
     * categoryView() but as JSON, with the table rows pre-rendered as HTML
     * (rows_html) — Tools/_rows.php is the one place that draws a row
     * (condition/availability/stock badges), shared by both the normal
     * page load and this endpoint. category is one of 'Power Tools',
     * 'Consumable', or omitted for the main All Equipment
     * view — matches whichever tab the polling script is currently on.
     */
    public function refreshData()
    {
        if (!session()->get('isLoggedIn')) {
            return $this->response->setStatusCode(401)->setJSON(['error' => 'Unauthorized']);
        }

        $category = $this->request->getGet('category') ?: null;
        if (!ToolsScope::allowsCategory($this->userRole(), $category)) {
            return $this->response->setStatusCode(403)->setJSON(['error' => 'Not allowed']);
        }
        $data = $this->buildToolsData($category);
        $data['rows_html'] = view('Tools/_rows', [
            'toolList' => $data['tools'],
            'isConsumablePage' => $category === 'Consumable',
        ]);

        return $this->response->setJSON($data);
    }

    private function buildToolsData(?string $category): array
    {
        $tools = $category ? $this->toolsModel->getByCategory($category) : $this->toolsModel->getAllWithDetails();

        $data = array_merge([
            'title'   => $category ?: 'Tools Equipment Management',
            'tools'   => $tools,
            // Tools/_rows.php is included via $this->include(), which re-renders
            // using this same $data array — not whatever local variables
            // tools/index.php computes for its own template logic — so both
            // names it expects have to live here, not just in the view.
            'toolList'         => $tools,
            'isConsumablePage' => $category === 'Consumable',
            'personnel' => $this->personnelModel->findAll(),
            'tool_details_json' => $this->jsonForScript($this->buildToolDetails($tools)),
        ], $this->getStatCounts());

        if ($category === 'Consumable') {
            $unitByToolId = array_column($tools, 'unit', 'id');
            $data['refill_log_json'] = $this->jsonForScript(array_map(fn($l) => [
                'item' => $l['asset_name'],
                'qty'  => (float) $l['quantity_added'],
                'unit' => $unitByToolId[$l['tool_id']] ?? 'pcs',
                'by'   => $l['performed_by'],
                'at'   => $l['performed_at'],
            ], $this->refillLogModel->getRecent(50)));
        }

        return $data;
    }

    public function powerTools()
    {
        return $this->categoryView('Power Tools');
    }

    public function consumable()
    {
        return $this->categoryView('Consumable');
    }

    // Same Sports Equipment records the Sports Equipment Monitoring portal manages (tools.category), so both stay in step.
    public function sportsEquipment()
    {
        return $this->categoryView('Sports Equipment');
    }

    // Borrowing ledger — one row per borrow_records transaction (active and
    // returned), not per tool, so it's a history view rather than a live
    // inventory filter like the category tabs above. 'Overdue' is derived
    // on read from expected_return vs today, same reasoning as
    // MonitoringStatus::derive() elsewhere in the app: no cron exists here,
    // so compute-on-read is what keeps it correct without a background job.
    // Borrow records with their computed status (Overdue) and how much of each is
    // still out - shared by the page itself and its auto-refresh endpoint.
    private function buildBorrowRecords(): array
    {
        $today = date('Y-m-d');

        // Total already returned per borrow record, and the date of the latest return, in a single query.
        $returnedByBorrow = [];
        $returnedOnByBorrow = [];
        foreach ((new ReturnModel())->select('borrow_id, SUM(quantity_returned) AS total, MAX(return_date) AS last_return')->groupBy('borrow_id')->findAll() as $row) {
            $returnedByBorrow[$row['borrow_id']] = (float) $row['total'];
            $returnedOnByBorrow[$row['borrow_id']] = $row['last_return'];
        }

        return array_map(function ($r) use ($today, $returnedByBorrow, $returnedOnByBorrow) {
            $r['returned_on'] = $returnedOnByBorrow[$r['id']] ?? null;
            $r['computed_status'] = ($r['status'] === 'Borrowed' && !empty($r['expected_return']) && $r['expected_return'] < $today)
                ? 'Overdue'
                : $r['status'];

            // How much of this borrow record is still out, net of any
            // partial returns already made against it - bounds the "Mark
            // Returned" quantity stepper so it can't return more than that.
            $r['outstanding_qty'] = (float) ($r['quantity'] ?? 1) - ($returnedByBorrow[$r['id']] ?? 0.0);

            return $r;
        }, $this->borrowModel->getAllWithDetails());
    }

    public function borrowing()
    {
        if (!session()->get('isLoggedIn')) {
            return redirect()->to('/login');
        }

        return view('tools/borrowing', [
            'title'   => 'Borrowing',
            'pageCss' => 'borrowing.css',
            'records' => $this->buildBorrowRecords(),
        ]);
    }

    /**
     * GET /tools/borrowing/refresh - the Borrowing table's rows (pre-rendered)
     * plus the popup details, as JSON, for the page's polling script.
     */
    public function borrowingRefresh()
    {
        if (!session()->get('isLoggedIn')) {
            return $this->response->setStatusCode(401)->setJSON(['error' => 'Unauthorized']);
        }

        helper('facilities');
        $records = $this->buildBorrowRecords();
        $badgeClassFor = fn($status) => match ($status) {
            'Borrowed'          => 'badge blue',
            'Overdue'           => 'badge red',
            'Pending approval'  => 'badge amber',
            'Returned'          => 'badge green',
            'Consumed'          => 'badge dept',
            default             => 'badge amber',
        };

        return $this->response->setJSON([
            'rows_html' => view('Tools/_borrow_rows', ['recordList' => $records]),
            'details'   => tool_borrow_details($records, $badgeClassFor),
        ]);
    }

    /** Redirect when the role is limited to some tool categories (ToolsScope) and any of these is outside them. */
    private function denyOutsideToolScope(?string ...$categories)
    {
        foreach ($categories as $category) {
            if (!ToolsScope::allowsCategory($this->userRole(), $category)) {
                return redirect()->back()->withInput()->with('error', 'You can only manage tools in your own categories.');
            }
        }

        return null;
    }

    private function categoryView(string $category)
    {
        if (!session()->get('isLoggedIn')) {
            return redirect()->to('/login');
        }

        $data = $this->buildToolsData($category);
        $data['pageCss'] = 'tools.css';

        return view('tools/index', $data);
    }

    // Per-tool "View Details" popup data — usage count and full borrow
    // history, same idea as VehicleController's per-vehicle fuel/trip
    // history popup, so a piece of equipment (e.g. a sports set) shows how
    // many times it's been borrowed and by whom, not just its current status.
    private function buildToolDetails(array $tools): array
    {
        $returnModel = new ReturnModel();
        $details = [];
        foreach ($tools as $t) {
            $history = $this->borrowModel->getForTool((int) $t['id']);
            $details[$t['id']] = [
                'name'        => $t['asset_name'],
                'code'        => $t['asset_code'] ?: '—',
                'category'    => $t['category'] === 'Consumable' ? 'Supplies & Materials' : $t['category'],
                'location'    => $t['location'] ?: 'Unassigned',
                'custodian'   => $t['custodian_name'] ?? 'Unassigned',
                'condition'   => $t['condition_status'],
                'availability' => $t['availability'],
                'unit'        => $t['category'] === 'Consumable'
                    ? ((float) ($t['current_stock'] ?? 0) . ' ' . ($t['unit'] ?: 'pcs') . ' in stock')
                    : null,
                'unitType'    => $t['category'] === 'Consumable' ? ucfirst((string) ($t['unit'] ?: 'pcs')) : null,
                'stockQty'    => $t['category'] === 'Consumable' ? (string) ((float) ($t['current_stock'] ?? 0) + 0) : null,
                'timesBorrowed' => count($history),
                'history' => array_map(function ($h) use ($t, $returnModel) {
                    // A borrow can be returned across more than one "Mark
                    // Returned" click — sum every return against it for the
                    // true quantity returned so far, rather than assuming
                    // it always equals the full borrowed amount.
                    $returnedSum = $returnModel->where('borrow_id', $h['id'])
                        ->selectSum('quantity_returned')->selectMax('return_date')->first();
                    $returnedQty = (float) ($returnedSum['quantity_returned'] ?? 0);
                    // The latest return's date; older records marked Returned may have none saved.
                    $returnedOn  = !empty($returnedSum['return_date'])
                        ? date('M j, Y', strtotime($returnedSum['return_date']))
                        : ($h['status'] === 'Returned' ? 'Not recorded' : '—');

                    return [
                        'borrower'        => $h['borrower'] ?: 'Not on record',
                        'department'      => $h['department'] ?: '—',
                        'borrowed'        => !empty($h['borrowed_date']) ? date('M j, Y', strtotime($h['borrowed_date'])) : '—',
                        'due'             => !empty($h['expected_return']) ? date('M j, Y', strtotime($h['expected_return'])) : '—',
                        'returned'        => $returnedOn,
                        'status'          => $h['status'],
                        'quantity'        => (float) ($h['quantity'] ?? 1),
                        'returnedQuantity'=> $returnedQty > 0 ? $returnedQty : null,
                        'unit'            => $t['unit'] ?: 'pcs',
                    ];
                }, array_slice($history, 0, 20)),
            ];
        }
        return $details;
    }

    // POST /tools/qr-pdf - PDF sheet of QR codes (asset code inside, which is
    // exactly what the mobile app's scan-borrow / scan-return reads). The
    // browser draws the QR pictures; Libraries\QrSheetPdf lays them out.
    public function qrPdf()
    {
        if (!session()->get('isLoggedIn')) {
            return redirect()->to('/login');
        }

        helper('facilities');
        $paperKey = (string) $this->request->getPost('paper');
        $per      = (int) $this->request->getPost('per');
        $back     = (string) ($this->request->getPost('back') ?: 'tools');
        if (!isset(QrSheetPdf::PAPERS[$paperKey]) || !isset(QrSheetPdf::GRIDS[$per])) {
            return redirect()->to($back)->with('error', 'Choose the bond paper and how many QR codes per sheet.');
        }

        $images   = json_decode((string) $this->request->getPost('images'), true) ?: [];
        $category = trim((string) $this->request->getPost('category'));
        if ($resp = $this->denyOutsideToolScope($category)) return $resp;
        $only     = trim((string) $this->request->getPost('only'));

        $builder = $this->toolsModel->where('is_archived', 0)->where('asset_code IS NOT NULL')->where("asset_code <> ''");
        if ($category !== '') {
            $builder->where('category', $category);
        }
        $items = [];
        foreach ($builder->orderBy('category', 'ASC')->orderBy('asset_name', 'ASC')->findAll() as $t) {
            $img = $images[$t['asset_code']] ?? '';
            if (!is_string($img) || !preg_match('#^data:image/png;base64,[A-Za-z0-9+/=]+$#', $img)) continue;
            if ($only !== '' && $t['asset_code'] !== $only) continue;
            $items[] = ['name' => $t['asset_name'], 'place' => $t['asset_code'] . ($t['category'] ? ' · ' . $t['category'] : ''), 'img' => $img];
        }
        if (!$items) {
            return redirect()->to($back)->with('error', 'No tools with a QR code to print.');
        }

        $label = $category !== '' ? tool_cat_label($category) . ' QR Codes' : 'Equipment QR Codes';
        $pdf   = QrSheetPdf::render($items, $paperKey, $per, $label, 'item(s)');

        return $this->response
            ->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', 'inline; filename="fu-ubra-tool-qr-codes-' . date('Y-m-d') . '.pdf"')
            ->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->setBody($pdf);
    }

    private function getStatCounts(): array
    {
        return [
            'total_tools'       => $this->toolsModel->where('is_archived', 0)->countAllResults(),
            'available_tools'   => $this->toolsModel->where('availability', 'Available')->where('is_archived', 0)->countAllResults(),
            'borrowed_tools'    => $this->toolsModel->where('availability', 'Borrowed')->where('is_archived', 0)->countAllResults(),
            'maintenance_tools' => $this->toolsModel->where('availability', 'Maintenance')->where('is_archived', 0)->countAllResults(),
            'disposal_tools'    => $this->toolsModel->where('availability', 'Disposal')->where('is_archived', 0)->countAllResults(),
            'consumable_tools'  => $this->toolsModel->where('category', 'Consumable')->where('is_archived', 0)->countAllResults(),
        ];
    }

    public function add()
    {
        if ($resp = $this->denyOutsideToolScope($this->request->getPost('category'))) return $resp;
        $custodianName = $this->request->getPost('custodian_id') ?? $this->request->getPost('custodian');
        $name = trim((string) $this->request->getPost('asset_name'));
        $code = trim((string) $this->request->getPost('asset_code'));
        if ($name === '') {
            return redirect()->back()->withInput()->with('error', 'Asset name is required.');
        }
        if ($code !== '' && $this->toolsModel->where('asset_code', $code)->countAllResults() > 0) {
            return redirect()->back()->withInput()->with('error', "Asset code {$code} is already used by another tool.");
        }

        $this->toolsModel->insert([
            'asset_name'       => $name,
            'asset_code'       => $code !== '' ? $code : null,
            'category'         => $this->request->getPost('category'),
            'location'         => $this->request->getPost('location'),
            'custodian'        => $custodianName,
            'condition_status' => $this->request->getPost('condition_status') ?? 'Excellent',
            'availability'     => 'Available',
            'unit'             => $this->request->getPost('unit') ?: 'pcs',
            'last_activity_at' => date('Y-m-d H:i:s'),
        ]);
        $this->logActivity('Tools', "Added asset {$name}");

        return redirect()->to('/tools')->with('success', 'Asset added successfully.');
    }

    public function edit($id)
    {
        if ($resp = $this->denyOutsideToolScope($this->toolsModel->find($id)['category'] ?? null, $this->request->getPost('category'))) return $resp;
        $custodianName = $this->request->getPost('custodian_id') ?? $this->request->getPost('custodian');
        $name = trim((string) $this->request->getPost('asset_name'));
        $code = trim((string) $this->request->getPost('asset_code'));
        if ($name === '') {
            return redirect()->back()->withInput()->with('error', 'Asset name is required.');
        }
        if ($code !== '' && $this->toolsModel->where('asset_code', $code)->where('id !=', $id)->countAllResults() > 0) {
            return redirect()->back()->withInput()->with('error', "Asset code {$code} is already used by another tool.");
        }

        $this->toolsModel->update($id, [
            'asset_name'       => $name,
            'asset_code'       => $code !== '' ? $code : null,
            'category'         => $this->request->getPost('category'),
            'location'         => $this->request->getPost('location'),
            'custodian'        => $custodianName,
            'condition_status' => $this->request->getPost('condition_status'),
            'unit'             => $this->request->getPost('unit') ?: 'pcs',
            'last_activity_at' => date('Y-m-d H:i:s'),
        ]);
        $this->logActivity('Tools', "Updated asset {$name} (#{$id})");

        return redirect()->to('/tools')->with('success', 'Asset updated successfully.');
    }

    public function delete($id)
    {
        if ($resp = $this->requireAdmin()) return $resp;

        // Not separately logged here — Information Hub already tracks
        // archived tools natively via is_archived, so this stays as-is to
        // avoid a duplicate entry for the same event.
        $this->toolsModel->update($id, [
            'is_archived' => 1,
            'archived_at' => date('Y-m-d H:i:s'),
        ]);

        return redirect()->to('/tools')->with('success', 'Asset archived.');
    }

    // Consumable items don't get archived when they run low — they get refilled.
    public function refillStock($id)
    {
        $qty = (float) $this->request->getPost('quantity');
        $item = $this->toolsModel->find($id);
        if (!$item || $qty <= 0) {
            return redirect()->to('/tools/consumable')->with('error', 'Invalid refill quantity.');
        }

        $this->toolsModel->update($id, [
            'current_stock'     => (float) ($item['current_stock'] ?? 0) + $qty,
            'last_activity_at'  => date('Y-m-d H:i:s'),
        ]);

        $this->refillLogModel->insert([
            'tool_id'        => $id,
            'asset_name'     => $item['asset_name'],
            'quantity_added' => $qty,
            'performed_by'   => (string) (session()->get('full_name') ?? session()->get('emp_id') ?? 'Unknown'),
            'performed_at'   => date('Y-m-d H:i:s'),
        ]);
        $this->logActivity('Tools', "Refilled {$item['asset_name']} by {$qty}");

        return redirect()->to('/tools/consumable')->with('success', $item['asset_name'] . ' refilled by ' . $qty . '.');
    }

    // --- BORROW ---
    public function borrow($toolId)
    {
        // Server-side double-booking guard — a tool that's already borrowed
        // can't be borrowed again by someone else, regardless of what the UI shows.
        $tool = $this->toolsModel->find($toolId);
        if ($resp = $this->denyOutsideToolScope($tool['category'] ?? null)) return $resp;
        if (!$tool || $tool['availability'] !== 'Available') {
            return redirect()->to('/tools')->with('error', 'That tool is not available to borrow right now.');
        }

        $borrowerName   = $this->request->getPost('borrower_id') ?? $this->request->getPost('borrower');
        $department     = $this->request->getPost('department');
        $expectedReturn = $this->request->getPost('expected_return');

        // One transaction: lock the tool, make sure nobody took it a moment ago, then save the record and the new status together.
        $saved = $this->atomic(function () use ($toolId, $borrowerName, $department, $expectedReturn) {
            $locked = $this->lockRow('tools', (int) $toolId);
            if (!$locked || $locked['availability'] !== 'Available') {
                throw new \RuntimeException('That tool was just taken by someone else. Refresh the list.');
            }
            $this->borrowModel->insert([
                'tool_id'           => $toolId,
                'borrower'         => $borrowerName,
                'department'       => $department,
                'borrowed_date'    => date('Y-m-d'),
                'expected_return'   => $expectedReturn,
                'condition_on_borrow' => $this->request->getPost('condition_on_borrow') ?? 'Excellent',
                'status'           => 'Borrowed',
                'created_at'       => date('Y-m-d H:i:s'),
                'last_activity_at' => date('Y-m-d H:i:s'),
            ]);
            $this->toolsModel->update($toolId, [
                'availability' => 'Borrowed',
                'last_activity_at' => date('Y-m-d H:i:s'),
            ]);
        });
        if (!$saved['ok']) {
            return redirect()->to('/tools')->with('error', $saved['error']);
        }

        $dueText = !empty($expectedReturn) ? date('M j, Y', strtotime($expectedReturn)) : 'no due date set';
        if (($tool['category'] ?? '') === 'Sports Equipment') {
            (new NotificationModel())->notifySports(
                'Sports Equipment Borrowed',
                "{$tool['asset_name']} borrowed by " . ($borrowerName ?: 'an unrecorded borrower')
                    . ($department ? " ({$department})" : '') . " — due back on {$dueText}."
            );
            return redirect()->to('/tools')->with('success', 'Tool marked as borrowed.');
        }
        (new NotificationModel())->insert([
            'category'    => 'Tool Borrowed',
            'description' => "{$tool['asset_name']} borrowed by " . ($borrowerName ?: 'an unrecorded borrower')
                . ($department ? " ({$department})" : '') . " — due back on {$dueText}.",
            'recipient'   => 'Equipment Office',
            'priority'    => 'MODERATE',
            'status'      => 'Active',
            'is_read'     => 0,
            'created_at'  => date('Y-m-d H:i:s'),
        ]);

        return redirect()->to('/tools')->with('success', 'Tool marked as borrowed.');
    }

    // --- RETURN ---
    public function returnTool($toolId)
    {
        $tool = $this->toolsModel->find($toolId);
        if ($resp = $this->denyOutsideToolScope($tool['category'] ?? null)) return $resp;
        if (!$tool) {
            return redirect()->to('/tools')->with('error', 'Tool not found.');
        }

        // Consumables are used up when borrowed, not checked out — see the
        // matching guard in Api::toolsScanReturn() for the mobile app.
        if ($tool['category'] === 'Consumable') {
            return redirect()->to('/tools/borrowing')->with('error', "{$tool['asset_name']} is a consumable — it's used up when borrowed and can't be returned.");
        }

        $borrowRecord = $this->borrowModel
            ->where('tool_id', $toolId)
            ->where('status', 'Borrowed')
            ->orderBy('id', 'DESC')
            ->first();

        if (!$borrowRecord) {
            return redirect()->to('/tools')->with('error', "{$tool['asset_name']} isn't currently marked as borrowed.");
        }

        $returnModel = new ReturnModel();
        $stockTracked = $tool['current_stock'] !== null;

        // Same "return across more than one scan" support as the mobile
        // app's toolsScanReturn() — work out what's still outstanding on
        // this borrow record net of any earlier partial returns against it.
        $alreadyReturned = $returnModel->where('borrow_id', $borrowRecord['id'])
            ->selectSum('quantity_returned')->first();
        $outstanding = (float) $borrowRecord['quantity'] - (float) ($alreadyReturned['quantity_returned'] ?? 0);

        $returnedQty = $stockTracked && $this->request->getPost('quantity') !== null
            ? (float) $this->request->getPost('quantity')
            : $outstanding;

        if ($returnedQty <= 0) {
            return redirect()->to('/tools/borrowing')->with('error', 'Quantity must be greater than zero.');
        }
        if ($returnedQty > $outstanding) {
            return redirect()->to('/tools/borrowing')->with('error', "Only {$outstanding} {$tool['asset_name']} currently borrowed on this record.");
        }

        $condition = $this->request->getPost('condition_on_return') ?? 'Excellent';
        $remarks   = $this->request->getPost('remarks');
        $isFullReturn = $returnedQty >= $outstanding;

        // One transaction: lock the borrow record and the tool, make sure nobody returned it a moment ago, then save all three changes together.
        $saved = $this->atomic(function () use ($borrowRecord, $toolId, $returnModel, $returnedQty, $isFullReturn, $condition, $remarks, $stockTracked) {
            $lockedBorrow = $this->lockRow('borrow_records', (int) $borrowRecord['id']);
            if (!$lockedBorrow || $lockedBorrow['status'] !== 'Borrowed') {
                throw new \RuntimeException('This tool was just returned by someone else. Refresh the list.');
            }
            $lockedTool = $this->lockRow('tools', (int) $toolId);
            $this->borrowModel->update($borrowRecord['id'], [
                'status'            => $isFullReturn ? 'Returned' : 'Borrowed',
                'last_activity_at'  => date('Y-m-d H:i:s'),
            ]);
            $returnModel->insert([
                'borrow_id'         => $borrowRecord['id'],
                'tool_id'           => $toolId,
                'quantity_returned' => $returnedQty,
                'returned_by'       => $borrowRecord['borrower'],
                'return_date'       => date('Y-m-d'),
                'condition_status'  => $condition,
                'remarks'           => $remarks,
            ]);
            $this->toolsModel->update($toolId, [
                'availability'      => 'Available',
                'condition_status'  => $condition,
                'current_stock'     => $stockTracked ? (float) $lockedTool['current_stock'] + $returnedQty : $lockedTool['current_stock'],
                'last_activity_at'  => date('Y-m-d H:i:s'),
            ]);
        });
        if (!$saved['ok']) {
            return redirect()->to('/tools')->with('error', $saved['error']);
        }

        if (($tool['category'] ?? '') === 'Sports Equipment' && $condition === 'Poor') {
            (new NotificationModel())->notifySports('Sports Equipment Needs Repair', "{$tool['asset_name']} was returned in Poor condition.", 'MODERATE');
        }

        return redirect()->to('/tools')->with('success', 'Asset marked as returned.');
    }
}
