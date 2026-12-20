<?php

namespace Systems365\Procedure\Http\Controllers\API\V1;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Knuckles\Scribe\Attributes\Authenticated;
use Knuckles\Scribe\Attributes\Endpoint;
use Knuckles\Scribe\Attributes\Group;
use Knuckles\Scribe\Attributes\QueryParam;
use Knuckles\Scribe\Attributes\Response;
use Knuckles\Scribe\Attributes\Subgroup;
use Knuckles\Scribe\Attributes\UrlParam;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Systems365\Procedure\Models\Attachment;
use Systems365\Procedure\Models\Folder;
use Systems365\Procedure\Models\Procedure;
use Systems365\Procedure\Models\Version;
use Systems365\Procedure\Services\ProcedureFiles;
use Systems365\Procedure\Services\ProcedureSearch;
use Systems365\Procedure\Support\ProcedureDocument;
use Systems365\Procedure\Support\ProcedureHtml;
use Systems365\Procedure\Support\ProceduresAccess;
use Systems365\Security\Models\User;

/**
 * Published procedures for the mobile app (2026-12-19). Read only, and
 * always the published version: an editor sees on the phone what readers
 * see, never a draft. The company is the one of X-Company-Id, filtered
 * explicitly past the scopes as ProcedureSearch does.
 */
#[Group('Procedures API Management')]
#[Subgroup('Procedures', 'Read the company\'s published procedures')]
#[Authenticated]
class ProcedureController
{
    /** The list is one answer, not pages: the app keeps it for offline use. */
    public const MAX_ROWS = 500;

    public const LINK_MINUTES = 10;

    #[Endpoint('List procedures', 'Published procedures of the company named by X-Company-Id. Without a search: by title, at most 500. With one: best match first, at most 50, by title, steps, tags and products.')]
    #[QueryParam('filter[search]', 'string', 'Words to look for, at most 100 characters.', required: false, example: 'hilux 2018')]
    #[Response(status: 200, description: 'Procedures', content: '{"data":[{"id":14,"title":"Install a tracker in a Toyota Hilux","folder":"Toyota","version":3,"published_at":"2026-12-19T09:30:00+00:00"}]}')]
    #[Response(status: 403, description: 'May not read procedures', content: '{"message": "This action is unauthorized."}')]
    #[Response(status: 401, description: 'Unauthenticated', content: '{"message": "Unauthenticated."}')]
    public function index(Request $request): JsonResponse
    {
        $companyId = $this->readableCompany($request);

        $search = trim((string) ($request->validate([
            'filter'        => ['sometimes', 'array'],
            'filter.search' => ['nullable', 'string', 'max:'.ProcedureSearch::MAX_LENGTH],
        ])['filter']['search'] ?? ''));

        $procedures = $search !== ''
            ? ProcedureSearch::search($companyId, $search)
            : Procedure::withoutGlobalScopes()
                ->published()
                ->where('company_id', $companyId)
                ->orderBy('id')
                ->limit(self::MAX_ROWS)
                ->get(['id', 'folder_id', 'company_id', 'state']);

        $versions = Version::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->whereIn('procedure_id', $procedures->modelKeys())
            ->selectRaw("distinct on (procedure_id) procedure_id, number, published_at, snapshot->>'title' as shown_title")
            ->orderBy('procedure_id')
            ->orderByDesc('number')
            ->get()
            ->keyBy('procedure_id');

        $folders = Folder::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->whereIn('id', $procedures->pluck('folder_id')->filter()->unique())
            ->pluck('name', 'id');

        $rows = $procedures
            ->filter(fn (Procedure $procedure): bool => $versions->has($procedure->getKey()))
            ->map(fn (Procedure $procedure): array => [
                'id'           => (int) $procedure->getKey(),
                'title'        => (string) $versions[$procedure->getKey()]->shown_title,
                'folder'       => $folders[$procedure->folder_id] ?? null,
                'version'      => (int) $versions[$procedure->getKey()]->number,
                'published_at' => $versions[$procedure->getKey()]->published_at?->toIso8601String(),
            ]);

        return response()->json([
            'data' => ($search === '' ? $rows->sortBy('title', SORT_NATURAL | SORT_FLAG_CASE) : $rows)->values()->all(),
        ]);
    }

