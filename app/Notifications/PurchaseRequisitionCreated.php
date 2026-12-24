<?php

namespace App\Notifications;

use App\Models\PurchaseRequisition;
use App\Models\User;
use Illuminate\Notifications\Notification;

class PurchaseRequisitionCreated extends Notification
{
    public function __construct(private readonly PurchaseRequisition $purchaseRequisition)
    {
    }

    public function via(User $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(User $notifiable): array
    {
        $requesterName = $this->purchaseRequisition->requester?->name ?? 'User';
        $departmentName = $this->purchaseRequisition->department?->name ?? '-';

        return [
            'purchase_requisition_id' => $this->purchaseRequisition->id,
            'pr_number' => $this->purchaseRequisition->pr_number,
            'status' => $this->purchaseRequisition->status,
            'requester_name' => $requesterName,
            'department_name' => $departmentName,
            'message' => "PR {$this->purchaseRequisition->pr_number} dari {$departmentName} menunggu proses FAT.",
            'url' => route('purchase-requisition.show', $this->purchaseRequisition->id),
        ];
    }

    public function toArray(User $notifiable): array
    {
        return $this->toDatabase($notifiable);
    }
}
