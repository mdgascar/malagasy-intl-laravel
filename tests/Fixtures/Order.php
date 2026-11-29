<?php

declare(strict_types=1);

namespace Mdgascar\MalagasyIntl\Laravel\Tests\Fixtures;

use Illuminate\Database\Eloquent\Model;
use Mdgascar\MalagasyIntl\Laravel\Casts\AsAriary;
use Mdgascar\MalagasyIntl\Laravel\Casts\AsPhoneNumber;

/**
 * @property \Mdgascar\MalagasyIntl\Ariary\Ariary|null $total
 * @property \Mdgascar\MalagasyIntl\PhoneNumber\PhoneNumber|null $phone
 */
final class Order extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'total' => AsAriary::class,
            'phone' => AsPhoneNumber::class,
        ];
    }
}
