<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Transaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'type', 'transaction_date', 'category_id', 'tourism_place_id', 'income_source_id',
        'package_name', 'description', 'quantity', 'unit_price', 'amount',
        'payment_method', 'status', 'proof_path', 'custom_values',
    ];

    protected function casts(): array
    {
        return [
            'transaction_date' => 'date',
            'quantity' => 'decimal:2',
            'unit_price' => 'decimal:2',
            'amount' => 'decimal:2',
            'custom_values' => 'array',
        ];
    }

    /**
     * Scope transactions by keyword across core columns, relations, status, and custom fields.
     */
    public function scopeSearch(Builder $query, string $search): Builder
    {
        $term = trim($search);
        if ($term === '') {
            return $query;
        }

        $lower = mb_strtolower($term);
        $digits = preg_replace('/[^\d]/', '', $term);

        return $query->where(function (Builder $q) use ($term, $lower, $digits) {
            $q->where('description', 'like', "%{$term}%")
                ->orWhere('package_name', 'like', "%{$term}%")
                ->orWhere('payment_method', 'like', "%{$term}%")
                ->orWhere('status', 'like', "%{$term}%")
                ->orWhere('custom_values', 'like', "%{$term}%")
                ->orWhereHas('category', fn (Builder $cq) => $cq->where('name', 'like', "%{$term}%"))
                ->orWhereHas('tourismPlace', fn (Builder $pq) => $pq->where('name', 'like', "%{$term}%"))
                ->orWhereHas('incomeSource', fn (Builder $sq) => $sq->where('name', 'like', "%{$term}%"));

            if (mb_strlen($lower) >= 3) {
                if (str_starts_with('selesai', $lower) || str_starts_with('completed', $lower)) {
                    $q->orWhere('status', 'completed');
                }
                if (str_starts_with('menunggu', $lower) || str_starts_with('pending', $lower)) {
                    $q->orWhere('status', 'pending');
                }
                if (str_starts_with('pemasukan', $lower) || str_starts_with('income', $lower)) {
                    $q->orWhere('type', 'income');
                }
                if (str_starts_with('pengeluaran', $lower) || str_starts_with('expense', $lower)) {
                    $q->orWhere('type', 'expense');
                }
            }

            if ($digits !== '' && strlen($digits) >= 2) {
                $q->orWhere('amount', (float) $digits)
                    ->orWhere('amount', 'like', "%{$digits}%");
            }
        });
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function tourismPlace()
    {
        return $this->belongsTo(TourismPlace::class);
    }

    public function incomeSource()
    {
        return $this->belongsTo(IncomeSource::class);
    }
}
