<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Vendor extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'company_id','code','name','name_ar','category','logo_path',
        'commercial_register','vat_number',
        'email','phone','phones','emails','contacts',
        'contact_person','address','city','country',
        'currency','credit_limit','status','rating',
        'bank_name','account_name','account_number','iban','swift_code',
        'banks',
    ];

    protected $appends = ['logo_url'];

    protected function casts(): array
    {
        return [
            'phones'      => 'array',
            'emails'      => 'array',
            'contacts'    => 'array',
            'credit_limit' => 'decimal:2',
            'rating'      => 'decimal:2',
            'banks'       => 'array',
        ];
    }

    public function company(): BelongsTo      { return $this->belongsTo(Company::class); }
    public function purchaseOrders(): HasMany { return $this->hasMany(PurchaseOrder::class); }
    public function documents(): HasMany      { return $this->hasMany(VendorDocument::class); }

    public function getLogoUrlAttribute(): ?string
    {
        return $this->logo_path ? asset('storage/' . $this->logo_path) : null;
    }

    // Category labels
    public static array $categories = [
        'material'   => 'مواد',
        'service'    => 'خدمات',
        'consultant' => 'استشاري',
        'contractor' => 'مقاول',
        'equipment'  => 'معدات',
        'it'         => 'تقنية معلومات',
    ];
}
