<?php

namespace App\Services;

use App\Models\ApprovalConfig;
use App\Models\IrrDocument;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

// Mengirim email notifikasi alur dokumen lewat API Email
class NotificationService
{
    /** Email penerima dari approval matrix. $level = level tertentu, $below = semua level di bawahnya. */
    public function emails(IrrDocument $doc, string $type, ?int $level = null, ?int $below = null): array
    {
        return ApprovalConfig::active()
            ->where('permit_id', $doc->permit_id)
            ->where('type', $type)
            ->when($level, fn ($q) => $q->where('lvl_approval', $level))
            ->when($below, fn ($q) => $q->where('lvl_approval', '<', $below))
            ->pluck('email_approval')
            ->unique()
            ->values()
            ->all();
    }

    /** Kirim email ke tiap penerima, dengan tautan ke dokumen. True kalau ada yang terkirim (atau tidak ada penerima). */
    public function send(IrrDocument $doc, array $to, string $subject, string $what): bool
    {
        $to = array_values(array_unique(array_filter($to)));
        if (! $to) {
            return true;
        }
        $ok = false;

        foreach ($to as $email) {
            $html = $this->body($doc, Str::after($subject, '- '), $what, User::where('email', $email)->first()); // sapaan dan tautan khusus penerima
            if ($this->post($email, $subject, $html)) {
                $ok = true;
                AuditLogService::record(
                    'EMAIL_NOTIFICATION',
                    "Email ke {$email}: {$subject}",
                    $doc,
                    null,
                    ['to' => $email, 'subject' => $subject],
                );
            }
        }

        return $ok;
    }

    // Render isi email dari template Blade
    private function body(IrrDocument $doc, string $title, string $what, ?User $to = null): string
    {
        return view('emails.notification', [
            'doc' => $doc,
            'what' => $what,
            'title' => $title, // judul di badan email, sama dengan jenis di subjek
            'site' => $doc->siteData()['site_name'] ?? $doc->site_id,
            'by' => request()->user()?->polite_name ?? 'Sistem',
            'greeting' => $to?->polite_name ?? 'Bapak/Ibu',
            'url' => url("/documents/{$doc->id}").($to?->nik ? '?u='.$to->nik : ''),
        ])->render();
    }

    /** Kirim lewat API Email Service, atau SMTP kalau EMAIL_VIA=smtp. Kegagalan hanya dicatat di log, tidak menggagalkan alur dokumen. */
    private function post(string $to, string $subject, string $html): bool
    {
        $config = config('services.email_api');
        $smtp = $config['via'] === 'smtp'; // di luar jaringan kantor

        if (! $smtp && ! $config['endpoint']) {
            Log::warning('Email tidak dikirim: ENDPOINT_API_POST_EMAIL belum diisi', ['to' => $to, 'subject' => $subject]);

            return false;
        }

        // Mode uji: semua email dialihkan, penerima asli dicantumkan di badan email.
        if ($config['redirect_to']) {
            $banner = '<div style="margin:0;padding:8px 12px;background:#fef3c7;color:#92400e;font:italic 12px Arial,sans-serif;text-align:center;">[Uji] Seharusnya untuk: '.e($to).'</div>';
            $html = preg_replace('/<body[^>]*>/i', '$0'.$banner, $html, 1) ?? $banner.$html;
            $to = $config['redirect_to'];
        }

        if ($smtp) {
            try {
                Mail::html($html, fn ($m) => $m->to($to)->subject($subject));
            } catch (\Throwable $e) {
                Log::error('SMTP gagal mengirim: '.$e->getMessage(), ['to' => $to]);

                return false;
            }

            return true;
        }

        $endpoint = preg_match('~^https?://~i', $config['endpoint'])
            ? $config['endpoint']
            : 'http://'.$config['endpoint'];

        try {
            $res = Http::withBasicAuth((string) $config['user'], (string) $config['pass'])
                ->withUserAgent('PostmanRuntime/7.32.3')
                ->withOptions(['allow_redirects' => ['max' => 10, 'strict' => true]]) // POST tetap POST saat redirect
                ->connectTimeout(3) // API tidak terjangkau (mis. tanpa VPN): gagal dalam 3 detik
                ->timeout(15)
                ->acceptJson()
                ->asJson()
                ->post($endpoint, [
                    'app_name' => $config['app_name'],
                    'email_to' => [$to],
                    'email_cc' => [],
                    'email_bcc' => [],
                    'created_by' => request()->user()?->email ?? config('mail.from.address'),
                    'email_subject' => $subject,
                    'email_body' => $html,
                    'ip_address' => request()->ip(),
                ]);
        } catch (\Throwable $e) {
            Log::error('Email API gagal tersambung: '.$e->getMessage(), ['to' => $to]);

            return false;
        }

        if ($res->json('status') !== true) {
            Log::error('Email API menolak pengiriman', [
                'to' => $to,
                'http' => $res->status(),
                'message' => $res->json('message'),
            ]);

            return false;
        }

        return true;
    }
}
