<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Flash;
use App\Core\Validator;
use App\Models\Expense;

final class ExpenseController
{
    public function index(): void
    {
        if (!Auth::check()) redirect('/login');
        $branchId = auth_branch();
        $user = Auth::user();

        $from  = $_GET['from']  ?? date('Y-m-01');
        $to    = $_GET['to']    ?? date('Y-m-d');
        $group = $_GET['group'] ?? null;
        $efd   = $_GET['efd']   ?? null; // with | without | null

        $expenses = Expense::listByBranch($branchId, $from, $to, $group, $efd);
        $total    = array_sum(array_map(fn($e) => (float)$e['amount'], $expenses));
        $groups   = Expense::byGroup($branchId, $from, $to);
        $count    = count($expenses);

        // EFD totals
        $efdWithTotal    = Expense::sumWithEfd($branchId, $from . ' 00:00:00', $to . ' 23:59:59');
        $efdWithoutTotal = Expense::sumWithoutEfd($branchId, $from . ' 00:00:00', $to . ' 23:59:59');
        $efdWithCount    = Expense::countWithEfd($branchId, $from . ' 00:00:00', $to . ' 23:59:59');
        $efdWithoutCount = Expense::countWithoutEfd($branchId, $from . ' 00:00:00', $to . ' 23:59:59');

        view('expenses/index', [
            'layout'    => 'app',
            'pageTitle' => 'Expenses',
            'user'      => $user,
            'expenses'  => $expenses,
            'total'     => $total,
            'groups'    => $groups,
            'count'     => $count,
            'from'      => $from,
            'to'        => $to,
            'activeGroup' => $group,
            'activeEfd' => $efd,
            'categoryGroups' => Expense::CATEGORIES,
            'efdWithTotal'    => $efdWithTotal,
            'efdWithoutTotal' => $efdWithoutTotal,
            'efdWithCount'    => $efdWithCount,
            'efdWithoutCount' => $efdWithoutCount,
            'topbarAction' => '<a href="' . url('/expenses/create') . '" class="topbar-action">'
                . '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/></svg>'
                . 'New Expense</a>',
        ]);
    }

    public function create(): void
    {
        if (!Auth::check()) redirect('/login');
        view('expenses/form', [
            'layout'    => 'app',
            'pageTitle' => 'New Expense',
            'user'      => Auth::user(),
            'expense'   => null,
            'categories' => Expense::CATEGORIES,
        ]);
    }

    public function store(): void
    {
        if (!Auth::check()) redirect('/login');

        $data = [
            'category'     => trim($_POST['category'] ?? ''),
            'description'  => trim($_POST['description'] ?? ''),
            'amount'       => (float)($_POST['amount'] ?? 0),
            'expense_date' => trim($_POST['expense_date'] ?? ''),
            'notes'        => trim($_POST['notes'] ?? ''),
            'has_efd_receipt' => isset($_POST['has_efd_receipt']) ? 1 : 0,
            'efd_receipt_number' => trim($_POST['efd_receipt_number'] ?? ''),
        ];

        $v = new Validator($data);
        $v->required('category', 'Category')
          ->required('description', 'Description')
          ->numeric('amount', 'Amount')
          ->required('expense_date', 'Date');

        if ($data['amount'] <= 0) {
            Flash::error('Amount must be greater than zero.');
            $_SESSION['_old'] = $data;
            redirect('/expenses/create');
        }

        if ($v->fails()) {
            foreach ($v->errors() as $msg) Flash::error($msg);
            $_SESSION['_old'] = $data;
            redirect('/expenses/create');
        }

        $receiptPath = $this->handleReceipt(null);
        if ($receiptPath === false) {
            $_SESSION['_old'] = $data;
            redirect('/expenses/create');
        }

        $data['branch_id'] = auth_branch();
        $data['receipt_image_path'] = $receiptPath;
        Expense::create($data);

        Flash::success('Expense recorded: ' . money($data['amount']));
        redirect('/expenses');
    }

