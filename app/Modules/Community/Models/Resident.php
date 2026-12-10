<?php

namespace App\Modules\Community\Models;

use App\Core\Audit\Auditable;
use App\Core\Files\File;
use App\Core\Support\Concerns\TracksUsers;
use App\Core\Support\Text\TextNormalizer;
use App\Core\Tenancy\BelongsToMasjid;
use App\Modules\Community\Enums\Gender;
use App\Modules\Community\Enums\MaritalStatus;
use App\Modules\Community\Enums\RelationToHead;
use App\Modules\Community\Enums\Residence;
use App\Modules\Community\Enums\ResidentStatus;
use App\Modules\Madrasa\Students\Models\Student;
use App\Modules\Madrasa\Teachers\Models\Teacher;
use App\Modules\Registry\Models\BirthRecord;
use App\Modules\Registry\Models\DeathRecord;
use Database\Factories\ResidentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * The person register. Students and teachers link here; non-members have is_member = false.
 */
#[Table('residents')]
#[UseFactory(ResidentFactory::class)]
#[Fillable([
    'code', 'household_id', 'relation_to_head', 'is_member', 'full_name', 'full_name_local', 'gender',
    'date_of_birth', 'dob_is_approximate', 'father_name', 'mother_name', 'spouse_name', 'father_id',
    'mother_id', 'spouse_id', 'marital_status', 'mobile', 'alt_mobile', 'email', 'address', 'occupation',
    'education', 'residence', 'registration_date', 'status', 'status_changed_on', 'photo_file_id', 'notes',
])]
class Resident extends Model
{
    use Auditable, BelongsToMasjid, HasFactory, SoftDeletes, TracksUsers;

    protected static function booted(): void
    {
        static::saving(function (Resident $resident): void {
            $resident->full_name = TextNormalizer::clean($resident->full_name);
            $resident->full_name_local = TextNormalizer::clean($resident->full_name_local);
            $resident->name_normalized = TextNormalizer::searchKey($resident->full_name);
        });
    }

    protected function casts(): array
    {
        return [
            'is_member' => 'boolean',
            'gender' => Gender::class,
            'relation_to_head' => RelationToHead::class,
            'marital_status' => MaritalStatus::class,
            'residence' => Residence::class,
            'status' => ResidentStatus::class,
            'date_of_birth' => 'date',
            'dob_is_approximate' => 'boolean',
            'registration_date' => 'date',
            'status_changed_on' => 'date',
        ];
    }

    // ------------------------------------------------------------ Relationships

    public function household(): BelongsTo
    {
        return $this->belongsTo(Household::class);
    }

    public function father(): BelongsTo
    {
        return $this->belongsTo(Resident::class, 'father_id');
    }

    public function mother(): BelongsTo
    {
        return $this->belongsTo(Resident::class, 'mother_id');
    }

    public function spouse(): BelongsTo
    {
        return $this->belongsTo(Resident::class, 'spouse_id');
    }

    public function childrenAsFather(): HasMany
    {
        return $this->hasMany(Resident::class, 'father_id');
    }

    public function childrenAsMother(): HasMany
    {
        return $this->hasMany(Resident::class, 'mother_id');
    }

    public function student(): HasOne
    {
        return $this->hasOne(Student::class);
    }

    public function teacher(): HasOne
    {
        return $this->hasOne(Teacher::class);
    }

    public function birthRecord(): HasOne
    {
        return $this->hasOne(BirthRecord::class, 'child_resident_id');
    }

    public function deathRecord(): HasOne
    {
        return $this->hasOne(DeathRecord::class);
    }

    public function history(): HasMany
    {
        return $this->hasMany(ResidentHistory::class)->latest('effective_date');
    }

    public function photo(): BelongsTo
    {
        return $this->belongsTo(File::class, 'photo_file_id');
    }

    public function documents(): MorphMany
    {
        return $this->morphMany(File::class, 'fileable');
    }

    // ------------------------------------------------------------------ Scopes

    public function scopeMembers(Builder $query): void
    {
        $query->where('is_member', true);
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('status', ResidentStatus::Active);
    }

    public function scopeLiving(Builder $query): void
    {
        $query->where('status', '!=', ResidentStatus::Deceased);
    }

    // ----------------------------------------------------------------- Helpers

    public function age(): ?int
    {
        return $this->date_of_birth?->age;
    }

    /** Name in the local script when the UI is Kannada/Malayalam and one is recorded. */
    public function displayName(?string $locale = null): string
    {
        $locale ??= app()->getLocale();

        return $locale !== 'en' && filled($this->full_name_local) ? $this->full_name_local : $this->full_name;
    }
}
