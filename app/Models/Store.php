<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Store extends Model
{
    protected $fillable = [
        'type',
        'name',
        'logo',
        'favicon',
        'color',
        'contact_person',
        'phone',
        'phone2',
        'phone3',
        'whatsapp',
        'messanger',
        'social_links',
        'address',
        'marquee_text',
        'copyright_text',
        'status',
        'base_url',
        'invoice_prefix',
        'currency_sign',
        'ep_fetch_sale',
        'ep_orders',
        'ep_order_create',
        'ep_order_update',
        'ep_order_delete',
        'ep_order_status',
        'ep_order_bulk_status',

        'pathao_is_active',
        'pathao_access_token',
        'pathao_refresh_token',
        'pathao_client_id',
        'pathao_client_secret',
        'pathao_username',
        'pathao_password',
        'pathao_store_id',

        'is_steadfast_active',
        'steadfast_api_key',
        'setadfast_secret_key',

        'carrybee_is_active',
        'carrybee_store_id',
        'carrybee_phone',
        'carrybee_password',
        'carrybee_client_id',
        'carrybee_client_secret',
        'carrybee_client_context',
        'carrybee_access_token',

        'seventon_is_active',
        'seventon_email',
        'seventon_password',
        'seventon_api_token',
        'fb_pixels',
        'google_trackings',

    ];

    protected $casts = [
        'social_links' => 'array',
        'fb_pixels' => 'array',
        'google_trackings' => 'array',
    ];

    public function get_store_type()
    {
        return $this->hasOne(StoreType::class, 'id', 'type');
    }

}
