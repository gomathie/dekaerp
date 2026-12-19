<?php

namespace Systems365\Security\Http\Controllers\API\V1;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Knuckles\Scribe\Attributes\Authenticated;
use Knuckles\Scribe\Attributes\Endpoint;
use Knuckles\Scribe\Attributes\Group;
use Knuckles\Scribe\Attributes\Response;
use Knuckles\Scribe\Attributes\Subgroup;
use Systems365\Security\Models\User;
use Systems365\Security\Services\TenantRoleResolver;
use Systems365\Support\Models\Company;
use Systems365\Support\Services\AppCapabilities;
use Systems365\Support\Support\WebSession;

#[Group('Security API Management')]
#[Subgroup('Session', 'The signed-in person, their companies and what they may do in each')]
#[Authenticated]
class MeController extends Controller
{
    #[Endpoint('Current user', 'The signed-in person, the companies they are a member of, and per company what the app may show them: every flag is a boolean, false hides that area. Needs no X-Company-Id.')]
    #[Response(status: 200, description: 'Current user', content: '{"user":{"id":12,"name":"Ama Mensah","email":"ama@northstar.example","username":"ama","language":"en"},"companies":[{"id":7,"name":"Northstar Logistics","currency":"GHS","timezone":"UTC"}],"default_company_id":7,"capabilities":{"7":{"owner_home":true,"approvals":true,"push":false,"driver":false,"accounting":true,"payments":true,"expenses":true,"inventory":true,"transfers":true,"stock_count":false,"manufacturing":false,"quality_check":false,"procedures":false}}}')]
    #[Response(status: 401, description: 'Unauthenticated', content: '{"message": "Unauthenticated."}')]
    public function show(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        // Memberships only (user_allowed_companies, read once through the
        // resolver), never CompanyContext::allowedCompanies(): that list is
        // every company for a Super Admin, and the app is for a company's
        // own people. Staff still reach other companies with X-Company-Id.
        // Read past the scopes: AllowedCompanyScope would narrow the list to
        // the company forced by an X-Company-Id header sent here by mistake.
        $companies = Company::withoutGlobalScopes()
            ->whereNull('deleted_at')
            ->whereIn('id', app(TenantRoleResolver::class)->membershipIds($user))
            ->with(['currency' => fn ($query) => $query->withoutGlobalScopes()])
            ->orderBy('name')
            ->get();

        $companyIds = $companies->pluck('id')->map(fn ($id): int => (int) $id)->all();

        $defaultCompanyId = in_array((int) $user->default_company_id, $companyIds, true)
            ? (int) $user->default_company_id
            : ($companyIds[0] ?? null);

        $capabilities = [];

        // Some rules are a screen's own canAccess(), which asks the web guard.
        WebSession::during($user, function () use ($user, $companyIds, &$capabilities): void {
            foreach ($companyIds as $companyId) {
                $capabilities[(string) $companyId] = AppCapabilities::forCompany($user, $companyId);
            }
        });

        return response()->json([
            'user' => [
                'id'       => $user->id,
                'name'     => $user->name,
                'email'    => $user->email,
                'username' => $user->username,
                'language' => $user->language,
            ],
            'companies' => $companies->map(fn (Company $company): array => [
                'id'       => $company->id,
                'name'     => $company->name,
                'currency' => $company->currency?->code,
                // The time zone the server judges "overdue" in for this
                // company. Companies have no time zone of their own (no
                // column or setting, 2026-12-18), so it is the application's,
                // the one due dates are compared in; one place to change
                // when a per-company zone is added.
                'timezone' => (string) config('app.timezone'),
            ])->values()->all(),
            'default_company_id' => $defaultCompanyId,
            // An object even when empty, so the app always reads a map.
            'capabilities' => (object) $capabilities,
        ]);
    }
}
