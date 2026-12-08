<?php

namespace App\Http\Controllers\Construction;

use App\Http\Controllers\Controller;
use App\Http\Requests\QualityInspectionRequest;
use App\Models\QualityInspection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/** Quality checks on finished work (module 100). */
class InspectionController extends Controller
{
    public function store(QualityInspectionRequest $request): RedirectResponse
    {
        $inspection = new QualityInspection($request->validated());
        $inspection->company_id = $request->user()->company_id;
        $inspection->created_by = $request->user()->id;
        $inspection->save();

        $this->toast('Check recorded.');

        return back();
    }

    public function update(QualityInspectionRequest $request, QualityInspection $inspection): RedirectResponse
    {
        $inspection->fill($request->validated())->save();
        $this->toast('Check saved.');

        return back();
    }

    public function destroy(Request $request, QualityInspection $inspection): RedirectResponse
    {
        Gate::authorize('manageConstruction');
        $inspection->delete();
        $this->toast('Check removed.');

        return back();
    }
}
