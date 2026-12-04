<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    public function run(): void
    {
        $defaults = [
            // Samity General
            ['group' => 'samity', 'key' => 'samity_name', 'value' => 'Bondhu Somobay Somitee', 'type' => 'string', 'label' => 'Samity Name', 'is_encrypted' => false],
            ['group' => 'samity', 'key' => 'samity_tagline', 'value' => 'Unity, Savings & Mutual Prosperity', 'type' => 'string', 'label' => 'Samity Tagline', 'is_encrypted' => false],
            ['group' => 'samity', 'key' => 'samity_phone', 'value' => '01764645093', 'type' => 'string', 'label' => 'Office Phone', 'is_encrypted' => false],
            ['group' => 'samity', 'key' => 'samity_email', 'value' => 'info@bondhusomity.org', 'type' => 'string', 'label' => 'Office Email', 'is_encrypted' => false],
            ['group' => 'samity', 'key' => 'samity_address', 'value' => 'House 14, Road 6, Dhanmondi, Dhaka-1205, Bangladesh', 'type' => 'text', 'label' => 'Office Address', 'is_encrypted' => false],
            ['group' => 'samity', 'key' => 'member_id_prefix', 'value' => 'BSS', 'type' => 'string', 'label' => 'Member ID Prefix', 'is_encrypted' => false],
            ['group' => 'samity', 'key' => 'monthly_due_day', 'value' => '10', 'type' => 'string', 'label' => 'Monthly Due Day (1-28)', 'is_encrypted' => false],

            // Payment Gateways
            ['group' => 'payment', 'key' => 'sslcommerz_sandbox', 'value' => '1', 'type' => 'boolean', 'label' => 'SSLCommerz Sandbox Mode', 'is_encrypted' => false],
            ['group' => 'payment', 'key' => 'sslcommerz_store_id', 'value' => '', 'type' => 'string', 'label' => 'SSLCommerz Store ID', 'is_encrypted' => false],
            ['group' => 'payment', 'key' => 'sslcommerz_store_password', 'value' => '', 'type' => 'secret', 'label' => 'SSLCommerz Store Password', 'is_encrypted' => true],

            ['group' => 'payment', 'key' => 'bkash_sandbox', 'value' => '1', 'type' => 'boolean', 'label' => 'bKash Sandbox Mode', 'is_encrypted' => false],
            ['group' => 'payment', 'key' => 'bkash_app_key', 'value' => '', 'type' => 'string', 'label' => 'bKash App Key', 'is_encrypted' => false],
            ['group' => 'payment', 'key' => 'bkash_app_secret', 'value' => '', 'type' => 'secret', 'label' => 'bKash App Secret', 'is_encrypted' => true],
            ['group' => 'payment', 'key' => 'bkash_username', 'value' => '', 'type' => 'string', 'label' => 'bKash Username', 'is_encrypted' => false],
            ['group' => 'payment', 'key' => 'bkash_password', 'value' => '', 'type' => 'secret', 'label' => 'bKash Password', 'is_encrypted' => true],

            ['group' => 'payment', 'key' => 'nagad_sandbox', 'value' => '1', 'type' => 'boolean', 'label' => 'Nagad Sandbox Mode', 'is_encrypted' => false],
            ['group' => 'payment', 'key' => 'nagad_merchant_id', 'value' => '', 'type' => 'string', 'label' => 'Nagad Merchant ID', 'is_encrypted' => false],
            ['group' => 'payment', 'key' => 'nagad_merchant_number', 'value' => '', 'type' => 'string', 'label' => 'Nagad Merchant Number', 'is_encrypted' => false],
            ['group' => 'payment', 'key' => 'nagad_public_key', 'value' => '', 'type' => 'text', 'label' => 'Nagad Public Key', 'is_encrypted' => true],
            ['group' => 'payment', 'key' => 'nagad_private_key', 'value' => '', 'type' => 'text', 'label' => 'Nagad Private Key', 'is_encrypted' => true],

            // Meta WhatsApp Cloud API
            ['group' => 'whatsapp', 'key' => 'whatsapp_enabled', 'value' => '0', 'type' => 'boolean', 'label' => 'Enable WhatsApp Notifications', 'is_encrypted' => false],
            ['group' => 'whatsapp', 'key' => 'whatsapp_api_version', 'value' => 'v20.0', 'type' => 'string', 'label' => 'Meta Graph API Version', 'is_encrypted' => false],
            ['group' => 'whatsapp', 'key' => 'whatsapp_phone_number_id', 'value' => '', 'type' => 'string', 'label' => 'WhatsApp Phone Number ID', 'is_encrypted' => false],
            ['group' => 'whatsapp', 'key' => 'whatsapp_access_token', 'value' => '', 'type' => 'secret', 'label' => 'WhatsApp Permanent Access Token', 'is_encrypted' => true],
            ['group' => 'whatsapp', 'key' => 'whatsapp_admin_phone', 'value' => '8801764645093', 'type' => 'string', 'label' => 'Admin WhatsApp Number', 'is_encrypted' => false],
            ['group' => 'whatsapp', 'key' => 'whatsapp_use_template', 'value' => '0', 'type' => 'boolean', 'label' => 'Use Approved WhatsApp Templates', 'is_encrypted' => false],
            ['group' => 'whatsapp', 'key' => 'whatsapp_template_member', 'value' => 'payment_receipt_member', 'type' => 'string', 'label' => 'Member Receipt Template Name', 'is_encrypted' => false],
            ['group' => 'whatsapp', 'key' => 'whatsapp_template_admin', 'value' => 'payment_alert_admin', 'type' => 'string', 'label' => 'Admin Alert Template Name', 'is_encrypted' => false],
            ['group' => 'whatsapp', 'key' => 'whatsapp_overdue_auto_enabled', 'value' => '1', 'type' => 'boolean', 'label' => 'Auto-Send WhatsApp on Overdue Due Date', 'is_encrypted' => false],
            ['group' => 'whatsapp', 'key' => 'whatsapp_template_overdue', 'value' => 'due_overdue_reminder', 'type' => 'string', 'label' => 'Overdue Reminder Template Name', 'is_encrypted' => false],
        ];

        foreach ($defaults as $item) {
            Setting::query()->firstOrCreate(
                ['key' => $item['key']],
                $item
            );
        }
    }
}
