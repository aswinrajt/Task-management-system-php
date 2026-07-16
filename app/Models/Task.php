<?php

namespace App\Models;

use App\Enums\Responsibility;
use App\Enums\TaskStatus;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Task extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'title',
        'description',
        'status',
        'due_date',
        'owner_id',
    ];

    protected function casts(): array
    {
        return [
            'status' => TaskStatus::class,
            'due_date' => 'date',
        ];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)
            ->withPivot('responsibility')
            ->withTimestamps();
    }

    public function isOwnedBy(User $user): bool
    {
        return $this->owner_id === $user->id;
    }

    public function isAssignedTo(User $user): bool
    {
        return $this->users()->where('users.id', $user->id)->exists();
    }

    public function assigneeCount(): int
    {
        return $this->users()->count();
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->role->isAdmin()) {
            return $query;
        }

        return $query->where(function (Builder $builder) use ($user) {
            $builder->where('owner_id', $user->id)
                ->orWhereHas('users', fn (Builder $relation) => $relation->where('users.id', $user->id));
        });
    }

    public function attachOwner(User $user): void
    {
        $this->users()->syncWithoutDetaching([
            $user->id => ['responsibility' => Responsibility::Owner->value],
        ]);
    }

    public function attachContributors(array $userIds): void
    {
        $payload = collect($userIds)
            ->reject(fn (int $id) => $id === $this->owner_id)
            ->mapWithKeys(fn (int $id) => [$id => ['responsibility' => Responsibility::Contributor->value]])
            ->all();

        if ($payload !== []) {
            $this->users()->syncWithoutDetaching($payload);
        }
    }
}
