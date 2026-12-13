<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Existing MySQL table `prediction_history`
 *   historyid (PK) | slot varchar(45) | target_time datetime(6) | result varchar(45) | confidence varchar(45)
 */
class PredictionHistory extends Model
{
    protected $table = 'prediction_history';

    protected $primaryKey = 'historyid';

    public $timestamps = false;

    protected $fillable = ['slot', 'target_time', 'result', 'confidence'];

    protected $casts = ['target_time' => 'datetime'];

    /** The shape the Prediction History table on the driver page expects. */
    public function toRow(): array
    {
        return [
            'id'         => $this->getKey(),
            'slot'       => $this->slot,
            'date'       => $this->target_time->format('Y-m-d'),
            'result'     => $this->result,
            'confidence' => $this->confidence,
        ];
    }
}
