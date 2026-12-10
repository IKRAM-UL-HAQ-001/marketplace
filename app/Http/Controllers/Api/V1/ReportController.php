<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Report;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ReportController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'productId' => ['nullable', 'integer', 'exists:products,id'],
            'reportedUserId' => ['nullable', 'integer', 'exists:users,id'],
            'reason' => ['required', 'string', 'max:120'],
            'details' => ['nullable', 'string', 'max:2000'],
        ]);

        if (empty($validated['productId']) && empty($validated['reportedUserId'])) {
            throw ValidationException::withMessages([
                'productId' => 'Select a listing or user to report.',
            ]);
        }

        if (isset($validated['reportedUserId']) &&
            (int) $validated['reportedUserId'] === (int) $request->user()->id) {
            throw ValidationException::withMessages([
                'reportedUserId' => 'You cannot report your own account.',
            ]);
        }

        [$report, $alreadyReported] = DB::transaction(function () use ($request, $validated): array {
            DB::table('users')
                ->where('id', $request->user()->id)
                ->lockForUpdate()
                ->first();

            $duplicate = Report::query()
                ->where('reporter_id', $request->user()->id)
                ->where('status', 'open')
                ->when(
                    isset($validated['productId']),
                    fn ($query) => $query->where('product_id', $validated['productId']),
                    fn ($query) => $query->whereNull('product_id'),
                )
                ->when(
                    isset($validated['reportedUserId']),
                    fn ($query) => $query->where('reported_user_id', $validated['reportedUserId']),
                    fn ($query) => $query->whereNull('reported_user_id'),
                )
                ->first();

            if ($duplicate) {
                return [$duplicate, true];
            }

            $report = Report::query()->create([
                'reporter_id' => $request->user()->id,
                'product_id' => $validated['productId'] ?? null,
                'reported_user_id' => $validated['reportedUserId'] ?? null,
                'reason' => $validated['reason'],
                'details' => $validated['details'] ?? null,
            ]);

            return [$report, false];
        });

        if ($alreadyReported) {
            return response()->json([
                'id' => (string) $report->id,
                'status' => $report->status,
                'alreadyReported' => true,
            ]);
        }

        return response()->json(['id' => (string) $report->id, 'status' => $report->status], 201);
    }
}
