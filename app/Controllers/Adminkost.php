<?php

namespace App\Controllers;

use App\Models\KostModel;
use App\Models\BookingModel;
use App\Models\PaymentModel;
use App\Libraries\UploadFileManager;
use App\Libraries\BookingWorkflow;
use Throwable;

class Adminkost extends BaseController
{
    private const MAX_KOST_IMAGES = 5;
    private const OWNER_IMAGE_QUOTA_BYTES = 104857600; // 100 MiB per owner.

    // Koneksi database utama
    protected \CodeIgniter\Database\BaseConnection $db;

    // Instance model untuk entitas kost
    private KostModel $kostModel;

    // Instance model untuk entitas pemesanan
    private BookingModel $bookingModel;

    // Instance model untuk entitas pembayaran
    private PaymentModel $paymentModel;

    private UploadFileManager $uploadFileManager;
    private BookingWorkflow $bookingWorkflow;

    // Konstruktor controller untuk inisialisasi modul dan koneksi DB
    public function __construct()
    {
        $this->db           = \Config\Database::connect();
        $this->kostModel    = new KostModel();
        $this->bookingModel = new BookingModel();
        $this->paymentModel = new PaymentModel();
        $this->uploadFileManager = new UploadFileManager();
        $this->bookingWorkflow = new BookingWorkflow();
    }

    // Menampilkan halaman utama dashboard owner kost
    public function index(): string
    {
        // Ambil ID user dari session aktif
        $userId  = (int)session()->get('user_id');

        // Ambil daftar kost yang dimiliki oleh user
        $myKosts = $this->kostModel->where('user_id', $userId)->orderBy('id', 'DESC')->paginate(10, 'kostPage');
        $ownerPager = $this->kostModel->pager;
        $ownerVerification = $this->db->table('owner_verifications')->where('owner_id', $userId)->get()->getRowArray();

        if (!empty($myKosts)) {
            // Ekstrak seluruh ID kost milik user
            $kostIds = array_column($myKosts, 'id');

            // Query join untuk mengambil fasilitas dari daftar kost terkait
            $featuresRaw = $this->db->table('kost_features')
                ->join('features', 'features.id = kost_features.feature_id')
                ->select('kost_features.kost_id, features.id as feature_id, features.name as feature_name')
                ->whereIn('kost_features.kost_id', $kostIds)
                ->get()
                ->getResultArray();

            // Peta ID fasilitas berdasarkan ID kost
            $kostFeaturesMap     = [];

            // Peta nama fasilitas berdasarkan ID kost
            $kostFeatureNamesMap = [];

            // Petakan fasilitas ke array pendukung berdasarkan ID kost
            foreach ($featuresRaw as $fr) {
                $kId = (int)$fr['kost_id'];
                $kostFeaturesMap[$kId][]     = (int)$fr['feature_id'];
                $kostFeatureNamesMap[$kId][] = $fr['feature_name'];
            }

            // Gabungkan fasilitas yang dipetakan ke dalam array data kost
            foreach ($myKosts as &$kost) {
                $kost['selected_features'] = $kostFeaturesMap[$kost['id']] ?? [];
                $kost['feature_names']     = $kostFeatureNamesMap[$kost['id']] ?? [];
            }
            unset($kost);

            // Ambil daftar pemesanan masuk untuk seluruh kost milik user
            $incomingBookings = $this->bookingModel
                ->select('bookings.*, kosts.name as kost_name, users.username as tenant_name, users.email as tenant_email')
                ->join('kosts', 'kosts.id = bookings.kost_id')
                ->join('users', 'users.id = bookings.user_id')
                ->whereIn('bookings.kost_id', $kostIds)
                ->whereNotIn('bookings.status', ['terminated', 'rejected'])
                ->orderBy('bookings.id', 'DESC')
                ->paginate(10, 'bookingPage');
            $bookingPager = $this->bookingModel->pager;

            // Ambil seluruh pembayaran sekaligus agar query tidak bertambah per booking.
            $bookingIds = array_map('intval', array_column($incomingBookings, 'id'));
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
            foreach ($incomingBookings as &$b) {
                $b['payments'] = $paymentsByBooking[(int)$b['id']] ?? [];
            }
            unset($b);
        } else {
            // Tetapkan array kosong jika owner tidak memiliki kost
            $incomingBookings = [];
            $bookingPager = null;
        }

        // Rendisi view dashboard dengan data yang diproses
        return view('adminkost', [
            'myKosts'          => $myKosts,
            'incomingBookings' => $incomingBookings,
            'ownerPager'       => $ownerPager,
            'bookingPager'     => $bookingPager ?? null,
            'ownerVerification' => $ownerVerification,
        ]);
    }

