<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\CookLogResource;
use Application\UseCases\LogCooking;
use DateTimeImmutable;
use DateTimeZone;
use Domain\Cooking\CookLog;
use Illuminate\Http\Request;

class CookLogController extends Controller
{
    public function __construct(private readonly LogCooking $cooking) {}

    public function index(int $recipe)
    {
        return CookLogResource::collection($this->cooking->history($recipe));
    }

    public function store(Request $request, int $recipe)
    {
        $data = $request->validate([
            'cooked_at' => 'nullable|date',
            'rating' => 'nullable|integer|between:1,5',
            'note' => 'nullable|string|max:5000',
            'actual_portions' => 'nullable|integer|min:1',
            'actual_keeps_days' => 'nullable|integer|min:1',
        ]);
        $int = fn (string $key) => isset($data[$key]) ? (int) $data[$key] : null;
        $cookedAt = (new DateTimeImmutable($data['cooked_at'] ?? 'now'))
            ->setTimezone(new DateTimeZone(config('app.timezone')));

        $result = ($this->cooking)(new CookLog(
            null, $recipe, $cookedAt, $int('rating'), $data['note'] ?? null,
            $int('actual_portions'), $int('actual_keeps_days'),
        ));

        return (new CookLogResource($result['log']))
            ->additional(['suggestions' => (object) $result['suggestions']])
            ->response()->setStatusCode(201);
    }
}
