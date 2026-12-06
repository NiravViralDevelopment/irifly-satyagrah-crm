<?php

namespace App\Actions\Properties;

use App\Enums\PropertyActivityType;
use App\Enums\PropertyStatus;
use App\Models\Property;
use App\Models\User;

final class ChangePropertyStatus
{
    public function handle(Property $property, PropertyStatus $status, User $by, ?string $note = null): Property
    {
        $from = $property->status;

        if ($from === $status) {
            return $property;
        }

        $property->status = $status;
        $property->save();

        $property->log(PropertyActivityType::StatusChanged, $by, $note, ['from' => $from?->value, 'to' => $status->value]);

        return $property;
    }
}
