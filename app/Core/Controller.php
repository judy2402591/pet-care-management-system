<?php
declare(strict_types=1);

namespace PetCare\Core;

use PetCare\Models\User;

/**
 * Base class for API controllers. A controller turns a Request into a Response
 * by delegating all business rules to a service.
 */
abstract class Controller
{
    protected function ok(array $extra = [], int $status = 200): Response
    {
        return Response::json(['ok' => true] + $extra, $status);
    }

    /** @param object[] $models objects exposing toArray() @return array[] */
    protected function toArrays(array $models): array
    {
        return array_map(static fn (object $model): array => $model->toArray(), $models);
    }

    protected function id(Request $request): int
    {
        return Validator::positiveInt($request->get('id'), 'ID');
    }
}
