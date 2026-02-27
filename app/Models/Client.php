<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use App\Models\Loan;

class Client extends Model
{
    use HasFactory;

    protected $fillable = [
        'client_id',
        'title',
        'first_name',
        'middle_name',
        'last_name',
        'phone_1',
        'phone_2',
        'email',
        'address_1',
        'address_2',
        'place_of_employment',
        'place_of_employment_address',
        'work_telephone',
        'work_permit_exp_date',
        'work_permit_na',
        'ref_title',
        'ref_first_name',
        'ref_last_name',
        'ref_phone',
        'guarantor_title',
        'guarantor_first_name',
        'guarantor_last_name',
        'guarantor_phone',
        'guarantor_address_1',
        'guarantor_address_2',
        'guarantor_place_of_employment',
        'image_path'
    ];

    protected $casts = [
        'work_permit_exp_date' => 'date',
        'work_permit_na' => 'boolean',
    ];

    /**
     * Get the full name of the client
     */
    public function getFullNameAttribute()
    {
        return trim("{$this->first_name} {$this->middle_name} {$this->last_name}");
    }

    /**
     * Get the display name (Last, First format)
     */
    public function getDisplayNameAttribute()
    {
        return "{$this->last_name}, {$this->first_name}";
    }

    /**
     * Get the client list display format
     */
    public function getListDisplayAttribute()
    {
        return "{$this->last_name}, " . substr($this->first_name, 0, 1) . " ({$this->client_id})";
    }

    /**
     * Get the image URL
     */
    public function getImageUrlAttribute()
    {
        if ($this->image_path) {
            $disk = 'public';
            if (\Storage::disk($disk)->exists($this->image_path)) {
                try {
                    $fileContents = \Storage::disk($disk)->get($this->image_path);
                    $base64 = base64_encode($fileContents);
                    $extension = strtolower(pathinfo($this->image_path, PATHINFO_EXTENSION));
                    $mimeTypes = [
                        'jpg' => 'image/jpeg',
                        'jpeg' => 'image/jpeg',
                        'png' => 'image/png',
                        'gif' => 'image/gif',
                        'webp' => 'image/webp',
                        'bmp' => 'image/bmp'
                    ];
                    $mimeType = $mimeTypes[$extension] ?? 'image/jpeg';
                    return 'data:' . $mimeType . ';base64,' . $base64;
                } catch (\Exception $e) {
                    // Fallback to storage URL
                    $imageUrl = \Storage::disk($disk)->url($this->image_path);
                    if (str_contains($imageUrl, 'http')) {
                        $imageUrl = parse_url($imageUrl, PHP_URL_PATH);
                    }
                    return $imageUrl;
                }
            }
        }
        // Return placeholder image
        return "https://placehold.co/150x180/1d4ed8/ffffff?text=Photo";
    }

    /**
     * Search clients by name or client ID
     */
    public static function search($query)
    {
        return self::where('client_id', 'like', "%{$query}%")
            ->orWhere('first_name', 'like', "%{$query}%")
            ->orWhere('last_name', 'like', "%{$query}%")
            ->orWhere('email', 'like', "%{$query}%")
            ->orderBy('last_name')
            ->orderBy('first_name');
    }

    /**
     * Search clients by name or client ID with database connection
     */
    public function scopeSearch($query, $searchTerm)
    {
        return $query->where('client_id', 'like', "%{$searchTerm}%")
            ->orWhere('first_name', 'like', "%{$searchTerm}%")
            ->orWhere('last_name', 'like', "%{$searchTerm}%")
            ->orWhere('email', 'like', "%{$searchTerm}%")
            ->orderBy('last_name')
            ->orderBy('first_name');
    }

    /**
     * Generate next client ID
     */
    public static function generateClientId()
    {
        $lastClient = self::orderBy('id', 'desc')->first();
        
        if (!$lastClient) {
            return 'RM1001';
        }
        
        // Extract number from last client ID (e.g., RM1029 -> 1029)
        $lastNumber = (int) substr($lastClient->client_id, 2);
        $nextNumber = $lastNumber + 1;
        
        return 'RM' . $nextNumber;
    }

    /**
     * Boot method to auto-generate client ID
     */
    protected static function boot()
    {
        parent::boot();
        
        static::creating(function ($client) {
            if (!$client->client_id) {
                $client->client_id = self::generateClientId();
            }
        });
    }

    /**
     * Relationship: notes left on this client
     */
    public function notes()
    {
        return $this->hasMany(ClientNote::class);
    }

    /**
     * Relationship: loans associated with this client
     */
    public function loans()
    {
        return $this->hasMany(Loan::class);
    }
}