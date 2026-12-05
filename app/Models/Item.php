<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Particular / Items master (e.g. VISITING CARD, SHADI CARD, FLEX).
 *
 * Soft deleted only: a deleted item disappears from the list and from new
 * orders, but the row stays (order rows keep their link) and can be restored.
 */
class Item extends Model
{
    use SoftDeletes;

    public const ACTIVE = 1;
    public const INACTIVE = 0;

    protected $fillable = ['name', 'rate', 'status', 'created_by', 'deleted_by'];

    protected $casts = [
        'rate' => 'float',
        'status' => 'integer',
    ];

    /** Names are stored upper-case, like the rest of the order form. */
    public static function normalizeName(?string $name): string
    {
        return mb_strtoupper(trim(preg_replace('/\s+/', ' ', (string) $name)));
    }

    public function scopeActive($query)
    {
        return $query->where('status', self::ACTIVE);
    }

    public function orderProducts()
    {
        return $this->hasMany(OrderProduct::class);
    }

    /** Active items for the order-row dropdown. */
    public static function forDropdown()
    {
        return static::active()->orderBy('name')->get(['id', 'name', 'rate']);
    }
}