    public function edit(int $id): void
    {
        if (!Auth::check()) redirect('/login');
        $expense = Expense::find($id);
        if (!$expense || (int)$expense['branch_id'] !== auth_branch()) {
            Flash::error('Expense not found.');
            redirect('/expenses');
        }
        view('expenses/form', [
            'layout'    => 'app',
            'pageTitle' => 'Edit Expense',
            'user'      => Auth::user(),
            'expense'   => $expense,
            'categories' => Expense::CATEGORIES,
        ]);
    }

    public function update(int $id): void
    {
        if (!Auth::check()) redirect('/login');
        $expense = Expense::find($id);
        if (!$expense || (int)$expense['branch_id'] !== auth_branch()) {
            Flash::error('Expense not found.');
            redirect('/expenses');
        }

        $data = [
            'category'     => trim($_POST['category'] ?? ''),
            'description'  => trim($_POST['description'] ?? ''),
            'amount'       => (float)($_POST['amount'] ?? 0),
            'expense_date' => trim($_POST['expense_date'] ?? ''),
            'notes'        => trim($_POST['notes'] ?? ''),
            'has_efd_receipt' => isset($_POST['has_efd_receipt']) ? 1 : 0,
            'efd_receipt_number' => trim($_POST['efd_receipt_number'] ?? ''),
        ];

        $v = new Validator($data);
        $v->required('category', 'Category')
          ->required('description', 'Description')
          ->numeric('amount', 'Amount')
          ->required('expense_date', 'Date');
        if ($v->fails() || $data['amount'] <= 0) {
            foreach ($v->errors() as $msg) Flash::error($msg);
            if ($data['amount'] <= 0) Flash::error('Amount must be greater than zero.');
            $_SESSION['_old'] = $data;
            redirect('/expenses/' . $id . '/edit');
        }

        $newPath = $this->handleReceipt($expense['receipt_image_path'] ?? null);
        if ($newPath === false) {
            redirect('/expenses/' . $id . '/edit');
        }

        Expense::update($id, $data);
        if ($newPath !== null) {
            Database::execute(
                "UPDATE expenses SET receipt_image_path = ? WHERE expense_id = ?",
                [$newPath, $id]
            );
        }

        Flash::success('Expense updated.');
        redirect('/expenses');
    }

    public function destroy(int $id): void
    {
        if (!Auth::check()) redirect('/login');
        require_role('ADMIN', 'MANAGER');
        $expense = Expense::find($id);
        if (!$expense || (int)$expense['branch_id'] !== auth_branch()) {
            Flash::error('Expense not found.');
            redirect('/expenses');
        }
        if (!empty($expense['receipt_image_path'])) {
            $this->deleteFile($expense['receipt_image_path']);
        }
        Expense::delete($id);
        Flash::success('Expense deleted.');
        redirect('/expenses');
    }

    public function summary(): void
    {
        if (!Auth::check()) redirect('/login');
        $from = $_GET['from'] ?? date('Y-m-01');
        $to   = $_GET['to']   ?? date('Y-m-d');
        $groups = Expense::byGroup(auth_branch(), $from, $to);

        $efdWith    = Expense::sumWithEfd(auth_branch(), $from . ' 00:00:00', $to . ' 23:59:59');
        $efdWithout = Expense::sumWithoutEfd(auth_branch(), $from . ' 00:00:00', $to . ' 23:59:59');

        view('expenses/summary', [
            'layout'    => 'app',
            'pageTitle' => 'Expense Summary',
            'user'      => Auth::user(),
            'groups'    => $groups,
            'from'      => $from,
            'to'        => $to,
            'efdWith'   => $efdWith,
            'efdWithout'=> $efdWithout,
        ]);
    }

    private function handleReceipt(?string $existingPath): string|false|null
    {
        $file = null;
        if (isset($_FILES['camera_image']) && $_FILES['camera_image']['error'] !== UPLOAD_ERR_NO_FILE) {
            $file = $_FILES['camera_image'];
        } elseif (isset($_FILES['receipt']) && $_FILES['receipt']['error'] !== UPLOAD_ERR_NO_FILE) {
            $file = $_FILES['receipt'];
        }
        return $file === null ? null : $this->storeReceipt($file, $existingPath);
    }

