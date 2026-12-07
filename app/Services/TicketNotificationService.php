<?php

namespace App\Services;

use App\Models\Ticket;
use App\Models\User;
use App\Notifications\NotificationKoordinator;
use Illuminate\Support\Facades\Notification;

class TicketNotificationService
{
    /**
     * Kirim notifikasi saat tiket dibuka kembali (Reopen) hanya ke user yang terlibat pada tiket ini.
     */
    public static function notifyReopened(Ticket $ticket, User $actor): void
    {
        $recipients = collect();

        // 1. Pembuat tiket (Helpdesk/Admin yang membuat tiket)
        if (!empty($ticket->created_by)) {
            $creator = User::where('name', $ticket->created_by)->first();
            if ($creator && (int) $creator->id !== (int) $actor->id) {
                $recipients->put($creator->id, $creator);
            }
        }

        // 2. Hanya role level eskalasi yang benar-benar tercantum pada tiket ini (level2..level5)
        $levelRoleMap = [
            'level2' => 'Koordinator',
            'level3' => 'Staff Subdit',
            'level4' => 'SIAK Dev',
            'level5' => 'Pejabat',
        ];

        foreach ($levelRoleMap as $column => $roleName) {
            if (!empty($ticket->{$column})) {
                $roleUsers = User::whereHas('roles', fn ($q) => $q->where('name', $roleName))
                    ->where('id', '!=', $actor->id)
                    ->get();
                foreach ($roleUsers as $u) {
                    $recipients->put($u->id, $u);
                }
            }
        }

        if ($recipients->isEmpty()) {
            return;
        }

        $ticketCode = $ticket->no_ticket ?: ('#' . $ticket->id);
        $notificationData = [
            'name' => $actor->name,
            'body' => "Tiket {$ticketCode} dibuka kembali oleh {$actor->name}. Silakan cek kembali tiketnya.",
            'thanks' => 'Terima kasih',
            'Text' => '',
            'Url' => route('ticket.show.redirect', $ticket->id),
            'type' => 'ticket',
            'ticket_id' => $ticket->id,
        ];

        Notification::send($recipients->values(), new NotificationKoordinator($notificationData));
    }

    /**
     * Kirim notifikasi saat tiket diselesaikan hanya ke pembuat tiket (tidak broadcast ke semua Helpdesk).
     */
    public static function notifyCompleted(Ticket $ticket, User $actor): void
    {
        if (empty($ticket->created_by)) {
            return;
        }

        $creator = User::where('name', $ticket->created_by)->first();
        if (!$creator || (int) $creator->id === (int) $actor->id) {
            return;
        }

        $ticketCode = $ticket->no_ticket ?: ('#' . $ticket->id);
        $notificationData = [
            'name' => $actor->name,
            'body' => "Tiket {$ticketCode} yang ditangani {$actor->name} telah diselesaikan.",
            'thanks' => 'Terima kasih',
            'Text' => '',
            'Url' => route('ticket.show.redirect', $ticket->id),
            'type' => 'ticket',
            'ticket_id' => $ticket->id,
        ];

        Notification::send($creator, new NotificationKoordinator($notificationData));
    }

    /**
     * Kirim notifikasi saat tiket dialihkan ke level berikutnya (hanya ke role tujuan, mengecualikan pengirim).
     */
    public static function notifyForwarded(Ticket $ticket, User $actor, string $targetRole): void
    {
        $recipients = User::whereHas('roles', fn ($q) => $q->where('name', $targetRole))
            ->where('id', '!=', $actor->id)
            ->get();

        if ($recipients->isEmpty()) {
            return;
        }

        $ticketCode = $ticket->no_ticket ?: ('#' . $ticket->id);
        $notificationData = [
            'name' => $actor->name,
            'body' => "Tiket {$ticketCode} telah dialihkan kepada Anda oleh {$actor->name}.",
            'thanks' => 'Terima kasih',
            'Text' => '',
            'Url' => route('ticket.show.redirect', $ticket->id),
            'type' => 'ticket',
            'ticket_id' => $ticket->id,
        ];

        Notification::send($recipients, new NotificationKoordinator($notificationData));
    }
}
