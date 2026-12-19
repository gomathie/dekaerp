<?php

namespace Systems365\Security\Http\Controllers\API\V1;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Knuckles\Scribe\Attributes\Authenticated;
use Knuckles\Scribe\Attributes\BodyParam;
use Knuckles\Scribe\Attributes\Endpoint;
use Knuckles\Scribe\Attributes\Group;
use Knuckles\Scribe\Attributes\Response;
use Knuckles\Scribe\Attributes\Subgroup;
use Knuckles\Scribe\Attributes\UrlParam;
use Laravel\Sanctum\PersonalAccessToken;
use Systems365\Security\Models\UserDevice;
use Systems365\Security\Services\TenantRoleResolver;
use Systems365\Support\Services\CompanyWrites;

#[Group('Security API Management')]
#[Subgroup('Devices', 'The phones a person is signed in on')]
#[Authenticated]
class DeviceController extends Controller
{
    #[Endpoint('Register this phone', 'Stores the phone\'s push address for the signed-in person in the company named by X-Company-Id. Nothing is sent yet. Sending the same address again answers 200 with the same id; signing in on the phone as someone else, or for another company, moves it. Signing out removes it.')]
    #[BodyParam('platform', 'string', 'android or ios.', required: true, example: 'android')]
    #[BodyParam('token', 'string', 'The native FCM or APNs address.', required: true, example: 'fcm-address-of-this-phone')]
    #[Response(status: 201, description: 'Registered', content: '{"data":{"id":5}}')]
    #[Response(status: 200, description: 'Already registered', content: '{"data":{"id":5}}')]
    #[Response(status: 403, description: 'Not a member of the company', content: '{"message": "This action is unauthorized."}')]
    #[Response(status: 422, description: 'Validation error', content: '{"message": "The selected platform is invalid.", "errors": {"platform": ["The selected platform is invalid."]}}')]
    #[Response(status: 401, description: 'Unauthenticated', content: '{"message": "Unauthenticated."}')]
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'platform' => ['required', 'string', Rule::in(['android', 'ios'])],
            'token'    => ['required', 'string', 'max:4096'],
        ]);

        $user = $request->user();
        $companyId = (int) current_company_id();

        // A member, not just someone who may open the company: staff reach
        // every company and would receive each client's alerts.
        abort_unless(in_array($companyId, app(TenantRoleResolver::class)->membershipIds($user), true), 403);

        CompanyWrites::assertAllowed($companyId);

        $accessToken = $user->currentAccessToken();

        // The address is the key, so no Idempotency-Key is needed: sending it
        // twice finds the same row. A phone has one owner at a time, so the
        // person signed in now replaces the one before, who would otherwise
        // keep receiving alerts on a phone that is no longer theirs.
        $device = DB::transaction(function () use ($data, $user, $companyId, $accessToken): UserDevice {
            $hash = UserDevice::hashToken($data['token']);

            UserDevice::query()->where('token_hash', $hash)->where('user_id', '!=', $user->getKey())->delete();

            return UserDevice::query()->updateOrCreate(['token_hash' => $hash], [
                'user_id'         => $user->getKey(),
                'company_id'      => $companyId,
                'access_token_id' => $accessToken instanceof PersonalAccessToken ? $accessToken->getKey() : null,
                'platform'        => $data['platform'],
                'token'           => $data['token'],
                'last_seen_at'    => now(),
            ]);
        });

        return response()->json(['data' => ['id' => $device->id]], $device->wasRecentlyCreated ? 201 : 200);
    }

    #[Endpoint('Remove a phone', 'Removes one of the signed-in person\'s own phones.')]
    #[UrlParam('id', 'integer', 'The id from registering.', required: true, example: 5)]
    #[Response(status: 204, description: 'Removed')]
    #[Response(status: 404, description: 'Not one of yours', content: '{"message": "Not found."}')]
    #[Response(status: 401, description: 'Unauthenticated', content: '{"message": "Unauthenticated."}')]
    public function destroy(Request $request, int $id): HttpResponse
    {
        // Allowed in a read-only company too: stopping alerts is not business data.
        $removed = UserDevice::query()->where('user_id', $request->user()->getKey())->whereKey($id)->delete();

        abort_if($removed === 0, 404);

        return response()->noContent();
    }
}
