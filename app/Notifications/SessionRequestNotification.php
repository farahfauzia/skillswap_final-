<?php

namespace App\Notifications;

use App\Models\RequestSession;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class SessionRequestNotification extends Notification
{
    use Queueable;

    public RequestSession $requestSession;
    public string $type;

    /**
     * Create a new notification instance.
       */
    public function __construct(RequestSession $requestSession, string $type)
    {
        $this->requestSession = $requestSession;
        $this->type = $type;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $pengirim = $this->requestSession->pengirim->name;
        $penerima = $this->requestSession->penerima->name;
        $skill = $this->requestSession->skill->nama_skill;
        $status = $this->requestSession->status->nama_status;

        if ($this->type === 'new_request') {
            return (new MailMessage)
                ->subject('Permintaan Kolaborasi Baru - SkillSwap')
                ->greeting("Halo, {$penerima}!")
                ->line("Anda menerima permintaan kolaborasi baru dari {$pengirim} untuk belajar/mengajar skill: **{$skill}**.")
                ->line("Waktu pertemuan yang diusulkan: {$this->requestSession->waktu_pertemuan}")
                ->line("Pesan tambahan: \"" . ($this->requestSession->pesan_tambahan ?? '-') . "\"")
                ->action('Lihat Permintaan', url('/request-sessions'))
                ->line('Silakan terima atau tolak permintaan ini di aplikasi SkillSwap.');
        }

        return (new MailMessage)
            ->subject('Pembaruan Status Permintaan Kolaborasi - SkillSwap')
            ->greeting("Halo, {$pengirim}!")
            ->line("Permintaan kolaborasi Anda kepada {$penerima} untuk skill **{$skill}** telah diperbarui.")
            ->line("Status terbaru: **" . strtoupper($status) . "**.")
            ->action('Lihat Detail', url('/request-sessions'));
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'request_session_id' => $this->requestSession->id,
            'type' => $this->type,
            'pengirim' => $this->requestSession->pengirim->name,
            'penerima' => $this->requestSession->penerima->name,
            'skill' => $this->requestSession->skill->nama_skill,
            'status' => $this->requestSession->status->nama_status,
        ];
    }
}
