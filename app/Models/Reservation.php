<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Existing MySQL table `reservation_management`
 *   resmID (PK) | drivername | contactinfo | slot | date | time | status | res_created_at varchar(45)
 */
class Reservation extends Model
{
    public const STATUSES = ['Pending', 'Confirmed', 'Cancelled'];

    protected $table = 'reservation_management';

    protected $primaryKey = 'resmID';

    public $timestamps = false;

    protected $fillable = ['drivername', 'contactinfo', 'slot', 'date', 'time', 'status', 'res_created_at'];

    protected $casts = ['date' => 'date:Y-m-d'];

    /** Reservation ID shown to drivers and guards, e.g. RSV-0007 (built from resmID). */
    public function getRefAttribute(): string
    {
        return 'RSV-' . str_pad((string) $this->getKey(), 4, '0', STR_PAD_LEFT);
    }
}
