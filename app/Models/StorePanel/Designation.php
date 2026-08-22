<?php

namespace App\Models\StorePanel;

class Designation extends StoreScopedModel
{
    protected bool $includeGlobalStoreRecords = true;
    protected $fillable = ['name','status','store_id'];
}
