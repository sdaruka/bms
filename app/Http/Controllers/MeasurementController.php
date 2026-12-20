<?php

namespace App\Http\Controllers;

use App\Models\Measurement;
use Illuminate\Http\Request;

class MeasurementController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $user = auth()->user();
        if ($user->role !== 'admin' && $user->role !== 'staff' && !$user->is_super_admin) {
            abort(403, 'Only admin or staff can view measurements.');
        }

        $measurements = Measurement::where('company_id', $user->company_id)->orderBy('name')->get();
        return view('measurements.index', compact('measurements'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        $user = auth()->user();
        if ($user->role !== 'admin') {
            abort(403, 'Only admin can create measurements.');
        }

        return view('measurements.create');
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        $user = auth()->user();
        if ($user->role !== 'admin') {
            abort(403, 'Only admin can create measurements.');
        }

        $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:measurements,name,NULL,id,company_id,' . $user->company_id],
        ]);

        Measurement::create(array_merge($request->all(), ['company_id' => $user->company_id]));

        return redirect()->route('measurements.index')
            ->with('success', 'Measurement created successfully.');
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  \App\Models\Measurement  $measurement
     * @return \Illuminate\Http\Response
     */
    public function edit(Measurement $measurement)
    {
        $user = auth()->user();
        if ($user->role !== 'admin') {
            abort(403, 'Only admin can edit measurements.');
        }
        if (!$user->is_super_admin && $measurement->company_id !== $user->company_id) {
            abort(403, 'You do not belong to this measurement\'s company.');
        }

        return view('measurements.edit', compact('measurement'));
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\Measurement  $measurement
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, Measurement $measurement)
    {
        $user = auth()->user();
        if ($user->role !== 'admin') {
            abort(403, 'Only admin can update measurements.');
        }
        if (!$user->is_super_admin && $measurement->company_id !== $user->company_id) {
            abort(403, 'You do not belong to this measurement\'s company.');
        }

        $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:measurements,name,' . $measurement->id . ',id,company_id,' . $user->company_id],
        ]);

        $measurement->update($request->all());

        return redirect()->route('measurements.index')
            ->with('success', 'Measurement updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Models\Measurement  $measurement
     * @return \Illuminate\Http\Response
     */
    public function destroy(Measurement $measurement)
    {
        $user = auth()->user();
        if ($user->role !== 'admin') {
            abort(403, 'Only admin can delete measurements.');
        }
        if (!$user->is_super_admin && $measurement->company_id !== $user->company_id) {
            abort(403, 'You do not belong to this measurement\'s company.');
        }

        if ($measurement->products()->exists()) {
            return redirect()->route('measurements.index')
                ->with('error', 'Cannot delete this measurement as it is associated with one or more products.');
        }
        $measurement->delete();
        return redirect()->route('measurements.index')
            ->with('success', 'Measurement deleted successfully.');
    }
}
