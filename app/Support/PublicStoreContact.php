<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

final class PublicStoreContact
{
    public static function details(): array
    {
        $settings = DB::table('store_settings')->whereIn('key', ['store_email', 'store_address', 'store_contact', 'store_hours'])
            ->pluck('value', 'key')->map(fn ($value) => trim((string) $value));
        if ($settings->filter()->isEmpty() && app()->environment('local')) {
            return [
                'email' => 'halo@warbun.example',
                'address' => __('12 Example Street, Example City'),
                'contact' => '08xx-xxxx-xxxx',
                'phone' => '',
                'hours' => __('Mon–Sat, 07:00–20:00'),
                'example' => true,
            ];
        }
        $email = filter_var($settings->get('store_email'), FILTER_VALIDATE_EMAIL) ?: '';
        $contact = $settings->get('store_contact', '');
        $number = preg_replace('/[^\d+]/', '', $contact);

        return [
            'email' => $email,
            'address' => $settings->get('store_address', ''),
            'contact' => $contact,
            'phone' => preg_match('/^\+?\d{6,15}$/D', $number) && preg_match('/^[+\d() .-]+$/D', $contact) ? $number : '',
            'hours' => $settings->get('store_hours', ''),
            'example' => false,
        ];
    }
}
