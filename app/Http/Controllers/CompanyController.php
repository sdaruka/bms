<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Http\Requests\UpdateCompanyRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class CompanyController extends Controller
{
    /**
     * Switch the active company for the authenticated user.
     */
    public function switch(Request $request, Company $company)
    {
        $user = Auth::user();

        // Check if the company is active
        if (!$company->is_active) {
            return redirect()->back()->with('error', 'This company is suspended and cannot be selected.');
        }

        // Check if the user is a super admin OR belongs to this company
        $canSwitch = $user->is_super_admin || $user->companies()->where('companies.id', $company->id)->exists();

        if (!$canSwitch) {
            return redirect()->back()->with('error', 'Unauthorized to switch to this company.');
        }

        // Sync role from company_user pivot if available
        $pivot = $user->companies()->where('companies.id', $company->id)->first();
        $pivotRole = $pivot ? $pivot->pivot->role ?? null : null;
        $updateData = ['company_id' => $company->id];
        if ($pivotRole && in_array($pivotRole, ['admin', 'staff', 'customer', 'tailor', 'artisan'])) {
            $updateData['role'] = $pivotRole;
        }

        DB::transaction(function () use ($user, $updateData) {
            $user->update($updateData);
        });
        $request->session()->regenerate();

        return redirect()->back()->with('success', "Switched to company: {$company->name}");
    }

    public function edit()
    {
        $company = Auth::user()->company;

        if (!$company) {
            abort(403, 'No company assigned to your account.');
        }

        if (!$company->is_active) {
            abort(403, 'This company is suspended.');
        }

        // Ensure user has permission (e.g., is admin)
        if (Auth::user()->role !== 'admin') {
            abort(403, 'Unauthorized action.');
        }

        if (!$company || !$company->is_active) {
            abort(403, 'This company is suspended or no longer assigned to your account.');
        }

        // Fetch active staff for attendance management
        $staff = \App\Models\User::whereIn('role', ['staff', 'tailor', 'artisan'])
            ->where('is_active', true)
            ->where('company_id', $company->id)
            ->get();

        return view('company.edit', compact('company', 'staff'));
    }

    /**
     * Update the company details.
     */
    public function update(UpdateCompanyRequest $request)
    {
        $company = Auth::user()->company;

        // Ensure user has permission
        if (Auth::user()->role !== 'admin') {
            abort(403, 'Unauthorized action.');
        }

        $validated = $request->validated();
        $data = $request->only([
            'name', 'contact_person', 'address', 'phone', 'website', 'tax_id',
            'attendance_check_in', 'attendance_check_out', 'overtime_multiplier',
            'company_latitude', 'company_longitude', 'company_location_radius',
            'map_provider', 'google_maps_api_key'
        ]);

        if ($request->has('weekends') || $request->input('active_tab') === 'attendance') {
            $data['weekends'] = implode(',', $validated['weekends'] ?? []);
        }

        $oldLogo = $company->logo;
        $newLogo = null;
        if ($request->hasFile('logo')) {
            $image = $request->file('logo');
            $filename = Str::random(40) . '.' . $image->getClientOriginalExtension();
            $destinationPath = public_path('images/logos');
            
            if (!file_exists($destinationPath)) {
                File::makeDirectory($destinationPath, 0755, true);
            }
            
            $image->move($destinationPath, $filename);
            $newLogo = 'images/logos/' . $filename;
            $data['logo'] = $newLogo;
        }

        try {
            DB::transaction(function () use ($company, $data, $validated, $request) {
                $company->update($data);

                if ($request->filled('holiday_date') && $request->filled('holiday_name')) {
                    $company->holidays()->firstOrCreate(
                        ['date' => $validated['holiday_date']],
                        ['name' => $validated['holiday_name']]
                    );
                }

                if (array_key_exists('delete_holiday', $validated) && $validated['delete_holiday']) {
                    $company->holidays()->whereKey($validated['delete_holiday'])->delete();
                }

                foreach ($validated['staff'] ?? [] as $userId => $settings) {
                    $user = \App\Models\User::query()
                        ->where('company_id', $company->id)
                        ->whereIn('role', ['staff', 'tailor', 'artisan'])
                        ->where('is_active', true)
                        ->find($userId);

                    if (!$user) {
                        continue;
                    }

                    $user->update([
                        'attendance_check_in' => $settings['check_in'] ?? null,
                        'attendance_check_out' => $settings['check_out'] ?? null,
                        'weekends' => array_key_exists('weekends', $settings)
                            ? implode(',', $settings['weekends'] ?? [])
                            : null,
                    ]);
                }
            });
        } catch (\Throwable $exception) {
            if ($newLogo && File::exists(public_path($newLogo))) {
                File::delete(public_path($newLogo));
            }

            throw $exception;
        }

        if ($newLogo && $oldLogo && $oldLogo !== $newLogo && File::exists(public_path($oldLogo))) {
            File::delete(public_path($oldLogo));
        }

        return redirect()->route('company.edit', ['tab' => $request->active_tab])->with('success', 'Settings updated successfully.');
    }
}