    /** Save a receipt (photo or PDF) in the database and return "db:ID". */
    private function storeReceipt(array $file, ?string $existingPath): string|false
    {
        if (in_array($file['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) || $file['size'] > 10 * 1024 * 1024) {
            Flash::error('File is too big (max 10 MB).'); return false;
        }
        if ($file['error'] !== UPLOAD_ERR_OK) { Flash::error('Upload failed. Please try again.'); return false; }

        $mime = mime_content_type($file['tmp_name']);
        if ($mime === 'application/pdf') {
            if ($file['size'] > 4 * 1024 * 1024) { Flash::error('PDF max 4 MB.'); return false; }
            $data = file_get_contents($file['tmp_name']);
            $outMime = 'application/pdf'; $ext = 'pdf';
        } elseif (in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
            $data = $this->shrinkImage($file['tmp_name'], $mime);
            if ($data === null) { Flash::error('Could not read that image.'); return false; }
            $outMime = 'image/jpeg'; $ext = 'jpg';
        } else {
            Flash::error('Must be JPG, PNG, WEBP or PDF.'); return false;
        }

        try {
            $id = Database::insert(
                "INSERT INTO expense_files (branch_id, mime, file_name, file_data) VALUES (?, ?, ?, ?)",
                [auth_branch(), $outMime, 'receipt_' . date('Ymd_His') . '.' . $ext, $data]
            );
        } catch (\Throwable $e) {
            error_log('Receipt save failed: ' . $e->getMessage());
            Flash::error('Could not save the receipt. Please try again.');
            return false;
        }
        if ($existingPath) $this->deleteFile($existingPath);
        return 'db:' . $id;
    }

    /** Re-encode a photo as a smaller JPEG (max 1600px), keeping phone rotation right. */
    private function shrinkImage(string $path, string $mime): ?string
    {
        @ini_set('memory_limit', '256M');
        $raw = @file_get_contents($path);
        $img = $raw === false ? false : @imagecreatefromstring($raw);
        if (!$img) return null;

        if ($mime === 'image/jpeg' && function_exists('exif_read_data')) {
            $exif  = @exif_read_data($path);
            $angle = [3 => 180, 6 => -90, 8 => 90][(int)($exif['Orientation'] ?? 1)] ?? 0;
            if ($angle) { $rot = imagerotate($img, $angle, 0); if ($rot) $img = $rot; }
        }

        $w = imagesx($img); $h = imagesy($img);
        $scale = min(1.0, 1600 / max($w, $h));
        $nw = max(1, (int)round($w * $scale)); $nh = max(1, (int)round($h * $scale));
        $out = imagecreatetruecolor($nw, $nh);
        imagefill($out, 0, 0, imagecolorallocate($out, 255, 255, 255));   // white behind transparent PNGs
        imagecopyresampled($out, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);

        ob_start();
        imagejpeg($out, null, 82);
        $jpeg = ob_get_clean();
        return ($jpeg !== false && $jpeg !== '') ? $jpeg : null;
    }

    private function deleteFile(string $path): void
    {
        if (str_starts_with($path, 'db:')) {
            Database::execute("DELETE FROM expense_files WHERE file_id = ? AND branch_id = ?", [(int)substr($path, 3), auth_branch()]);
            return;
        }
        $full = dirname(__DIR__, 2) . '/public/uploads/' . $path;
        if (is_file($full)) @unlink($full);
    }

    // ---------- GET /files/receipt/{id} ----------
    public function receiptFile(int $id): void
    {
        if (!Auth::check()) { http_response_code(401); echo 'Please log in.'; return; }
        $row = Database::first(
            "SELECT mime, file_name, file_data FROM expense_files WHERE file_id = ? AND branch_id = ?",
            [$id, auth_branch()]
        );
        if (!$row) { http_response_code(404); echo 'Receipt not found.'; return; }
        header('Content-Type: ' . $row['mime']);
        header('Content-Length: ' . strlen($row['file_data']));
        header('Content-Disposition: inline; filename="' . preg_replace('/[^A-Za-z0-9._-]/', '_', $row['file_name']) . '"');
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, max-age=86400');
        echo $row['file_data'];
    }
}
