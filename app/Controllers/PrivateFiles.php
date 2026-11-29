<?php

namespace App\Controllers;

use App\Libraries\UploadFileManager;
use CodeIgniter\HTTP\DownloadResponse;
use CodeIgniter\HTTP\ResponseInterface;

final class PrivateFiles extends BaseController
{
    private \CodeIgniter\Database\BaseConnection $db;

    private UploadFileManager $uploadFileManager;

    public function __construct()
    {
        $this->db                = \Config\Database::connect();
        $this->uploadFileManager = new UploadFileManager();
    }

    public function ownerIdentity(int $bookingId): ResponseInterface
    {
        return $this->ownerIdentityFile($bookingId, false);
    }

    public function ownerIdentityPreview(int $bookingId): ResponseInterface
    {
        return $this->ownerIdentityFile($bookingId, true);
    }

    public function tenantIdentity(int $bookingId): ResponseInterface
    {
        return $this->tenantIdentityFile($bookingId, false);
    }

    public function tenantIdentityPreview(int $bookingId): ResponseInterface
    {
        return $this->tenantIdentityFile($bookingId, true);
    }

    private function tenantIdentityFile(int $bookingId, bool $inline): ResponseInterface
    {
        if (session()->get('role') !== 'tenant') {
            return $this->notFound();
        }

        $row = $this->db->table('bookings')
            ->select('identity_doc')
            ->where('id', $bookingId)
            ->where('user_id', (int) session()->get('user_id'))
            ->get()
            ->getRowArray();

        return $this->servePrivateFile(
            $row['identity_doc'] ?? null,
            WRITEPATH . 'uploads/identities/',
            ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp', 'pdf' => 'application/pdf'],
            'identity-document',
            $inline,
        );
    }

    private function ownerIdentityFile(int $bookingId, bool $inline): ResponseInterface
    {
        if (session()->get('role') !== 'owner') {
            return $this->notFound();
        }

        $row = $this->db->table('bookings')
            ->select('bookings.identity_doc')
            ->join('kosts', 'kosts.id = bookings.kost_id')
            ->where('bookings.id', $bookingId)
            ->where('kosts.user_id', (int) session()->get('user_id'))
            ->get()
            ->getRowArray();

        return $this->servePrivateFile(
            $row['identity_doc'] ?? null,
            WRITEPATH . 'uploads/identities/',
            ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp', 'pdf' => 'application/pdf'],
            'identity-document',
            $inline,
        );
    }

    public function ownerPayment(int $paymentId): ResponseInterface
    {
        return $this->ownerPaymentFile($paymentId, false);
    }

    public function ownerPaymentPreview(int $paymentId): ResponseInterface
    {
        return $this->ownerPaymentFile($paymentId, true);
    }

    private function ownerPaymentFile(int $paymentId, bool $inline): ResponseInterface
    {
        if (session()->get('role') !== 'owner') {
            return $this->notFound();
        }

        $row = $this->db->table('payments')
            ->select('payments.proof_image')
            ->join('bookings', 'bookings.id = payments.booking_id')
            ->join('kosts', 'kosts.id = bookings.kost_id')
            ->where('payments.id', $paymentId)
            ->where('kosts.user_id', (int) session()->get('user_id'))
            ->get()
            ->getRowArray();

        return $this->servePrivateFile(
            $row['proof_image'] ?? null,
            WRITEPATH . 'uploads/payments/',
            ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'],
            'payment-proof',
            $inline,
        );
    }

    public function tenantPayment(int $paymentId): ResponseInterface
    {
        return $this->tenantPaymentFile($paymentId, false);
    }

    public function tenantPaymentPreview(int $paymentId): ResponseInterface
    {
        return $this->tenantPaymentFile($paymentId, true);
    }

    private function tenantPaymentFile(int $paymentId, bool $inline): ResponseInterface
    {
        if (session()->get('role') !== 'tenant') {
            return $this->notFound();
        }

        $row = $this->db->table('payments')
            ->select('payments.proof_image')
            ->join('bookings', 'bookings.id = payments.booking_id')
            ->where('payments.id', $paymentId)
            ->where('bookings.user_id', (int) session()->get('user_id'))
            ->get()
            ->getRowArray();

        return $this->servePrivateFile(
            $row['proof_image'] ?? null,
            WRITEPATH . 'uploads/payments/',
            ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'],
            'payment-proof',
            $inline,
        );
    }

    /** @param array<string, string> $allowedMimes */
    private function servePrivateFile(?string $fileName, string $directory, array $allowedMimes, string $downloadName, bool $inline): ResponseInterface
    {
        if ($fileName === null) {
            return $this->notFound();
        }

        $extension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        if (! isset($allowedMimes[$extension])) {
            return $this->notFound();
        }

        $path = $this->uploadFileManager->resolve($directory, $fileName);
        if ($path === null) {
            return $this->notFound();
        }

        $fileInfo = new \finfo(FILEINFO_MIME_TYPE);
        if ($fileInfo->file($path) !== $allowedMimes[$extension]) {
            return $this->notFound();
        }

        if ($inline) {
            $contents = file_get_contents($path);
            if ($contents === false) {
                return $this->notFound();
            }

            return $this->response
                ->setStatusCode(200)
                ->setContentType($allowedMimes[$extension])
                ->setHeader('Content-Disposition', 'inline; filename="' . $downloadName . '.' . $extension . '"')
                ->setHeader('Content-Length', (string) strlen($contents))
                ->setHeader('Cache-Control', 'private, no-store')
                ->setHeader('X-Content-Type-Options', 'nosniff')
                ->setBody($contents);
        }

        $response = $this->response->download($path, null, true);
        if (! $response instanceof DownloadResponse) {
            return $this->notFound();
        }

        return $response
            ->setFileName($downloadName . '.' . $extension)
            ->setHeader('Cache-Control', 'private, no-store')
            ->setHeader('X-Content-Type-Options', 'nosniff');
    }

    private function notFound(): ResponseInterface
    {
        return $this->response->setStatusCode(404)->setBody('Not found.');
    }
}
