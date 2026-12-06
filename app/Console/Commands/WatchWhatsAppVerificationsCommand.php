<?php

namespace App\Console\Commands;

use App\Models\Setting;
use App\Models\WhatsappVerification;
use App\Services\WhatsAppService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

class WatchWhatsAppVerificationsCommand extends Command
{
    protected $signature = 'whatsapp:watch {--interval=3 : Polling interval in seconds}';
    protected $description = 'Poll OpenWA v5 for incoming verification tokens and forward them to the local Laravel webhook so the bot replies immediately.';

    public function handle(): int
    {
        $interval = max(2, (int) $this->option('interval'));
        $this->info("OpenWA verification watcher started (interval {$interval}s).");

        $processedKeys = [];

        while (true) {
            try {
                $pendings = WhatsappVerification::where('status', 'pending')
                    ->where('expires_at', '>', now())
                    ->orderByDesc('created_at')
                    ->get();

                if ($pendings->isNotEmpty()) {
                    $apiKey = (string) (Setting::get('openwa_api_key', config('services.openwa.key')) ?? '');
                    $webhookUrl = 'http://127.0.0.1:8000/api/whatsapp/webhook';

                    foreach ($pendings as $ver) {
                        $cutoff = $ver->created_at ? $ver->created_at->copy()->subSeconds(5)->timestamp : 0;
                        $poll = WhatsAppService::fetchIncomingMessagesForChat($ver->chat_id);
                        $messages = $poll['messages'] ?? [];

                        if (empty($messages) && !empty($poll['reachable'])) {
                            $cross = WhatsAppService::findIncomingMessageByToken($ver->token, $cutoff);
                            $messages = $cross['messages'] ?? [];
                        }

                        foreach (array_reverse($messages) as $msg) {
                            $ts = $msg['timestamp'] ?? 0;
                            if ($ts > 0 && $ts < $cutoff) {
                                continue;
                            }
                            $body = (string) ($msg['body'] ?? '');
                            if (stripos($body, 'GK-') === false && stripos($body, 'kode verifikasi') === false) {
                                continue;
                            }

                            $dedupKey = $ver->id . '|' . $ts . '|' . md5($body);
                            if (isset($processedKeys[$dedupKey])) {
                                continue;
                            }
                            $processedKeys[$dedupKey] = true;

                            $sender = (string) ($msg['from'] ?? '');
                            if ($sender === '') {
                                continue;
                            }
                            $payload = [
                                'event' => 'onMessage',
                                'data' => [
                                    'from' => $sender,
                                    'senderId' => $sender,
                                    'body' => $body,
                                    'timestamp' => $ts,
                                ],
                            ];

                            $req = Http::timeout(5)->acceptJson();
                            if ($apiKey !== '') {
                                $req = $req->withHeaders(['X-API-Key' => $apiKey]);
                            }
                            $res = $req->post($webhookUrl, $payload);
                            $this->line("[" . now()->format('H:i:s') . "] Forwarded {$ver->token} ({$ver->phone_number}) -> HTTP {$res->status()}");
                            break;
                        }
                    }
                }

                if (count($processedKeys) > 300) {
                    $processedKeys = array_slice($processedKeys, -100, null, true);
                }
            } catch (\Throwable $e) {
                $this->warn("[" . now()->format('H:i:s') . "] Watcher notice: " . $e->getMessage());
            }

            sleep($interval);
        }
    }
}
