<?php

namespace App\Models\StorePanel;

class StoreActivityLog extends StoreScopedModel
{
    protected $guarded = ['id'];

    protected $casts = [
        'request_data' => 'array',
        'response_status' => 'integer',
        'duration_ms' => 'integer',
    ];
}
