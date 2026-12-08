<?php

namespace App\Models\Concerns;

use App\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Data inventaris yang penghapusannya diajukan staf dan menunggu owner (kolom delete_requested_*). */
trait HasDeleteRequest
{
    public function initializeHasDeleteRequest(): void
    {
        $this->mergeCasts(['delete_requested_at' => 'datetime']);
    }

    public function deleteRequester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'delete_requested_by');
    }
}
