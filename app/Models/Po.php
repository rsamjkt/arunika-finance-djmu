<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Model untuk tabel arunika_po (Purchase Order).
 *
 * @property int         $id
 * @property string      $no_po
 * @property int         $vendor_id
 * @property int         $cabang_id
 * @property string      $tgl
 * @property string|null $tgl_dibutuhkan
 * @property string      $status        draft|approved|partial|closed|batal
 * @property float       $total_dpp
 * @property float       $total_ppn
 * @property float       $total
 * @property string|null $catatan
 * @property int|null    $approver_id
 * @property string|null $approved_at
 * @property int|null    $user_id
 */
class Po extends Model
{
    protected $table = 'arunika_po';

    protected $fillable = [
        'no_po', 'vendor_id', 'cabang_id', 'tgl', 'tgl_dibutuhkan',
        'status', 'total_dpp', 'total_ppn', 'total', 'catatan',
        'approver_id', 'approved_at', 'user_id', 'created_by', 'updated_by',
    ];

    protected $casts = [
        'tgl'            => 'date',
        'tgl_dibutuhkan' => 'date',
        'approved_at'    => 'datetime',
        'total_dpp'      => 'decimal:2',
        'total_ppn'      => 'decimal:2',
        'total'          => 'decimal:2',
    ];

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class, 'vendor_id');
    }

    public function cabang(): BelongsTo
    {
        return $this->belongsTo(Cabang::class, 'cabang_id');
    }

    public function details(): HasMany
    {
        return $this->hasMany(PoDetail::class, 'po_id');
    }

    public function penerimaan(): HasMany
    {
        return $this->hasMany(Penerimaan::class, 'po_id');
    }

    public function invoice(): HasOne
    {
        return $this->hasOne(InvoiceBeli::class, 'po_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approver_id');
    }

    public function scopeAktif($query)
    {
        return $query->whereNotIn('status', ['batal', 'closed']);
    }

    public function isDraft(): bool
    {
        return $this->status === 'draft';
    }

    public function isApproved(): bool
    {
        return in_array($this->status, ['approved', 'partial']);
    }

    public function labelStatus(): string
    {
        return match ($this->status) {
            'draft'    => 'Draft',
            'approved' => 'Disetujui',
            'partial'  => 'Sebagian Diterima',
            'closed'   => 'Selesai',
            'batal'    => 'Dibatalkan',
            default    => $this->status,
        };
    }
}
