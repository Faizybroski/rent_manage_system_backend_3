<?php

namespace App\Services;

use Webklex\IMAP\Facades\Client;
use Illuminate\Support\Facades\File;

class ImapCsvFetcher
{
    public function fetch(string $subjectContains = 'Daily Dashboard Report', string $fromEmail = 'donotreply@rentmanager.com'): array
    {
        ini_set('max_execution_time', 300000000000);

        $saved = [];
        $client = Client::account('default');
        $client->connect();

        $folder = $client->getFolder('INBOX');
        $startDate = '23 Aug 2025';
        $endDate = '6 Sep 2025';

        $messages = $folder->messages()
            ->from($fromEmail)
            ->since($startDate)
            ->before($endDate)
            ->get();
        foreach ($messages as $message) {
            $subject = $message->getSubject() ?? '';
            $senderEmail = $message->getFrom()[0]->mail ?? '';

            if ($subjectContains && stripos($subject, $subjectContains) === false) {
                continue;
            }
            if ($fromEmail && stripos($senderEmail, $fromEmail) === false) {
                continue;
            }

            foreach ($message->getAttachments() as $attachment) {
                $originalName = $attachment->getName();

                if (strtolower(pathinfo($originalName, PATHINFO_EXTENSION)) !== 'csv') {
                    continue;
                }

                $dir = 'data_csvs';
                if (!File::exists($dir)) {
                    File::makeDirectory($dir, 0755, true);
                }

                if (str_contains(strtolower($originalName), 'suite')) {
                    $type = "suite";
                    $newName = 'suite_daily_report_' . date('Y-m-d') . '_' . uniqid() . '.csv';
                } elseif (str_contains(strtolower($originalName), 'lease')) {
                    $type = "lease";
                    $newName = 'lease_daily_report_' . date('Y-m-d') . '_' . uniqid() . '.csv';
                } else {
                    $type = "unknown";
                    $newName = 'unknown_daily_report_' . date('Y-m-d') . '_' . uniqid() . '.csv';
                }

                $attachment->save($dir, $newName);

                $saved[] = [
                    "file_type" => $type,
                    "file_path" => $dir . DIRECTORY_SEPARATOR . $newName,
                ];
            }
            $message->setFlag(['Seen']);
            $message->save('flags');
        }
        return $saved;
    }
}
