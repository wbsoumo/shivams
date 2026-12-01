<?php

use App\Models\SiteSetting;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('site_settings')) {
            return;
        }

        $officialSettings = [
            ['contact_phone', '+91 70705 21111, +91 89870 17699', 'contact'],
            ['contact_email', 'shivamsglobe@gmail.com', 'contact'],
            ['contact_address', 'A.N Road Dukh Harni Mandir Gaya 823001', 'contact'],
            ['business_hours', '10:00 AM To 9:00 PM', 'contact'],
            ['gst_info', 'GSTIN: 10ABCCS5349C1ZT • Pan India Wholesale Supply', 'contact'],
            ['whatsapp_number', '918987017699', 'social'],
            ['instagram_url', 'https://www.instagram.com/shivams_mobile_india?hvrq=MXJhZGlzOHZsa2p5cA==', 'social'],
            ['whatsapp_channel_url', 'https://whatsapp.com/channel/0029Vb1Of2q60eBmKXdVMR0x', 'social'],
        ];

        foreach ($officialSettings as [$key, $value, $group]) {
            SiteSetting::setValue($key, $value, $group);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Preserves updated official contact settings.
    }
};
