<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Report extends Model
{
    protected $fillable = [
        'telegram_user_id',
        'period_start',
        'period_end',
        'total_income',
        'total_expense',
        'net_balance',
        'category_breakdown'
    ];

    protected $casts = [
        'period_start' => 'date',
        'period_end' => 'date',
        'total_income' => 'decimal:2',
        'total_expense' => 'decimal:2',
        'net_balance' => 'decimal:2',
        'category_breakdown' => 'array'
    ];

    public function telegramUser(): BelongsTo
    {
        return $this->belongsTo(TelegramUser::class);
    }
}
