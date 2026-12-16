<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'code',
        'contact_person',
        'phone',
        'email',
        'address',
        'tax_number',
        'commercial_register',
        'logo',
        'payment_terms',
        'opening_balance',
        'notes',
        'status',
    ];

    protected $casts = [
        'status' => 'boolean',
        'opening_balance' => 'decimal:2',
    ];

    public function salesOrders(): HasMany
    {
        return $this->hasMany(SalesOrder::class);
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function financialTransactions(): HasMany
    {
        return $this->hasMany(FinancialTransaction::class);
    }

    public function getTotalInvoicedAttribute(): float
    {
        return (float) $this->financialTransactions()
            ->where('type', 'sales_invoice')
            ->sum('amount');
    }

    public function getTotalCollectedAttribute(): float
    {
        return (float) $this->financialTransactions()
            ->where('type', 'customer_payment')
            ->sum('amount');
    }

    public function getCurrentBalanceAttribute(): float
    {
        return (float) ($this->opening_balance + $this->total_invoiced - $this->total_collected);
    }

    public function getLogoUrlAttribute(): string
    {
        if ($this->logo && file_exists(public_path($this->logo))) {
            return asset($this->logo);
        }
        if ($this->logo && (str_starts_with($this->logo, 'http://') || str_starts_with($this->logo, 'https://')) && ! str_contains($this->logo, 'alphaegypt1.com')) {
            return $this->logo;
        }

        $initials = mb_substr(trim($this->name), 0, 2);
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="128" height="128" viewBox="0 0 128 128">'
            .'<rect width="128" height="128" rx="24" fill="#dc2626"/>'
            .'<text x="50%" y="54%" dominant-baseline="middle" text-anchor="middle" fill="#ffffff" font-family="Cairo, Arial, sans-serif" font-size="44" font-weight="bold">'
            .htmlspecialchars($initials, ENT_XML1, 'UTF-8')
            .'</text></svg>';

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }
}
