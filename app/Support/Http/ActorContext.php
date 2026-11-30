<?php

namespace App\Support\Http;

use App\Support\Rbac\PermissionEvaluator;
use Illuminate\Http\Request;

/**
 * Per-request actor and permission snapshot.
 *
 * `EnsureFrrsContextIsValid` resolves both once after the FRRS context check so
 * every middleware, controller and view in the same request sees one
 * consistent authorization state. Nothing is cached across requests.
 */
final class ActorContext
{
    public const ACTOR = 'syllabihub.actor';

    public const EFFECTIVE = 'syllabihub.effective';

    /** @return array{issuer:string,subject:string,role_key:string,context_id:string}|null */
    public static function actor(Request $request, PermissionEvaluator $evaluator): ?array
    {
        if ($request->attributes->has(self::ACTOR)) {
            $actor = $request->attributes->get(self::ACTOR);

            return is_array($actor) ? $actor : null;
        }

        $actor = $evaluator->subjectFromRequest($request);
        $request->attributes->set(self::ACTOR, $actor);

        return $actor;
    }

    /** @return array<int, string> */
    public static function effective(Request $request, PermissionEvaluator $evaluator): array
    {
        $effective = $request->attributes->get(self::EFFECTIVE);

        if (is_array($effective)) {
            return $effective;
        }

        $effective = $evaluator->effectivePermissions(self::actor($request, $evaluator));
        $request->attributes->set(self::EFFECTIVE, $effective);

        return $effective;
    }
}
