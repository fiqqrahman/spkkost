<?php

namespace App\Controllers;

use App\Models\BookingModel;
use App\Models\PaymentModel;
use App\Libraries\UploadFileManager;
use App\Libraries\PaymentUploadPolicy;
use App\Libraries\BookingWorkflow;
use Throwable;

class Tenant extends BaseController
{
    // Koneksi database utama
    protected \CodeIgniter\Database\BaseConnection $db;

    // Instance model untuk entitas pemesanan
    private BookingModel $bookingModel;

    // Instance model untuk entitas pembayaran
    private PaymentModel $paymentModel;

    private UploadFileManager $uploadFileManager;

    // Konstruktor controller untuk menginisialisasi model dan koneksi database
    public function __construct()
    {
        $this->db           = \Config\Database::connect();
        $this->bookingModel = new BookingModel();
        $this->paymentModel = new PaymentModel();
        $this->uploadFileManager = new UploadFileManager();
    }

    // Menampilkan halaman dashboard utama untuk penyewa kost
    public function index(): \CodeIgniter\HTTP\RedirectResponse|string
    {
        // Validasi hak akses session penyewa kost
        if (!session()->get('is_logged_in') || session()->get('role') !== 'tenant') {
            return redirect()->to(base_url('/login'))->with('error', 'Akses khusus penyewa kost.');
        }

        // Ambil ID user dari session aktif
        $userId = (int)session()->get('user_id');

        // Ambil daftar booking aktif milik penyewa
        $myBookings = $this->bookingModel
            ->select('bookings.*, kosts.name as kost_name, kosts.price as kost_price, kosts.image as kost_image')
            ->join('kosts', 'kosts.id = bookings.kost_id')
            ->where('bookings.user_id', $userId)
            ->whereNotIn('bookings.status', ['terminated', 'rejected'])
            ->orderBy('bookings.id', 'DESC')
            ->paginate(10, 'tenantBookings');
        $bookingPager = $this->bookingModel->pager;

        // Ambil semua pembayaran dalam satu query, lalu petakan per booking.
        $bookingIds = array_map('intval', array_column($myBookings, 'id'));
        $paymentsByBooking = [];
        if ($bookingIds !== []) {
            $payments = $this->paymentModel
                ->whereIn('booking_id', $bookingIds)
                ->orderBy('id', 'DESC')
                ->findAll();
            foreach ($payments as $payment) {
                $paymentsByBooking[(int)$payment['booking_id']][] = $payment;
            }
        }
        foreach ($myBookings as &$b) {
            $b['payments'] = $paymentsByBooking[(int)$b['id']] ?? [];
        }
        unset($b);

        // Rendisi view dashboard penyewa membawa data pemesanan
        return view('tenant_dashboard', [
            'myBookings' => $myBookings,
            'bookingPager' => $bookingPager,
        ]);
    }

    // Mengunggah berkas bukti pembayaran sewa/DP
    public function uploadPayment(): \CodeIgniter\HTTP\RedirectResponse
    {
        // Pengecekan otorisasi session penyewa
        if (!session()->get('is_logged_in') || session()->get('role') !== 'tenant') {
            return redirect()->to(base_url('/login'))->with('error', 'Akses ditolak.');
        }

        // Aturan validasi input formulir pembayaran
        $rules = PaymentUploadPolicy::rules();

        // Jalankan validasi input formulir
        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('error', $this->validator->listErrors());
        }

