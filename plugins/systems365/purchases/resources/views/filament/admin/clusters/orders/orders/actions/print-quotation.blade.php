{{-- The shared document layout, with the company logo (user, 2026-12-03). Every caller passes one order. --}}
@include('support::pdfs.document', ['document' => \Systems365\Purchase\Support\PurchaseDocument::order(collect($records)->first(), requestForQuotation: true)])
