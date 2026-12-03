<?php

namespace App\Models;

use CodeIgniter\Model;

class ContactMessageReplyModel extends Model
{
    protected $table         = 'contact_message_replies';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'contact_message_id', 'admin_id', 'admin_name', 'message', 'email_sent',
    ];

    public function forMessage(int $messageId): array
    {
        return $this->where('contact_message_id', $messageId)
                    ->orderBy('created_at', 'ASC')
                    ->findAll();
    }
}
