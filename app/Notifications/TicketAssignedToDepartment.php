<?php

namespace App\Notifications;

use App\Models\Ticket;
use App\Models\User;
use Illuminate\Notifications\Notification;

class TicketAssignedToDepartment extends Notification
{
    public function __construct(private readonly Ticket $ticket)
    {
    }

    public function via(User $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(User $notifiable): array
    {
        $departmentName = $this->ticket->department?->name ?? 'departemen tujuan';

        return [
            'ticket_id' => $this->ticket->id,
            'ticket_number' => $this->ticket->ticket_number,
            'title' => $this->ticket->title,
            'department_id' => $this->ticket->department_id,
            'department_name' => $departmentName,
            'message' => "Ticket {$this->ticket->ticket_number} ditugaskan ke departemen {$departmentName}.",
            'url' => route('tickets.show', $this->ticket),
        ];
    }

    public function toArray(User $notifiable): array
    {
        return $this->toDatabase($notifiable);
    }
}
