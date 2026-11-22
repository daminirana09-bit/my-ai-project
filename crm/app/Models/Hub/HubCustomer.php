<?php

namespace App\Models\Hub;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HubCustomer extends Model
{
    protected $fillable = ['company', 'contact_name', 'email', 'phone', 'gstin', 'city', 'notes'];

    protected function casts(): array
    {
        return ['email' => 'encrypted', 'phone' => 'encrypted'];
    }

    public function licences(): HasMany { return $this->hasMany(HubLicence::class); }
}
