<?php

namespace App\Models;

use App\Models\Concerns\PlainDates;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Samples given to a person (+) and handed out by them (−). The balance is the sum. */
class SampleMove extends Model
{
    use PlainDates;

    protected array $plainDates = ['date'];

    public const REASONS = ['issued' => 'Given to MR', 'given' => 'Handed out', 'returned' => 'Returned', 'correction' => 'Correction'];

    protected $fillable = ['user_id', 'product_id', 'qty', 'reason', 'daily_report_entry_id', 'by', 'note', 'date'];

    protected function casts(): array
    {
        return ['date' => 'date', 'qty' => 'integer'];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function giver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'by');
    }

    /** @return \Illuminate\Support\Collection<int, int> product id => balance */
    public static function balances(int $userId)
    {
        return self::where('user_id', $userId)->selectRaw('product_id, SUM(qty) as q')->groupBy('product_id')->pluck('q', 'product_id')->map(fn ($q) => (int) $q);
    }
}