    #[Endpoint('Read a procedure', 'The published version. `body_html` is built by the server from plain text, with the step photos inside it as small JPEGs. An attachment `url` works for ten minutes without a token: ask for the procedure again to open a file, never store the link.')]
    #[UrlParam('id', 'integer', 'The procedure id.', required: true, example: 14)]
    #[Response(status: 200, description: 'Procedure', content: '{"data":{"id":14,"title":"Install a tracker in a Toyota Hilux","folder":"Toyota","version":3,"published_at":"2026-12-19T09:30:00+00:00","body_html":"<h2>1. Open the glovebox</h2><ul><li>Two clips at the back.</li></ul>","attachments":[{"name":"wiring.pdf","size":48213,"url":"https://example.com/admin/api/v1/procedures/attachments/8?expires=1797662400&reader=5&signature=..."}]}}')]
    #[Response(status: 403, description: 'May not read procedures', content: '{"message": "This action is unauthorized."}')]
    #[Response(status: 404, description: 'Not published, or not in this company', content: '{"message": "Not found."}')]
    #[Response(status: 401, description: 'Unauthenticated', content: '{"message": "Unauthenticated."}')]
    public function show(Request $request, int $id): JsonResponse
    {
        $companyId = $this->readableCompany($request);

        $procedure = Procedure::withoutGlobalScopes()
            ->published()
            ->where('company_id', $companyId)
            ->whereKey($id)
            ->first();
        $version = $procedure?->currentVersion();

        abort_unless($version instanceof Version, 404);

        $document = ProcedureDocument::fromVersion($version, $procedure);
        $user = $request->user();

        return response()->json(['data' => [
            'id'           => (int) $procedure->getKey(),
            'title'        => $document['title'],
            'folder'       => Folder::withoutGlobalScopes()->where('company_id', $companyId)->whereKey($procedure->folder_id)->value('name'),
            'version'      => (int) $version->number,
            'published_at' => $version->published_at?->toIso8601String(),
            'body_html'    => ProcedureHtml::body($document, $companyId, $user->language ?: null),
            'attachments'  => Attachment::withoutGlobalScopes()
                ->where('procedure_id', $procedure->getKey())
                ->where('company_id', $companyId)
                ->whereIn('id', ProcedureFiles::publishedAttachmentIds($procedure))
                ->orderBy('id')
                ->get()
                ->map(fn (Attachment $attachment): array => [
                    'name' => ProcedureFiles::downloadName($attachment),
                    'size' => (int) $attachment->size,
                    'url'  => URL::temporarySignedRoute('admin.api.v1.procedures.attachment', now()->addMinutes(self::LINK_MINUTES), [
                        'attachment' => $attachment->getKey(),
                        'reader'     => $user->getKey(),
                    ]),
                ])
                ->all(),
        ]])->header('Cache-Control', 'no-store, private');
    }

    /**
     * Opened by the phone's browser, which sends no token: the signature says
     * who asked. That person is judged again now, so a link stops working
     * when they lose access or the file is replaced, and every refusal is one
     * 404, as on the web's download route.
     */
    public function attachment(Request $request, int $attachment): StreamedResponse
    {
        abort_unless($request->hasValidSignature(), 404);

        $reader = User::withoutGlobalScopes()->whereNull('deleted_at')->whereKey((int) $request->query('reader'))->first();
        $record = Attachment::withoutGlobalScopes()->whereKey($attachment)->first();

        abort_unless($reader instanceof User && $record instanceof Attachment, 404);
        abort_unless(ProcedureFiles::mayDownload($reader, $record), 404);

        return ProcedureFiles::downloadResponse($record);
    }

    private function readableCompany(Request $request): int
    {
        $companyId = (int) current_company_id();

        abort_unless(ProceduresAccess::mayRead($request->user(), $companyId), 403, __('This action is unauthorized.'));

        return $companyId;
    }
}
