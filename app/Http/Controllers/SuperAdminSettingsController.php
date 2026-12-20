<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

use App\Models\PaymentGatewaySetting;

class SuperAdminSettingsController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'super.admin']);
    }

    public function paymentSettings()
    {
        $gateways = ['razorpay', 'phonepe', 'paytm'];
        $settings = PaymentGatewaySetting::whereNull('company_id')
            ->whereIn('gateway_name', $gateways)
            ->get()
            ->keyBy('gateway_name');

        return view('super_admin.settings.payment', compact('gateways', 'settings'));
    }

    public function updatePaymentSettings(Request $request)
    {
        $data = $request->validate([
            'gateway' => 'required|in:razorpay,phonepe,paytm',
            'is_active' => 'boolean',
            'credentials' => 'required|array',
        ]);

        $setting = PaymentGatewaySetting::updateOrCreate(
            [
                'company_id' => null,
                'gateway_name' => $data['gateway']
            ],
            [
                'is_active' => $request->has('is_active'),
                'credentials' => $data['credentials'],
                'is_default' => $request->has('is_default')
            ]
        );

        if ($request->has('is_default')) {
            // Unset other defaults
            PaymentGatewaySetting::whereNull('company_id')
                ->where('id', '!=', $setting->id)
                ->update(['is_default' => false]);
        }

        return redirect()->back()->with('success', ucfirst($data['gateway']) . ' settings updated successfully.');
    }
}
