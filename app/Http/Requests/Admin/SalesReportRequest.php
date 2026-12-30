<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\Concerns\ReadsFilters;
use App\Models\Order;
use App\Support\DateRange;
use Illuminate\Foundation\Http\FormRequest;

class SalesReportRequest extends FormRequest
{
    use ReadsFilters;

    /**
     * The longest range to report on, which is a leap year.
     */
    public const int MAX_DAYS = 366;

    protected const int DEFAULT_DAYS = 30;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('viewAny', Order::class) ?? false;
    }

    /**
     * Get the days to report on, by default the last 30.
     *
     * A range that is too long keeps its last day and starts later.
     */
    public function range(): DateRange
    {
        $from = $this->day('from');
        $to = $this->day('to');

        if ($from === null || $to === null || $from > $to) {
            return DateRange::lastDays(self::DEFAULT_DAYS);
        }

        return new DateRange($from->max($to->subDays(self::MAX_DAYS - 1)), $to);
    }
}
