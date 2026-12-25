<?php

declare(strict_types=1);

namespace Modules\Tags\Domain;

enum OrderStatus: string
{
    case Waiting = 'waiting';
    case Paid = 'paid';
    case Printing = 'printing';
    case Shipped = 'shipped';
    case Delivered = 'delivered';
    case Cancelled = 'cancelled';

    /** Steps the print team may move an order to. Payment decides the first two. */
    public function next(): ?self
    {
        return match ($this) {
            self::Paid => self::Printing,
            self::Printing => self::Shipped,
            self::Shipped => self::Delivered,
            default => null,
        };
    }
}
