<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

class CustomerController extends Controller
{
    /**
     * Create a new controller instance.
     * Use middleware to restrict access to authenticated users.
     */
    public function __construct()
    {
        // This middleware ensures only authenticated users can access these routes.
        $this->middleware('auth');
    }

    /**
     * Display a listing of all customers.
     *
     * @return \Illuminate\View\View
     */
    public function index()
    {
        // Check if the authenticated user is an 'admin' or 'staff'.
        // This is a simple role-based authorization check.
        if (Auth::user()->role !== 'admin' && Auth::user()->role !== 'staff') {
            abort(403, 'Unauthorized action.');
        }
        
        // Fetch all customers, ordered by name, and paginate them.
        $customers = Customer::orderBy('name')->paginate(10);
        
        // Return the view with the customers data.
        return view('customers.index', compact('customers'));
    }

    /**
     * Show the form for creating a new customer.
     *
     * @return \Illuminate\View\View
     */
    public function create()
    {
        // Check if the authenticated user is an 'admin' or 'staff'.
        if (Auth::user()->role !== 'admin' && Auth::user()->role !== 'staff') {
            abort(403, 'Unauthorized action.');
        }

        // Return the view for creating a new customer.
        return view('customers.create');
    }

    /**
     * Store a newly created customer in the database.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function store(Request $request)
    {
        // Check if the authenticated user is an 'admin' or 'staff'.
        if (Auth::user()->role !== 'admin' && Auth::user()->role !== 'staff') {
            abort(403, 'Unauthorized action.');
        }

        // Validate the incoming request data.
        // A FormRequest would be a cleaner approach for complex validation.
        $validatedData = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'nullable|email|unique:customers,email',
            'phone_number' => 'nullable|string|max:20|unique:customers,phone_number',
            'address' => 'nullable|string',
        ]);

        // Create a new Customer instance and fill it with the validated data.
        // The `user_id` is automatically set to the ID of the authenticated user.
        $customer = new Customer();
        $customer->name = $validatedData['name'];
        $customer->email = $validatedData['email'];
        $customer->phone_number = $validatedData['phone_number'];
        $customer->address = $validatedData['address'];
        $customer->user_id = Auth::id();
        $customer->save();

        // Redirect to the customers list with a success message.
        return redirect()->route('customers.index')->with('success', 'Customer created successfully!');
    }

    /**
     * Display the specified customer.
     *
     * @param  \App\Models\Customer  $customer
     * @return \Illuminate\View\View
     */
    public function show(Customer $customer)
    {
        // Check if the authenticated user is an 'admin' or 'staff'.
        // An 'admin' or 'staff' can view any customer.
        if (Auth::user()->role !== 'admin' && Auth::user()->role !== 'staff') {
            abort(403, 'Unauthorized action.');
        }
        
        // Return the view to show a specific customer.
        return view('customers.show', compact('customer'));
    }

    /**
     * Show the form for editing the specified customer.
     *
     * @param  \App\Models\Customer  $customer
     * @return \Illuminate\View\View
     */
    public function edit(Customer $customer)
    {
        // Check if the authenticated user is an 'admin' or 'staff'.
        if (Auth::user()->role !== 'admin' && Auth::user()->role !== 'staff') {
            abort(403, 'Unauthorized action.');
        }

        // Return the view for editing a specific customer.
        return view('customers.edit', compact('customer'));
    }

    /**
     * Update the specified customer in the database.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\Customer  $customer
     * @return \Illuminate\Http\RedirectResponse
     */
    public function update(Request $request, Customer $customer)
    {
        // Check if the authenticated user is an 'admin' or 'staff'.
        if (Auth::user()->role !== 'admin' && Auth::user()->role !== 'staff') {
            abort(403, 'Unauthorized action.');
        }

        // Validate the incoming request data, ignoring the current customer's email and phone_number
        // to allow for updates without changing these unique fields.
        $validatedData = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'nullable|email|unique:customers,email,' . $customer->id,
            'phone_number' => 'nullable|string|max:20|unique:customers,phone_number,' . $customer->id,
            'address' => 'nullable|string',
        ]);

        // Update the customer with the validated data.
        $customer->update($validatedData);

        // Redirect to the customer's detail page with a success message.
        return redirect()->route('customers.show', $customer)->with('success', 'Customer updated successfully!');
    }

    /**
     * Remove the specified customer from the database.
     *
     * @param  \App\Models\Customer  $customer
     * @return \Illuminate\Http\RedirectResponse
     */
    public function destroy(Customer $customer)
    {
        // Check if the authenticated user is an 'admin' or 'staff'.
        if (Auth::user()->role !== 'admin' && Auth::user()->role !== 'staff') {
            abort(403, 'Unauthorized action.');
        }

        // Delete the customer record.
        $customer->delete();

        // Redirect to the customers list with a success message.
        return redirect()->route('customers.index')->with('success', 'Customer deleted successfully!');
    }
}
