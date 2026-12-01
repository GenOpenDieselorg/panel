<?php

namespace Pterodactyl\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Model as EloquentModel;

/**
 * @property int $id
 * @property int $node_id
 * @property string $host
 * @property int $port
 * @property \Carbon\CarbonImmutable|null $expires_at
 * @property string|null $subject
 * @property string|null $issuer
 * @property string|null $error
 * @property \Carbon\CarbonImmutable|null $checked_at
 * @property Node $node
 */
class NodeCertificateCheck extends EloquentModel
{
    protected $table = 'node_certificate_checks';

    protected $guarded = ['id', 'created_at', 'updated_at'];

    protected $casts = [
        'node_id' => 'integer',
        'port' => 'integer',
        'expires_at' => 'immutable_datetime',
        'checked_at' => 'immutable_datetime',
    ];

    public function node(): BelongsTo
    {
        return $this->belongsTo(Node::class);
    }
}
