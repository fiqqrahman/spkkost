<?php

namespace App\Controllers;

use App\Libraries\UploadFileManager;
use CodeIgniter\HTTP\DownloadResponse;
use CodeIgniter\HTTP\ResponseInterface;

final class VerificationFiles extends BaseController
{
    public function view(int $documentId): ResponseInterface
    {
        return $this->serve($documentId, false);
    }

    public function preview(int $documentId): ResponseInterface
    {
        return $this->serve($documentId, true);
    }

    private function serve(int $documentId, bool $inline): ResponseInterface
    {
        $db = \Config\Database::connect();
        $document = $db->table('verification_documents')
            ->select('verification_documents.*, owner_verifications.owner_id, owner_verifications.association_id')
            ->join('owner_verifications', 'owner_verifications.id = verification_documents.verification_id')
            ->where('verification_documents.id', $documentId)
            ->get()->getRowArray();
        if (! $document || ! $this->canView($document)) {
            return $this->response->setStatusCode(404)->setBody('Not found.');
        }

        $path = (new UploadFileManager())->resolve(WRITEPATH . 'uploads/owner-verification/', $document['file_name']);
        if ($path === null) {
            return $this->response->setStatusCode(404)->setBody('Not found.');
        }
        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $allowed = ['pdf' => 'application/pdf', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];
        if (! isset($allowed[$extension]) || (new \finfo(FILEINFO_MIME_TYPE))->file($path) !== $allowed[$extension]) {
            return $this->response->setStatusCode(404)->setBody('Not found.');
        }

        if ($inline) {
            $contents = file_get_contents($path);
            if ($contents === false) {
                return $this->response->setStatusCode(404)->setBody('Not found.');
            }

            return $this->response
                ->setStatusCode(200)
                ->setContentType($allowed[$extension])
                ->setHeader('Content-Disposition', 'inline; filename="owner-verification-' . $documentId . '.' . $extension . '"')
                ->setHeader('Content-Length', (string) strlen($contents))
                ->setHeader('Cache-Control', 'private, no-store')
                ->setHeader('X-Content-Type-Options', 'nosniff')
                ->setBody($contents);
        }

        $response = $this->response->download($path, null, true);
        if (! $response instanceof DownloadResponse) {
            return $this->response->setStatusCode(404)->setBody('Not found.');
        }

        return $response->setFileName('owner-verification-' . $documentId . '.' . $extension)
            ->setHeader('Cache-Control', 'private, no-store')
            ->setHeader('X-Content-Type-Options', 'nosniff');
    }

    private function canView(array $document): bool
    {
        $role = session()->get('role');
        if ($role === 'superadmin') {
            return true;
        }
        if ($role === 'owner') {
            return (int)$document['owner_id'] === (int)session()->get('user_id');
        }
        return $role === 'association_admin'
            && (int)$document['association_id'] === (int)session()->get('association_id');
    }
}