        // Tangkap data dari request POST
        $userId    = (int)session()->get('user_id');
        $bookingId = (int)$this->request->getPost('booking_id');
        $amount    = (float)$this->request->getPost('amount');
        $periodMonth = $this->request->getPost('period_month');
        if (! is_string($periodMonth) || ! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $periodMonth)) {
            return redirect()->back()->withInput()->with('error', 'Pilih periode tagihan dengan format bulan dan tahun yang valid.');
        }
        if ($periodMonth > date('Y-m')) {
            return redirect()->back()->withInput()->with('error', 'Periode pembayaran tidak boleh berada di masa depan.');
        }

        // Tangkap data dari request POST
        $booking = $this->bookingModel->where('id', $bookingId)->where('user_id', $userId)->first();
        if (!$booking || $booking['status'] !== 'approved') {
            return redirect()->back()->with('error', 'Transaksi pembayaran tidak valid atau booking belum disetujui.');
        }
        if ($amount > (float)$this->db->table('kosts')->select('price')->where('id', $booking['kost_id'])->get()->getRow()->price) {
            return redirect()->back()->withInput()->with('error', 'Nominal pembayaran tidak boleh melebihi tarif sewa satu bulan.');
        }
        $monthlyRent = (float)$this->db->table('kosts')->select('price')->where('id', $booking['kost_id'])->get()->getRow()->price;
        $billingState = $this->db->query(
            "SELECT COALESCE(SUM(CASE WHEN status = 'verified' THEN amount ELSE 0 END), 0) AS paid_amount,
                    COALESCE(SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END), 0) AS pending_count
             FROM payments WHERE booking_id = ? AND period_month = ?",
            [$bookingId, $periodMonth],
        )->getRowArray();
        if ((int)$billingState['pending_count'] > 0) {
            return redirect()->back()->with('error', 'Bukti pembayaran periode ini masih menunggu verifikasi.');
        }
        if ((float)$billingState['paid_amount'] + $amount > $monthlyRent) {
            return redirect()->back()->withInput()->with('error', 'Total pembayaran periode ini tidak boleh melebihi tarif sewa bulanan.');
        }

        // Memproses pengungahan file bukti bayar
        $file = $this->request->getFile('proof_image');
        if (! $file || ! $file->isValid() || $file->hasMoved()) {
            return redirect()->back()->with('error', 'Gagal memproses berkas gambar.');
        }

        $uploadDirectory = WRITEPATH . 'uploads/payments/';
        try {
            $this->uploadFileManager->storeWithTransaction(
                $file,
                $uploadDirectory,
                $this->db,
                function (string $fileName) use ($userId, $bookingId, $amount, $periodMonth, $monthlyRent): int|false {
                    $lockedBooking = $this->db->query(
                        'SELECT id FROM bookings WHERE id = ? AND user_id = ? AND status = ? FOR UPDATE',
                        [$bookingId, $userId, 'approved'],
                    )->getRowArray();
                    if (! $lockedBooking) {
                        throw new \RuntimeException('BOOKING_NOT_PAYABLE');
                    }

                    $state = $this->db->query(
                        "SELECT COALESCE(SUM(CASE WHEN status = 'verified' THEN amount ELSE 0 END), 0) AS paid_amount,
                                COALESCE(SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END), 0) AS pending_count
                         FROM payments WHERE booking_id = ? AND period_month = ?",
                        [$bookingId, $periodMonth],
                    )->getRowArray();
                    if ((int)$state['pending_count'] > 0 || (float)$state['paid_amount'] + $amount > $monthlyRent) {
                        throw new \RuntimeException('PAYMENT_PERIOD_LIMIT');
                    }

                    return $this->paymentModel->insert([
                        'booking_id'   => $bookingId,
                        'invoice_code' => 'INV-' . date('Ym') . '-' . strtoupper(bin2hex(random_bytes(4))),
                        'period_month' => $periodMonth,
                        'amount'       => $amount,
                        'proof_image'  => $fileName,
                        'payment_date' => date('Y-m-d H:i:s'),
                        'status'       => 'pending',
                    ]);
                },
            );
        } catch (Throwable $exception) {
            log_message('error', 'Payment upload failed: {message}', ['message' => $exception->getMessage()]);

            if ($exception->getMessage() === 'PAYMENT_PERIOD_LIMIT') {
                return redirect()->back()->with('error', 'Pembayaran periode ini masih diproses atau jumlahnya melebihi sisa tagihan.');
            }
            if ($exception->getMessage() === 'BOOKING_NOT_PAYABLE') {
                return redirect()->back()->with('error', 'Booking sudah tidak aktif untuk pengajuan pembayaran.');
            }

            return redirect()->back()->withInput()->with('error', 'Pembayaran gagal disimpan. Silakan coba lagi.');
        }

        return redirect()->to(base_url('/tenant/dashboard'))->with('success', 'Bukti pembayaran berhasil dikirim. Menunggu verifikasi pemilik kost.');
    }

    // Mengajukan penghentian sewa unit kost
    public function requestTermination(): \CodeIgniter\HTTP\RedirectResponse
    {
        // Pengecekan otorisasi session penyewa
        if (!session()->get('is_logged_in') || session()->get('role') !== 'tenant') {
            return redirect()->to(base_url('/login'))->with('error', 'Akses ditolak.');
        }

        // Aturan validasi pengajuan berhenti sewa
        $rules = [
            'booking_id'         => 'required|numeric',
            'termination_reason' => 'required|min_length[5]'
        ];

        // Jalankan validasi input
        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('error', $this->validator->listErrors());
        }

        // Tangkap data input dari POST request
        $userId             = (int)session()->get('user_id');
        $bookingId          = (int)$this->request->getPost('booking_id');
        $terminationReason = (string)$this->request->getPost('termination_reason');

        // Validasi keberadaan hunian aktif
        $booking = $this->bookingModel->where('id', $bookingId)->where('user_id', $userId)->first();
        if (!$booking || $booking['status'] !== 'approved') {
            return redirect()->back()->with('error', 'Pengajuan berhenti sewa hanya dapat dilakukan untuk hunian aktif.');
        }

        $transition = (new BookingWorkflow())->tenantRequestsTermination($booking['status'], $terminationReason);
        if ($transition === null) {
            return redirect()->back()->with('error', 'Status booking tidak mengizinkan pengajuan berhenti sewa.');
        }

        try {
            $updated = $this->db->table('bookings')
                ->where('id', $bookingId)
                ->where('user_id', $userId)
                ->where('status', 'approved')
                ->update($transition);
            if (! $updated || $this->db->affectedRows() !== 1) {
                throw new \RuntimeException('The booking state changed before the termination request was saved.');
            }
        } catch (Throwable $exception) {
            log_message('error', 'Termination request failed: {message}', ['message' => $exception->getMessage()]);

            return redirect()->back()->withInput()->with('error', 'Pengajuan berhenti sewa gagal disimpan. Silakan coba lagi.');
        }

        return redirect()->to(base_url('/tenant/dashboard'))->with('success', 'Pengajuan berhenti sewa berhasil dikirimkan. Menunggu konfirmasi pemilik kost.');
    }
}
