<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Claim extends Model
{
    use HasFactory;

    /** Status-waarden met hun label (volgorde = verloop van een bestelling). */
    public const STATUSES = [
        'claimed' => 'Nieuw binnen',
        'ready_for_pickup' => 'Klaar om op te halen',
        'picked_up' => 'Opgehaald',
    ];

    public static function labelFor(?string $status): string
    {
        return self::STATUSES[$status] ?? self::STATUSES['claimed'];
    }

    public function statusLabel(): string
    {
        return self::labelFor($this->status);
    }

    /** Bestelling-ID; producten die samen besteld zijn delen hetzelfde ID ("C12" = oude claim zonder nummer). */
    public function orderId(): string
    {
        return $this->order_ref ?? 'C' . $this->id;
    }

    protected $fillable = [
        'order_ref',
        'user_id',
        'user_name',
        'user_email',
        'product_id',
        'product_name',
        'code_id',
        'code_value',
        'color',
        'size',
        'status',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function code(): BelongsTo
    {
        return $this->belongsTo(Code::class);
    }
}