    // Menyimpan data kost baru ke database
    public function save(): \CodeIgniter\HTTP\RedirectResponse
    {
        $verification = $this->db->table('owner_verifications')->where('owner_id', (int)session()->get('user_id'))->get()->getRowArray();
        if (! $verification || $verification['status'] !== 'approved') {
            return redirect()->to(base_url('/owner/verification'))->with('error', 'Selesaikan verifikasi asosiasi sebelum mendaftarkan kost.');
        }

        // Aturan validasi input formulir
        $rules = [
            'name'      => 'required|min_length[3]|max_length[150]',
            'price'     => 'required|numeric|greater_than_equal_to[0]',
            'total_rooms' => [
                'rules' => 'required|is_natural_no_zero|less_than_equal_to[500]',
                'errors' => [
                    'required' => 'Jumlah kamar kost wajib diisi.',
                    'is_natural_no_zero' => 'Jumlah kamar harus berupa angka lebih dari nol.',
                    'less_than_equal_to' => 'Jumlah kamar maksimal 500.',
                ],
            ],
            'latitude'  => 'required|numeric',
            'longitude' => 'required|numeric',
            'images'    => [
                'rules' => 'uploaded[images]'
                    . '|is_image[images]'
                    . '|mime_in[images,image/jpg,image/jpeg,image/png,image/webp]'
                    . '|max_size[images,2048]',
                'errors' => [
                    'uploaded' => 'Harap unggah minimal satu foto.',
                    'is_image' => 'File yang diunggah harus berupa gambar valid.',
                    'mime_in'  => 'Ekstensi gambar yang diizinkan hanya JPG, JPEG, PNG, dan WEBP.',
                    'max_size' => 'Ukuran maksimal foto 2MB.'
                ]
            ]
        ];

        // Jalankan pemeriksaan validasi input
        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('error', implode(' ', array_values($this->validator->getErrors())));
        }

        // Tangkap data yang dikirim via method POST
        $userId    = (int)session()->get('user_id');
        $name      = $this->request->getPost('name');
        $price     = $this->request->getPost('price');
        $totalRooms = (int)$this->request->getPost('total_rooms');
        $latitude  = $this->request->getPost('latitude');
        $longitude = $this->request->getPost('longitude');
        $features  = $this->request->getPost('features') ?? [];

        $uploadedImages = [];
        $imageFiles     = $this->request->getFileMultiple('images');
        $uploadDirectory = ROOTPATH . 'public/uploads/kosts/';
        $transactionOpen = false;

        if (count($imageFiles ?? []) > self::MAX_KOST_IMAGES) {
            return redirect()->back()->withInput()->with('error', 'Maksimal lima foto untuk setiap kost.');
        }
        $incomingBytes = array_sum(array_map(static fn($file): int => (int)$file->getSize(), $imageFiles ?? []));
        if ($this->ownerKostImageUsageBytes($userId) + $incomingBytes > self::OWNER_IMAGE_QUOTA_BYTES) {
            return redirect()->back()->withInput()->with('error', 'Kuota penyimpanan foto akun pemilik sudah tercapai.');
        }

