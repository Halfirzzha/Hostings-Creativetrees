<?php

namespace App\Models;

use App\Support\StorageUnit;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class HostingPlan extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $fillable = [
        'name',
        'code',
        'provider_package',
        'cpu_cores',
        'ram_mb',
        'storage_mb',
        'bandwidth_mb',
        'monthly_price',
        'status',
        'description',
        'max_addon_domains',
        'max_subdomains',
        'max_email_accounts',
        'max_databases',
        'max_ftp_accounts',
        'max_inodes',
    ];

    protected function casts(): array
    {
        return [
            'cpu_cores'          => 'integer',
            'ram_mb'             => 'integer',
            'storage_mb'         => 'integer',
            'bandwidth_mb'       => 'integer',
            'monthly_price'      => 'decimal:2',
            'max_addon_domains'  => 'integer',
            'max_subdomains'     => 'integer',
            'max_email_accounts' => 'integer',
            'max_databases'      => 'integer',
            'max_ftp_accounts'   => 'integer',
            'max_inodes'         => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $plan): void {
            $plan->name             = (string) Str::of((string) $plan->name)->squish()->title();
            $plan->code             = Str::upper(trim((string) $plan->code));
            $plan->provider_package = trim((string) $plan->provider_package);
        });
    }

    public function setStorageMbAttribute(string|int|float|null $value): void
    {
        $this->attributes['storage_mb'] = StorageUnit::parseToMb($value);
    }

    public function setBandwidthMbAttribute(string|int|float|null $value): void
    {
        $this->attributes['bandwidth_mb'] = StorageUnit::parseToMb($value);
    }

    public function setRamMbAttribute(string|int|float|null $value): void
    {
        $this->attributes['ram_mb'] = StorageUnit::parseToMb($value);
    }

    public function hostings(): HasMany
    {
        return $this->hasMany(Hosting::class, 'hosting_plan_id');
    }
}

