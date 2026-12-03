<?php
namespace App\Models;

use App\Models\Traits\TextUuidKey;
use CodeIgniter\Model;
use Ramsey\Uuid\Uuid;

class SupportTicketModel extends Model
{
    use TextUuidKey;

    protected $table         = 'support_tickets';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'user_id', 'subject', 'description', 'image_path',
        'status', 'priority', 'is_read', 'product_feature_id', 'member_id',
    ];

    protected $beforeInsert = ['injectUuid'];

    /**
     * Tickets created before UUID generation have an empty id and cannot be
     * opened or deleted. Give them a UUID (and move their replies along when
     * that is unambiguous, i.e. a single empty-id ticket).
     */
    public function repairEmptyIds(): void
    {
        if (! $this->idIsText()) {
            return;
        }

        $broken = $this->db->table($this->table)->where('id', '')->countAllResults();
        if ($broken === 0) {
            return;
        }

        for ($i = 0; $i < $broken; $i++) {
            $uuid = Uuid::uuid4()->toString();
            $this->db->table($this->table)->where('id', '')->limit(1)->update(['id' => $uuid]);

            if ($broken === 1) {
                $this->db->table('ticket_replies')
                    ->where('support_ticket_id', '')
                    ->update(['support_ticket_id' => $uuid]);
            }
        }
    }

    public function getByUser(string $userId): array
    {
        return $this->where('user_id', $userId)
                    ->where('deleted_at', null)
                    ->orderBy('created_at', 'DESC')
                    ->findAll();
    }

    public function getTicketForUser(string $ticketId, string $userId): ?array
    {
        return $this->where('id', $ticketId)
                    ->where('user_id', $userId)
                    ->where('deleted_at', null)
                    ->first();
    }
}