        try {
            $allowedMimes = ['image/jpg', 'image/jpeg', 'image/png', 'image/webp'];
            foreach ($imageFiles ?? [] as $file) {
                if (! $file->isValid() || $file->hasMoved()) {
                    throw new \RuntimeException('An uploaded kost image is invalid.');
                }
                if (! in_array($file->getMimeType(), $allowedMimes, true)) {
                    throw new \RuntimeException('An uploaded kost image has an unsupported MIME type.');
                }
                $uploadedImages[] = $this->uploadFileManager->store($file, $uploadDirectory);
            }

            if ($uploadedImages === []) {
                throw new \RuntimeException('At least one kost image is required.');
            }

            if (! $this->db->transBegin()) {
                throw new \RuntimeException('Could not start the kost transaction.');
            }
            $transactionOpen = true;

            $lockedOwner = $this->db->query('SELECT id FROM users WHERE id = ? FOR UPDATE', [$userId])->getRowArray();
            if (! $lockedOwner || $this->ownerKostImageUsageBytes($userId) + $incomingBytes > self::OWNER_IMAGE_QUOTA_BYTES) {
                throw new \RuntimeException('The owner photo storage quota has been reached.');
            }

            $kostData = [
                'user_id'   => $userId,
                'name'      => $name,
                'price'     => (float)$price,
                'latitude'  => (float)$latitude,
                'longitude' => (float)$longitude,
                'is_active' => 1,
                'is_full'   => 0,
                'total_rooms' => $totalRooms,
                'image'     => json_encode($uploadedImages),
            ];

            if ($this->kostModel->insert($kostData) === false) {
                throw new \RuntimeException('Could not insert the kost record.');
            }
            $kostId = (int)$this->kostModel->getInsertID();

            if (! empty($features) && is_array($features)) {
                $batchData = [];
                foreach ($features as $featureId) {
                    $batchData[] = [
                        'kost_id'    => $kostId,
                        'feature_id' => (int)$featureId,
                    ];
                }

                if ($this->db->table('kost_features')->insertBatch($batchData) === false) {
                    throw new \RuntimeException('Could not save the kost features.');
                }
            }

            if ($this->db->transStatus() === false || ! $this->db->transCommit()) {
                throw new \RuntimeException('Could not commit the kost transaction.');
            }
            $transactionOpen = false;
        } catch (Throwable $exception) {
            if ($transactionOpen) {
                $this->db->transRollback();
            }
            $this->uploadFileManager->deleteMany($uploadDirectory, $uploadedImages);
            log_message('error', 'Kost creation failed: {message}', ['message' => $exception->getMessage()]);

            return redirect()->back()->withInput()->with('error', 'Terjadi kesalahan saat menyimpan data.');
        }

