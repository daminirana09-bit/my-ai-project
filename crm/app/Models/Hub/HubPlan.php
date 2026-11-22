<?php

namespace App\Models\Hub;

use Illuminate\Database\Eloquent\Model;

class HubPlan extends Model
{
    protected $fillable = ['name', 'price_monthly', 'price_yearly', 'max_users', 'features', 'active', 'razorpay_plan_monthly', 'razorpay_plan_yearly'];

    protected function casts(): array
    {
        return ['price_monthly' => 'decimal:2', 'price_yearly' => 'decimal:2', 'active' => 'boolean'];
    }

    public function price(string $period): float
    {
        return (float) ($period === 'yearly' ? $this->price_yearly : $this->price_monthly);
    }
}
