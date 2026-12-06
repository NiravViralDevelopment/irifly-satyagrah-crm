<?php

namespace App\Enums;

enum PropertyActivityType: string
{
    case Created = 'created';
    case Imported = 'imported';
    case Updated = 'updated';
    case StatusChanged = 'status_changed';
    case PriceChanged = 'price_changed';
    case Assigned = 'assigned';
    case PhotosAdded = 'photos_added';
    case PhotoRemoved = 'photo_removed';
    case Note = 'note';
}
