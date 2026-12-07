<?php

namespace App\Models;

use App\Models\Concerns\RecordsActorNames;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string|null $pic_gudang_name
 */
class WarehouseEntryLog extends Model
{
    use RecordsActorNames;

    /** Actor id column => name kept as it was when the row was written (RecordsActorNames). */
    public const ACTOR_NAMES = ['pic_gudang_id' => 'pic_gudang_name'];

    protected $table = 'warehouse_entry_logs';

    protected $fillable = ['archive_id', 'pic_gudang_id', 'location_id', 'entry_date', 'notes'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'entry_date' => 'datetime',
        ];
    }

    /** @return BelongsTo<Archive, $this> */
    public function archive(): BelongsTo
    {
        return $this->belongsTo(Archive::class);
    }

    /** @return BelongsTo<User, $this> */
    public function picGudang(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pic_gudang_id');
    }

    /** @return BelongsTo<WarehouseLocation, $this> */
    public function location(): BelongsTo
    {
        return $this->belongsTo(WarehouseLocation::class, 'location_id');
    }
}
