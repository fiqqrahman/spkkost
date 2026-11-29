<?php

namespace App\Models;

use CodeIgniter\Model;

class KostModel extends Model
{
    protected $table            = 'kosts';
    protected $primaryKey       = 'id';
    protected $returnType       = 'array';
    protected $allowedFields    = ['user_id', 'name', 'price', 'latitude', 'longitude', 'is_active', 'is_full', 'total_rooms', 'image'];
    public function getKostsWithFeatures(): array
    {
        $ownerVerificationRows = $this->db->table('owner_verifications')
            ->select('owner_id, status')
            ->whereIn('status', ['approved', 'legacy_review'])
            ->get()->getResultArray();
        $ownerIds = array_map('intval', array_column($ownerVerificationRows, 'owner_id'));
        if ($ownerIds === []) {
            return [];
        }
        $verificationStatus = [];
        foreach ($ownerVerificationRows as $row) {
            $verificationStatus[(int)$row['owner_id']] = $row['status'];
        }
        $kosts = $this->where('is_active', 1)->whereIn('user_id', $ownerIds)->findAll();
        if (empty($kosts)) {
            return [];
        }
        $kostIds = array_map('intval', array_column($kosts, 'id'));
        $occupiedRows = $this->db->table('bookings')
            ->select('kost_id, COUNT(*) AS occupied_rooms')
            ->whereIn('kost_id', $kostIds)
            ->whereIn('status', ['approved', 'termination_requested'])
            ->groupBy('kost_id')
            ->get()->getResultArray();
        $occupiedByKost = [];
        foreach ($occupiedRows as $occupiedRow) {
            $occupiedByKost[(int)$occupiedRow['kost_id']] = (int)$occupiedRow['occupied_rooms'];
        }
        $allFeatures = $this->db->table('kost_features')
            ->join('features', 'features.id = kost_features.feature_id')
            ->select('kost_features.kost_id, features.criteria_id, features.point, features.name as feature_name')
            ->whereIn('kost_features.kost_id', $kostIds)
            ->get()
            ->getResultArray();
        $featureMap = [];
        $nameMap = [];
        foreach ($allFeatures as $f) {
            $kostId = (int)$f['kost_id'];
            $critId = (int)$f['criteria_id'];

            $featureMap[$kostId][$critId] = ($featureMap[$kostId][$critId] ?? 0) + (float)$f['point'];
            $nameMap[$kostId][] = $f['feature_name'];
        }
        foreach ($kosts as &$kost) {
            $kId = (int)$kost['id'];
            $totalRooms = max(1, (int)($kost['total_rooms'] ?? 1));
            $occupiedRooms = $occupiedByKost[$kId] ?? 0;
            $isFull = (int)($kost['is_full'] ?? 0) === 1 || $occupiedRooms >= $totalRooms;
            $kost['owner_verification_status'] = $verificationStatus[(int)$kost['user_id']] ?? 'legacy_review';
            $kost['feature_scores'] = $featureMap[$kId] ?? [];
            $kost['feature_names']  = $nameMap[$kId] ?? [];
            $kost['total_rooms'] = $totalRooms;
            $kost['occupied_rooms'] = $occupiedRooms;
            $kost['is_full'] = $isFull ? 1 : 0;
            $kost['available_rooms'] = $isFull ? 0 : max(0, $totalRooms - $occupiedRooms);
        }
        return $kosts;
    }
}