        return redirect()->to(base_url('/owner/dashboard'))->with('success', 'Kost berhasil didaftarkan.');
    }

    // Mengubah status ketersediaan kamar kost (Penuh / Tersedia)
    public function toggleStatus(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        $userId = (int)session()->get('user_id');
        if (! $this->db->transBegin()) {
            return redirect()->back()->with('error', 'Status ketersediaan kost gagal diperbarui.');
        }

        try {
            $kost = $this->db->query(
                'SELECT id, is_full, total_rooms FROM kosts WHERE id = ? AND user_id = ? FOR UPDATE',
                [$id, $userId],
            )->getRowArray();
            if (! $kost) {
                throw new \RuntimeException('KOST_NOT_FOUND');
            }

            $newStatus = (int)$kost['is_full'] === 1 ? 0 : 1;
            if ($newStatus === 0) {
                $occupiedRooms = (int)$this->db->table('bookings')
                    ->where('kost_id', $id)
                    ->whereIn('status', ['approved', 'termination_requested'])
                    ->countAllResults();
                if ($occupiedRooms >= (int)($kost['total_rooms'] ?? 1)) {
                    throw new \RuntimeException('KOST_HAS_ACTIVE_BOOKING');
                }
            }

            if (! $this->db->table('kosts')->where('id', $id)->where('user_id', $userId)->update(['is_full' => $newStatus])) {
                throw new \RuntimeException('KOST_UPDATE_FAILED');
            }
            if (! $this->db->transCommit()) {
                throw new \RuntimeException('KOST_COMMIT_FAILED');
            }
        } catch (Throwable $exception) {
            $this->db->transRollback();
            if ($exception->getMessage() === 'KOST_NOT_FOUND') {
                return redirect()->to(base_url('/owner/dashboard'))->with('error', 'Akses ditolak.');
            }
            if ($exception->getMessage() === 'KOST_HAS_ACTIVE_BOOKING') {
                return redirect()->back()->with('error', 'Kost masih ditempati penyewa aktif dan belum bisa dibuka kembali.');
            }
            log_message('error', 'Kost availability update failed: {message}', ['message' => $exception->getMessage()]);
            return redirect()->back()->with('error', 'Status ketersediaan kost gagal diperbarui.');
        }

        return redirect()->to(base_url('/owner/dashboard'));
    }

    // Memperbarui data properti kost yang sudah ada
    public function update(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        $userId = (int)session()->get('user_id');

        // Pastikan properti memang milik user yang sedang login
        $kost   = $this->kostModel->where('id', $id)->where('user_id', $userId)->first();

        if (!$kost) {
            return redirect()->to(base_url('/owner/dashboard'))->with('error', 'Akses ilegal! Properti tidak ditemukan.');
        }

        // Aturan validasi pembaruan data
        $rules = [
            'name'      => 'required|min_length[3]|max_length[150]',
            'price'     => 'required|numeric|greater_than_equal_to[0]',
            'total_rooms' => [
                'rules' => 'required|is_natural_no_zero|less_than_equal_to[500]',
                'errors' => [
                    'required' => 'Jumlah kamar kost wajib diisi.',
                    'is_natural_no_zero' => 'Jumlah kamar harus berupa angka lebih dari nol.',
                    'less_than_equal_to' => 'Jumlah kamar maksimal 500.',
                ],
            ],
            'latitude'  => 'required|numeric',
            'longitude' => 'required|numeric',
            'images'    => [
                'rules' => 'permit_empty'
                    . '|uploaded[images]'
                    . '|is_image[images]'
                    . '|mime_in[images,image/jpg,image/jpeg,image/png,image/webp]'
                    . '|max_size[images,2048]',
                'errors' => [
                    'is_image' => 'File yang diunggah harus berupa gambar valid.',
                    'mime_in'  => 'Ekstensi gambar yang diizinkan hanya JPG, JPEG, PNG, dan WEBP.',
                    'max_size' => 'Ukuran maksimal foto 2MB.'
                ]
            ]
        ];

        // Jalankan validasi input
        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('error', implode(' ', array_values($this->validator->getErrors())));
        }

        $name           = $this->request->getPost('name');
        $price          = $this->request->getPost('price');
        $totalRooms     = (int)$this->request->getPost('total_rooms');
        $latitude       = $this->request->getPost('latitude');
        $longitude      = $this->request->getPost('longitude');
        $features       = $this->request->getPost('features') ?? [];
        $uploadedImages  = [];
        $imageFiles      = array_values(array_filter(
            $this->request->getFileMultiple('images') ?? [],
            static fn($file): bool => $file->getError() !== UPLOAD_ERR_NO_FILE,
        ));
        $uploadDirectory = ROOTPATH . 'public/uploads/kosts/';
        $oldImages       = $this->decodeKostImageNames($kost['image'] ?? null);
        $incomingBytes   = 0;
        $transactionOpen = false;

        if (count($imageFiles) > self::MAX_KOST_IMAGES) {
            return redirect()->back()->withInput()->with('error', 'Maksimal lima foto untuk setiap kost.');
        }
        if ($imageFiles !== []) {
            $incomingBytes = array_sum(array_map(static fn($file): int => (int)$file->getSize(), $imageFiles));
            if ($this->ownerKostImageUsageBytes($userId, $id) + $incomingBytes > self::OWNER_IMAGE_QUOTA_BYTES) {
                return redirect()->back()->withInput()->with('error', 'Kuota penyimpanan foto akun pemilik sudah tercapai.');
            }
        }

        try {
            $allowedMimes = ['image/jpg', 'image/jpeg', 'image/png', 'image/webp'];
            foreach ($imageFiles ?? [] as $file) {
                if (! $file->isValid() || $file->hasMoved()) {
                    throw new \RuntimeException('An uploaded kost image is invalid.');
                }
                if (! in_array($file->getMimeType(), $allowedMimes, true)) {
                    throw new \RuntimeException('An uploaded kost image has an unsupported MIME type.');
                }
                $uploadedImages[] = $this->uploadFileManager->store($file, $uploadDirectory);
            }

            if (! $this->db->transBegin()) {
                throw new \RuntimeException('Could not start the kost update transaction.');
            }
            $transactionOpen = true;

            $lockedKost = $this->db->query(
                'SELECT id FROM kosts WHERE id = ? AND user_id = ? FOR UPDATE',
                [$id, $userId],
            )->getRowArray();
            if (! $lockedKost) {
                throw new \RuntimeException('KOST_UPDATE_NOT_FOUND');
            }
            $occupiedRoomsNow = (int)$this->db->table('bookings')
                ->where('kost_id', $id)
                ->whereIn('status', ['approved', 'termination_requested'])
                ->countAllResults();
            if ($totalRooms < $occupiedRoomsNow) {
                throw new \RuntimeException('KOST_CAPACITY_BELOW_OCCUPANCY');
            }

            if ($uploadedImages !== []) {
                $lockedOwner = $this->db->query('SELECT id FROM users WHERE id = ? FOR UPDATE', [$userId])->getRowArray();
                if (! $lockedOwner || $this->ownerKostImageUsageBytes($userId, $id) + $incomingBytes > self::OWNER_IMAGE_QUOTA_BYTES) {
                    throw new \RuntimeException('The owner photo storage quota has been reached.');
                }
            }

            $updateData = [
                'name'      => $name,
                'price'     => (float)$price,
                'total_rooms' => $totalRooms,
                'latitude'  => (float)$latitude,
                'longitude' => (float)$longitude,
            ];

            if ($uploadedImages !== []) {
                $updateData['image'] = json_encode($uploadedImages);
            }

            if ($this->kostModel->update($id, $updateData) === false) {
                throw new \RuntimeException('Could not update the kost record.');
            }

            if ($this->db->table('kost_features')->where('kost_id', $id)->delete() === false) {
                throw new \RuntimeException('Could not replace the kost features.');
            }

            if (! empty($features) && is_array($features)) {
                $batchData = [];
                foreach ($features as $featureId) {
                    $batchData[] = [
                        'kost_id'    => (int)$id,
                        'feature_id' => (int)$featureId,
                    ];
                }

                if ($this->db->table('kost_features')->insertBatch($batchData) === false) {
                    throw new \RuntimeException('Could not save the updated kost features.');
                }
            }

            if ($this->db->transStatus() === false || ! $this->db->transCommit()) {
                throw new \RuntimeException('Could not commit the kost update transaction.');
            }
            $transactionOpen = false;
        } catch (Throwable $exception) {
            if ($transactionOpen) {
                $this->db->transRollback();
            }
            $this->uploadFileManager->deleteMany($uploadDirectory, $uploadedImages);
            if ($exception->getMessage() === 'KOST_CAPACITY_BELOW_OCCUPANCY') {
                return redirect()->back()->withInput()->with('error', 'Jumlah kamar tidak boleh kurang dari jumlah kamar yang sedang dihuni.');
            }
            log_message('error', 'Kost update failed: {message}', ['message' => $exception->getMessage()]);

            return redirect()->back()->withInput()->with('error', 'Terjadi kesalahan saat memperbarui data.');
        }

        if ($uploadedImages !== []) {
            $this->uploadFileManager->deleteMany($uploadDirectory, $oldImages);
        }

        return redirect()->to(base_url('/owner/dashboard'))->with('success', 'Data properti kost berhasil diperbarui.');
    }

    // Menghapus data kost beserta seluruh file fisik gambarnya
    public function delete(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        $userId = (int)session()->get('user_id');

        // Pastikan hak akses pemilik kost 
        $kost   = $this->kostModel->where('id', $id)->where('user_id', $userId)->first();

        if (!$kost) {
            return redirect()->to(base_url('/owner/dashboard'))->with('error', 'Akses ilegal! Properti tidak ditemukan.');
        }

        $uploadDirectory = ROOTPATH . 'public/uploads/kosts/';
        $oldImages       = $this->decodeKostImageNames($kost['image'] ?? null);
        $transactionOpen = false;
        $identityFiles   = [];
        $paymentFiles    = [];

        try {
            if (! $this->db->transBegin()) {
                throw new \RuntimeException('Could not start the kost deletion transaction.');
            }
            $transactionOpen = true;

            // Lock the parent row so new child records cannot race the cascade cleanup.
            $kostTable = $this->db->protectIdentifiers('kosts');
            $lockedKost = $this->db->query(
                'SELECT id FROM ' . $kostTable . ' WHERE id = ? AND user_id = ? FOR UPDATE',
                [$id, $userId],
            )->getRowArray();
            if (! $lockedKost) {
                throw new \RuntimeException('The kost record is no longer available to this owner.');
            }

            $bookingRows = $this->db->table('bookings')
                ->select('id, identity_doc')
                ->where('kost_id', $id)
                ->get()
                ->getResultArray();
            $bookingIds    = array_map('intval', array_column($bookingRows, 'id'));
            $identityFiles = array_values(array_filter(array_column($bookingRows, 'identity_doc'), 'is_string'));

            if ($bookingIds !== []) {
                $paymentRows = $this->db->table('payments')
                    ->select('proof_image')
                    ->whereIn('booking_id', $bookingIds)
                    ->get()
                    ->getResultArray();
                $paymentFiles = array_values(array_filter(array_column($paymentRows, 'proof_image'), 'is_string'));
            }

            if ($this->db->table('kost_features')->where('kost_id', $id)->delete() === false) {
                throw new \RuntimeException('Could not delete the kost feature links.');
            }
            if ($this->kostModel->delete($id) === false) {
                throw new \RuntimeException('Could not delete the kost record.');
            }
            if ($this->db->transStatus() === false || ! $this->db->transCommit()) {
                throw new \RuntimeException('Could not commit the kost deletion transaction.');
            }
            $transactionOpen = false;
        } catch (Throwable $exception) {
            if ($transactionOpen) {
                $this->db->transRollback();
            }
            log_message('error', 'Kost deletion failed: {message}', ['message' => $exception->getMessage()]);

            return redirect()->back()->with('error', 'Gagal memproses penghapusan data.');
        }

        // Hapus berkas hanya setelah transaksi database berhasil.
        $this->uploadFileManager->deleteMany($uploadDirectory, $oldImages);
        $this->uploadFileManager->deleteMany(WRITEPATH . 'uploads/identities/', $identityFiles);
        $this->uploadFileManager->deleteMany(WRITEPATH . 'uploads/payments/', $paymentFiles);

        return redirect()->to(base_url('/owner/dashboard'))->with('success', 'Aset kost berhasil dihapus.');
    }

    // Memproses persetujuan atau penolakan pengajuan sewa (Booking)
    public function handleBooking(int $id, string $action): \CodeIgniter\HTTP\RedirectResponse
    {
        $userId = (int)session()->get('user_id');
        $bookingRef = $this->db->table('bookings')->select('kost_id')->where('id', $id)->get()->getRowArray();
        if (! $bookingRef) {
            return redirect()->back()->with('error', 'Akses ditolak atau data pengajuan tidak ditemukan.');
        }

        $note = (string)$this->request->getPost('rejection_note');
        if (! $this->db->transBegin()) {
            return redirect()->back()->with('error', 'Pengajuan sewa gagal diperbarui.');
        }

        try {
            $kost = $this->db->query(
                'SELECT id, is_full, total_rooms FROM kosts WHERE id = ? AND user_id = ? FOR UPDATE',
                [(int)$bookingRef['kost_id'], $userId],
            )->getRowArray();
            $booking = $this->db->query(
                'SELECT * FROM bookings WHERE id = ? AND kost_id = ? FOR UPDATE',
                [$id, (int)$bookingRef['kost_id']],
            )->getRowArray();
            if (! $kost || ! $booking) {
                throw new \RuntimeException('BOOKING_NOT_FOUND');
            }

            $transition = $this->bookingWorkflow->ownerBookingAction($booking['status'], $action, $note);
            if ($transition === null) {
                throw new \RuntimeException('INVALID_BOOKING_TRANSITION');
            }
            $occupiedRooms = (int)$this->db->table('bookings')
                ->where('kost_id', (int)$kost['id'])
                ->whereIn('status', ['approved', 'termination_requested'])
                ->countAllResults();
            if ($action === 'approve' && ((int)$kost['is_full'] === 1 || $occupiedRooms >= (int)($kost['total_rooms'] ?? 1))) {
                throw new \RuntimeException('KOST_ALREADY_OCCUPIED');
            }
            if (
                ! $this->db->table('bookings')->where('id', $id)->where('status', 'pending')->update($transition)
                || $this->db->affectedRows() !== 1
            ) {
                throw new \RuntimeException('BOOKING_STATE_CHANGED');
            }
            if ($action === 'approve') {
                $newFullState = $occupiedRooms + 1 >= (int)($kost['total_rooms'] ?? 1) ? 1 : 0;
                if (! $this->db->table('kosts')->where('id', (int)$kost['id'])->update(['is_full' => $newFullState])) {
                    throw new \RuntimeException('KOST_AVAILABILITY_CHANGED');
                }
            }
            if (! $this->db->transCommit()) {
                throw new \RuntimeException('Could not commit booking transition.');
            }
        } catch (Throwable $exception) {
            $this->db->transRollback();
            if (in_array($exception->getMessage(), ['BOOKING_NOT_FOUND'], true)) {
                return redirect()->back()->with('error', 'Akses ditolak atau data pengajuan tidak ditemukan.');
            }
            if (in_array($exception->getMessage(), ['INVALID_BOOKING_TRANSITION', 'BOOKING_STATE_CHANGED', 'KOST_ALREADY_OCCUPIED', 'KOST_AVAILABILITY_CHANGED'], true)) {
                return redirect()->back()->with('error', 'Status pengajuan berubah atau unit sudah terisi. Muat ulang dashboard lalu periksa kembali.');
            }
            log_message('error', 'Booking action failed: {message}', ['message' => $exception->getMessage()]);
            return redirect()->back()->with('error', 'Pengajuan sewa gagal diperbarui.');
        }

        return redirect()->back()->with('success', $action === 'approve' ? 'Pengajuan sewa telah disetujui.' : 'Pengajuan sewa telah ditolak.');
    }

    // Memproses pengajuan penghentian/terminasi sewa oleh penyewa
    public function handleTermination(int $id, string $action): \CodeIgniter\HTTP\RedirectResponse
    {
        $userId = (int)session()->get('user_id');
        $bookingRef = $this->db->table('bookings')->select('kost_id')->where('id', $id)->get()->getRowArray();
        if (! $bookingRef) {
            return redirect()->back()->with('error', 'Akses ditolak atau data pengajuan tidak ditemukan.');
        }

        if (! $this->db->transBegin()) {
            return redirect()->back()->with('error', 'Pengajuan berhenti sewa gagal diperbarui.');
        }

        try {
            $kost = $this->db->query(
                'SELECT id, total_rooms FROM kosts WHERE id = ? AND user_id = ? FOR UPDATE',
                [(int)$bookingRef['kost_id'], $userId],
            )->getRowArray();
            $booking = $this->db->query(
                'SELECT * FROM bookings WHERE id = ? AND kost_id = ? FOR UPDATE',
                [$id, (int)$bookingRef['kost_id']],
            )->getRowArray();
            if (! $kost || ! $booking) {
                throw new \RuntimeException('TERMINATION_NOT_FOUND');
            }

            $transition = $this->bookingWorkflow->ownerTerminationAction($booking['status'], $action);
            if ($transition === null) {
                throw new \RuntimeException('INVALID_TERMINATION_TRANSITION');
            }
            if (
                ! $this->db->table('bookings')->where('id', $id)->where('status', 'termination_requested')->update($transition)
                || $this->db->affectedRows() !== 1
            ) {
                throw new \RuntimeException('TERMINATION_STATE_CHANGED');
            }
            if ($action === 'approve') {
                $otherActiveRooms = (int)$this->db->table('bookings')
                    ->where('kost_id', (int)$kost['id'])
                    ->where('id !=', $id)
                    ->whereIn('status', ['approved', 'termination_requested'])
                    ->countAllResults();
                $this->db->table('kosts')->where('id', (int)$kost['id'])->update(['is_full' => $otherActiveRooms >= (int)($kost['total_rooms'] ?? 1) ? 1 : 0]);
                if ($this->db->transStatus() === false) {
                    throw new \RuntimeException('KOST_AVAILABILITY_UPDATE_FAILED');
                }
            }
            if (! $this->db->transCommit()) {
                throw new \RuntimeException('Could not commit termination transition.');
            }
        } catch (Throwable $exception) {
            $this->db->transRollback();
            if ($exception->getMessage() === 'TERMINATION_NOT_FOUND') {
                return redirect()->back()->with('error', 'Akses ditolak atau data pengajuan tidak ditemukan.');
            }
            if (in_array($exception->getMessage(), ['INVALID_TERMINATION_TRANSITION', 'TERMINATION_STATE_CHANGED'], true)) {
                return redirect()->back()->with('error', 'Status pengajuan berhenti berubah. Muat ulang dashboard lalu periksa kembali.');
            }
            log_message('error', 'Termination action failed: {message}', ['message' => $exception->getMessage()]);
            return redirect()->back()->with('error', 'Pengajuan berhenti sewa gagal diperbarui.');
        }

        return redirect()->back()->with('success', $action === 'approve'
            ? 'Pengajuan berhenti sewa telah disetujui. Unit resmi dikosongkan.'
            : 'Pengajuan berhenti sewa ditolak. Status kembali aktif.');
    }

    // Melakukan verifikasi transaksi pembayaran dari penyewa
    public function handlePayment(int $id, string $action): \CodeIgniter\HTTP\RedirectResponse
    {
        $userId  = (int)session()->get('user_id');

        // Verifikasi hak akses dan data pembayaran yang terhubung dengan unit milik owner
        $payment = $this->db->table('payments')
            ->select('payments.*')
            ->join('bookings', 'bookings.id = payments.booking_id')
            ->join('kosts', 'kosts.id = bookings.kost_id')
            ->where('payments.id', $id)
            ->where('kosts.user_id', $userId)
            ->get()
            ->getRowArray();

        if (!$payment) {
            return redirect()->back()->with('error', 'Akses ditolak atau transaksi tidak ditemukan.');
        }

        if (! in_array($action, ['verify', 'reject'], true) || $payment['status'] !== 'pending') {
            return redirect()->back()->with('error', 'Transaksi sudah diproses atau aksi tidak valid. Muat ulang dashboard.');
        }

        $newStatus = $action === 'verify' ? 'verified' : 'rejected';
        $paymentUpdate = ['status' => $newStatus];
        if ($newStatus === 'verified') {
            $paymentUpdate['paid_at'] = date('Y-m-d H:i:s');
        }
        $updated = $this->db->table('payments')
            ->where('id', $id)
            ->where('status', 'pending')
            ->update($paymentUpdate);
        if (! $updated || $this->db->affectedRows() !== 1) {
            return redirect()->back()->with('error', 'Transaksi sudah diproses oleh permintaan lain. Muat ulang dashboard.');
        }

        return redirect()->back()->with('success', 'Status transaksi pembayaran berhasil diperbarui.');
    }

    /** @return list<string> */
    private function decodeKostImageNames(?string $storedImages): array
    {
        if ($storedImages === null || $storedImages === '') {
            return [];
        }

        $images = json_decode($storedImages, true);
        if (! is_array($images)) {
            return basename($storedImages) === $storedImages ? [$storedImages] : [];
        }

        return array_values(array_filter(
            $images,
            static fn($fileName): bool => is_string($fileName) && $fileName !== '',
        ));
    }

    private function ownerKostImageUsageBytes(int $userId, ?int $excludeKostId = null): int
    {
        $builder = $this->db->table('kosts')
            ->select('image')
            ->where('user_id', $userId);
        if ($excludeKostId !== null) {
            $builder->where('id !=', $excludeKostId);
        }

        $usedBytes = 0;
        foreach ($builder->get()->getResultArray() as $kost) {
            foreach ($this->decodeKostImageNames($kost['image'] ?? null) as $fileName) {
                $path = $this->uploadFileManager->resolve(ROOTPATH . 'public/uploads/kosts/', $fileName);
                if ($path !== null) {
                    $size = filesize($path);
                    if ($size !== false) {
                        $usedBytes += $size;
                    }
                }
            }
        }

        return $usedBytes;
    }

    private function performModelUpdate(callable $update, string $context): bool
    {
        try {
            if ($update() !== false) {
                return true;
            }
        } catch (Throwable $exception) {
            log_message('error', '{context}: {message}', [
                'context' => $context,
                'message' => $exception->getMessage(),
            ]);

            return false;
        }

        log_message('error', '{context}: the model update returned false.', ['context' => $context]);

        return false;
    }
}
