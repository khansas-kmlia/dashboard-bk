<?php

namespace App\Casts;

use App\Enums\CaseStatus;
use App\Models\CaseStatusItem;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

/**
 * @implements CastsAttributes<CaseStatusItem, CaseStatusItem|CaseStatus|string>
 */
class CaseStatusCast implements CastsAttributes
{
    /**
     * Cast the given value into a CaseStatusItem object with ->value and ->badgeClasses().
     *
     * @param  array<string, mixed>  $attributes
     */
    public function get(Model $model, string $key, mixed $value, array $attributes): CaseStatusItem
    {
        $name = $value instanceof CaseStatus ? $value->value : (string) $value;

        return CaseStatusItem::resolveByName($name);
    }

    /**
     * Prepare the given value for storage as a string.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function set(Model $model, string $key, mixed $value, array $attributes): string
    {
        if ($value instanceof CaseStatus) {
            return $value->value;
        }

        if ($value instanceof CaseStatusItem) {
            return $value->name;
        }

        return (string) $value;
    }
}
