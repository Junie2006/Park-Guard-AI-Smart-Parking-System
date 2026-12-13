<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Existing MySQL table `slot_status_history`
 *   slotID (PK) | date varchar(45) | slot varchar(45) | time time | status varchar(45)
 */
class SlotHistory extends Model
{
    public const STATUSES = ['Available', 'Reserved', 'Occupied'];

    protected $table = 'slot_status_history';

    protected $primaryKey = 'slotID';

    public $timestamps = false;

    protected $fillable = ['date', 'slot', 'time', 'status'];
}
