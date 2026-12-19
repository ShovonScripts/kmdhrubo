<?php

declare(strict_types=1);

namespace App\Actions\Contact;

use App\Enums\ContactStatus;
use App\Events\ContactReceived;
use App\Models\Contact;

class StoreContactMessage
{
    /** @param array{name: string, email: string, category: string, subject: string, message: string, source_path?: string|null} $data */
    public function handle(array $data, string $ip): Contact
    {
        $ipHash = hash_hmac('sha256', $ip, (string) config('app.key'));

        $contact = Contact::create([
            'name' => $data['name'],
            'email' => strtolower(trim($data['email'])),
            'category' => $data['category'],
            'subject' => $data['subject'],
            'message' => $data['message'],
            'status' => ContactStatus::New,
            'source_path' => $data['source_path'] ?? '/contact',
            'ip_hash' => $ipHash,
            'consented_at' => now(),
        ]);

        ContactReceived::dispatch($contact);

        return $contact;
    }
}
