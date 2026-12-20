<?php

namespace App\Http\Controllers;

use App\Models\Company;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CompanyController extends Controller
{
    /**
     * Switch the active company for the authenticated user.
     */
    public function switch(Company $company)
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

        $user->update($updateData);

        return redirect()->back()->with('success', "Switched to company: {$company->name}");
    }

    public function edit()
    {
        $company = Auth::user()->company;

        if (!$company) {
            abort(403, 'No company assigned to your account.');
        }

        // Ensure user has permission (e.g., is admin)
        if (Auth::user()->role !== 'admin') {
            abort(403, 'Unauthorized action.');
        }

        // Fetch active staff for attendance management
        $staff = \App\Models\User::whereIn('role', ['staff', 'tailor', 'artisan'])
            ->where('is_active', true)
            ->get();

        return view('company.edit', compact('company', 'staff'));
    }

    /**
     * Update the company details.
     */
    public function update(Request $request)
    {
        $company = Auth::user()->company;

        // Ensure user has permission
        if (Auth::user()->role !== 'admin') {
            abort(403, 'Unauthorized action.');
        }

        $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'contact_person' => 'nullable|string|max:255',
            'address' => 'nullable|string|max:500',
            'phone' => 'nullable|string|max:20',
            'website' => 'nullable|url|max:255',
            'tax_id' => 'nullable|string|max:100',
            'logo' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
            'attendance_check_in' => 'nullable',
            'attendance_check_out' => 'nullable',
            'weekends' => 'nullable|array',
            'overtime_multiplier' => 'nullable|numeric|min:1|max:5',
            'company_latitude' => 'nullable|numeric|between:-90,90',
            'company_longitude' => 'nullable|numeric|between:-180,180',
            'company_location_radius' => 'nullable|integer|min:10|max:5000',
            'map_provider' => 'nullable|in:openstreetmap,google',
            'google_maps_api_key' => 'nullable|string',
            'holiday_date' => 'nullable|date',
            'holiday_name' => 'nullable|string|max:255',
        ]);

        $data = $request->only([
            'name', 'contact_person', 'address', 'phone', 'website', 'tax_id',
            'attendance_check_in', 'attendance_check_out', 'overtime_multiplier',
            'company_latitude', 'company_longitude', 'company_location_radius',
            'map_provider', 'google_maps_api_key'
        ]);

        if ($request->has('weekends')) {
            $data['weekends'] = implode(',', $request->weekends);
        } else {
            $data['weekends'] = '';
        }

        if ($request->hasFile('logo')) {
            $image = $request->file('logo');
            $filename = time() . '.' . $image->getClientOriginalExtension();
            $destinationPath = public_path('images/logos');
            
            if (!file_exists($destinationPath)) {
                mkdir($destinationPath, 0777, true);
            }
            
            $image->move($destinationPath, $filename);
            $data['logo'] = 'images/logos/' . $filename;
        }

        $company->update($data);

        // Handle Holiday Addition
        if ($request->filled('holiday_date') && $request->filled('holiday_name')) {
            $company->holidays()->create([
                'date' => $request->holiday_date,
                'name' => $request->holiday_name,
                'company_id' => $company->id
            ]);
        }

        // Handle Holiday Deletion
        if ($request->has('delete_holiday')) {
            $company->holidays()->where('id', $request->delete_holiday)->delete();
        }

        // Handle Staff-Specific Settings
        if ($request->has('staff')) {
            foreach ($request->staff as $userId => $settings) {
                $user = \App\Models\User::find($userId);
                if ($user && $user->company_id == $company->id) {
                    $updateData = [
                        'attendance_check_in' => $settings['check_in'] ?? null,
                        'attendance_check_out' => $settings['check_out'] ?? null,
                    ];

                    if (isset($settings['weekends'])) {
                        $updateData['weekends'] = implode(',', $settings['weekends']);
                    } else {
                        // If the checkbox set exists but is empty, we might want to clear it
                        // but let's assume if it's not in the request, it wasn't modified or 
                        // we should clear it if the user unchecked everything.
                        $updateData['weekends'] = null; 
                    }

                    $user->update($updateData);
                }
            }
        }

        return redirect()->route('company.edit', ['tab' => $request->active_tab])->with('success', 'Settings updated successfully.');
    }
}
