<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Company;
use App\Models\Division;
use App\Models\Rubric;
use App\Models\SubProgram;
use App\Models\SubRubric;
use Illuminate\Http\JsonResponse;

class CascadeController extends Controller
{
    public function divisions(int $directionId): JsonResponse
    {
        $items = Division::where('direction_id', $directionId)
            ->where('is_active', true)
            ->orderBy('code')
            ->get(['id', 'code', 'name', 'full_label'])
            ->map(fn ($item) => [
                'id' => $item->id,
                'code' => $item->code,
                'name' => $item->name,
                'full_label' => $item->full_label ?: trim(($item->code ? $item->code . ': ' : '') . $item->name),
            ]);

        return response()->json($items);
    }

    public function subPrograms(int $programId): JsonResponse
    {
        $items = SubProgram::where('program_id', $programId)
            ->where('is_active', true)
            ->orderBy('code')
            ->get(['id', 'code', 'name', 'full_label'])
            ->map(fn ($item) => [
                'id' => $item->id,
                'code' => $item->code,
                'name' => $item->name,
                'full_label' => $item->full_label ?: trim(($item->code ? $item->code . ': ' : '') . $item->name),
            ]);

        return response()->json($items);
    }

    public function activities(int $subProgramId): JsonResponse
    {
        $items = Activity::where('sub_program_id', $subProgramId)
            ->where('is_active', true)
            ->orderBy('code')
            ->get(['id', 'code', 'name', 'full_label'])
            ->map(fn ($item) => [
                'id' => $item->id,
                'code' => $item->code,
                'name' => $item->name,
                'full_label' => $item->full_label ?: trim(($item->code ? $item->code . ': ' : '') . $item->name),
            ]);

        return response()->json($items);
    }

    public function rubrics(int $budgetCategoryId): JsonResponse
    {
        $items = Rubric::where('budget_category_id', $budgetCategoryId)
            ->where('is_active', true)
            ->orderBy('code')
            ->get(['id', 'code', 'name', 'name_en', 'full_label', 'full_label_en'])
            ->map(function ($item) {
                $fallback = $item->full_label ?: trim(($item->code ? $item->code . ': ' : '') . $item->name);

                return [
                    'id' => $item->id,
                    'code' => $item->code,
                    'name' => $item->name,
                    'name_en' => $item->name_en,
                    'full_label' => $fallback,
                    'full_label_en' => $item->full_label_en ?: $fallback,
                ];
            });

        return response()->json($items);
    }

    public function subRubrics(int $rubricId): JsonResponse
    {
        $items = SubRubric::where('rubric_id', $rubricId)
            ->where('is_active', true)
            ->orderBy('code')
            ->get(['id', 'code', 'name', 'name_en', 'full_label', 'full_label_en'])
            ->map(function ($item) {
                $fallback = $item->full_label ?: trim(($item->code ? $item->code . ': ' : '') . $item->name);

                return [
                    'id' => $item->id,
                    'code' => $item->code,
                    'name' => $item->name,
                    'name_en' => $item->name_en,
                    'full_label' => $fallback,
                    'full_label_en' => $item->full_label_en ?: $fallback,
                ];
            });

        return response()->json($items);
    }

    public function companyDetails(int $companyId): JsonResponse
    {
        $company = Company::findOrFail($companyId);

        return response()->json([
            'id' => $company->id,
            'name' => $company->name,
            'phone' => $company->phone,
            'address' => $company->address,
            'status' => $company->status,
        ]);
    }
}
