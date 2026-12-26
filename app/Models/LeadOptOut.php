<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Schema;

class LeadOptOut extends Model
{
    use HasFactory;

    protected $fillable = [
        'email_hash',
        'domain_hash',
        'phone_hash',
        'place_id_hash',
        'name_address_hash',
        'reason',
        'requested_by_ip',
        'opted_out_at',
    ];

    protected $casts = [
        'opted_out_at' => 'datetime',
    ];

    public static function hashEmail(?string $email): ?string
    {
        $clean = strtolower(trim((string) $email));
        return $clean !== '' ? hash('sha256', $clean) : null;
    }

    public static function hashDomain(?string $domain): ?string
    {
        $clean = strtolower(trim((string) $domain));
        return $clean !== '' ? hash('sha256', $clean) : null;
    }

    public static function hashPhone(?string $phone): ?string
    {
        $digits = preg_replace('/\D/', '', (string) $phone);
        if (strlen($digits) >= 10) {
            $digits = substr($digits, -10);
        }
        return strlen($digits) >= 7 ? hash('sha256', $digits) : null;
    }

    public static function hashPlaceId(?string $placeId): ?string
    {
        $clean = trim((string) $placeId);
        return $clean !== '' ? hash('sha256', $clean) : null;
    }

    public static function hashNameAddress(?string $name, ?string $address): ?string
    {
        $n = preg_replace('/\s+/', ' ', strtolower(trim((string) $name)));
        if ($n === '') {
            return null;
        }
        $a = preg_replace('/\s+/', ' ', strtolower(trim((string) $address)));
        $aShort = mb_substr($a, 0, 80);
        return hash('sha256', "{$n}|{$aShort}");
    }

    public static function isBlacklisted(
        ?string $email,
        ?string $domain,
        ?string $phone,
        ?string $placeId = null,
        ?string $name = null,
        ?string $address = null
    ): bool {
        $query = static::query();
        $conditions = false;

        if ($h = self::hashEmail($email)) {
            $query->orWhere('email_hash', $h);
            $conditions = true;
        }
        if ($h = self::hashDomain($domain)) {
            $query->orWhere('domain_hash', $h);
            $conditions = true;
        }
        if ($h = self::hashPhone($phone)) {
            $query->orWhere('phone_hash', $h);
            $conditions = true;
        }
        if (!empty($phone)) {
            // Backward compatibility with legacy raw-normalized phone hashes
            $legacyClean = preg_replace('/[^\d+]/', '', $phone);
            if ($legacyClean !== '') {
                $query->orWhere('phone_hash', hash('sha256', $legacyClean));
                $conditions = true;
            }
        }
        if (Schema::hasColumn('lead_opt_outs', 'place_id_hash') && ($h = self::hashPlaceId($placeId))) {
            $query->orWhere('place_id_hash', $h);
            $conditions = true;
        }
        if (Schema::hasColumn('lead_opt_outs', 'name_address_hash') && ($h = self::hashNameAddress($name, $address))) {
            $query->orWhere('name_address_hash', $h);
            $conditions = true;
        }

        return $conditions && $query->exists();
    }

    /**
     * Permanently record deleted/blocked lead fingerprints so future extension syncs never re-create it.
     * Safely ignores duplicate hash collisions (e.g. two junk leads sharing no contact or same phone).
     */
    public static function blockLead(Lead $lead, string $reason = 'Deleted by staff', ?string $ip = null): void
    {
        $hasPlace = Schema::hasColumn('lead_opt_outs', 'place_id_hash');
        $hasNa = Schema::hasColumn('lead_opt_outs', 'name_address_hash');

        $payload = [
            'reason'          => mb_substr($reason, 0, 250),
            'requested_by_ip' => $ip,
            'opted_out_at'    => now(),
        ];

        $candidates = [
            ['place_id_hash', $hasPlace ? self::hashPlaceId($lead->google_place_id) : null],
            ['name_address_hash', $hasNa ? self::hashNameAddress($lead->business_name, $lead->address) : null],
            ['phone_hash', self::hashPhone($lead->primary_phone)],
            ['email_hash', self::hashEmail($lead->primary_email)],
            ['domain_hash', self::hashDomain($lead->normalized_domain)],
        ];

        foreach ($candidates as [$col, $hash]) {
            if (!$hash) {
                continue;
            }
            try {
                if (!static::where($col, $hash)->exists()) {
                    static::create(array_merge([$col => $hash], $payload));
                }
            } catch (QueryException) {
                // Safe duplicate ignore (UNIQUE constraint race)
            }
        }
    }
}
