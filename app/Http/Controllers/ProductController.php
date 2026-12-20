<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Measurement;
use App\Models\Design;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage; // Make sure this is imported
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File; // Import the File facade

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $user = auth()->user();
        if ($user->role !== 'admin' && $user->role !== 'staff' && !$user->is_super_admin) {
            abort(403, 'Only admin or staff can view products.');
        }

        $companyId = $user->company_id;
        $query = Product::where('company_id', $companyId)->with('rates', 'measurements', 'designs');
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }
        $products = $query->paginate(10);
        return view('products.index', compact('products'));
    }

    public function create()
    {
        $user = auth()->user();
        if ($user->role !== 'admin') {
            abort(403, 'Only admin can create products.');
        }

        $order = config('measurements');
        $measurements = Measurement::where('company_id', $user->company_id)
            ->whereIn('name', $order)
            ->orderByRaw('FIELD(name, "' . implode('","', $order) . '")')
            ->get(['id', 'name']);
        return view('products.create', compact('measurements'));
    }

    public function store(Request $request)
    {
        $user = auth()->user();
        if ($user->role !== 'admin') {
            abort(403, 'Only admin can create products.');
        }

        try {
            $validated = $request->validate([
                'name' => 'required|string|max:255|unique:products,name,NULL,id,company_id,' . $user->company_id,
                'description' => 'nullable|string',
                'measurement_ids' => 'nullable|array',
                'measurement_ids.*' => ['exists:measurements,id', function ($attribute, $value, $fail) use ($user) {
                    $measurement = Measurement::find($value);
                    if (!$measurement || $measurement->company_id !== $user->company_id) {
                        $fail('The selected measurement must belong to your company.');
                    }
                }],
                'rate' => 'required|numeric|min:0',
                'effective_date' => 'nullable|date',
                'images.*' => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'message' => 'Validation failed',
                    'errors' => $e->errors()
                ], 422);
            }
            throw $e;
        }

        DB::beginTransaction();
        try {
            $product = Product::create([
                'name' => $validated['name'],
                'description' => $validated['description'] ?? '',
            ]);
            $product->measurements()->sync($validated['measurement_ids'] ?? []);
            $product->rates()->create([
                'rate' => $validated['rate'],
                'effective_date' => $validated['effective_date'] ?? now(),
            ]);

            $designs = [];
            if ($request->hasFile('images')) {
                foreach ($request->file('images') as $image) {
                    // --- MODIFIED: Use hardcoded path for server, fallback for local ---
                    $relativePath = 'images/designs';
                    $filename = uniqid() . '.' . $image->getClientOriginalExtension();

                    // Determine the full physical destination path
                    $serverPath = base_path('../public_html/btms/' . $relativePath);
                    if (is_dir(base_path('../public_html'))) {
                        $destinationPath = $serverPath;
                    } else {
                        // Fallback for local development
                        $destinationPath = public_path($relativePath);
                    }

                    // Ensure the directory exists & move the file
                    File::ensureDirectoryExists($destinationPath);
                    $image->move($destinationPath, $filename);

                    // The path for the database should always be the same relative structure
                    $databasePath = $relativePath . '/' . $filename;

                    $design = Design::create([
                        'product_id' => $product->id,
                        'design_title' => 'Default',
                        'design_image' => $databasePath, // Save the relative path
                    ]);
                    $designs[] = [
                        'id' => $design->id,
                        'design_title' => $design->design_title,
                        'image_url' => asset($databasePath),
                    ];
                }
            }

            DB::commit();

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'id' => $product->id,
                    'name' => $product->name,
                    'rate' => $validated['rate'],
                    'designs' => $designs,
                    'measurements' => $product->measurements->map(fn($m) => ['id' => $m->id, 'name' => $m->name]),
                ]);
            }

            return redirect()->route('products.index')->with('status', 'Product created successfully.');
        } catch (\Throwable $e) {
            DB::rollBack();
            report($e); // It's good practice to log the actual error
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['message' => 'Failed to create product', 'error' => $e->getMessage()], 500);
            }
            return redirect()->route('products.index')->with('error', 'Something went wrong: ' . $e->getMessage());
        }
    }

    public function show(Product $product)
    {
        $product->load('rates', 'measurements', 'designs');
        return view('products.show', compact('product'));
    }

    public function edit(Product $product)
    {
        $product->load('rates', 'measurements', 'designs');
        $order = config('measurements');
        $measurements = Measurement::whereIn('name', $order)
            ->orderByRaw('FIELD(name, "' . implode('","', $order) . '")')
            ->get();
        return view('products.edit', compact('product', 'measurements'));
    }

    public function update(Request $request, Product $product)
    {
        $user = auth()->user();
        if ($user->role !== 'admin') {
            abort(403, 'Only admin can update products.');
        }
        if (!$user->is_super_admin && $product->company_id !== $user->company_id) {
            abort(403, 'You do not belong to this product\'s company.');
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:products,name,' . $product->id . ',id,company_id,' . $user->company_id,
            'description' => 'nullable|string',
            'measurement_ids' => 'nullable|array',
            'rate' => 'nullable|numeric|min:0',
            'effective_date' => 'nullable|date',
            'images.*' => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
        ]);

        DB::beginTransaction();
        try {
            $product->update([
                'name' => $validated['name'],
                'description' => $validated['description'] ?? null,
            ]);
            $product->measurements()->sync($validated['measurement_ids'] ?? []);

            if (!empty($validated['rate'])) {
                $product->rates()->create([
                    'rate' => $validated['rate'],
                    'effective_date' => $validated['effective_date'] ?? now(),
                ]);
            }

            if ($request->hasFile('images')) {
                foreach ($request->file('images') as $image) {
                    // --- MODIFIED: Use hardcoded path for server, fallback for local ---
                    $relativePath = 'images/designs';
                    $filename = uniqid() . '.' . $image->getClientOriginalExtension();

                    // Determine the full physical destination path
                    $serverPath = base_path('../public_html/btms/' . $relativePath);
                    if (is_dir(base_path('../public_html'))) {
                        $destinationPath = $serverPath;
                    } else {
                        // Fallback for local development
                        $destinationPath = public_path($relativePath);
                    }

                    // Ensure the directory exists & move the file
                    File::ensureDirectoryExists($destinationPath);
                    $image->move($destinationPath, $filename);

                    // The path for the database should always be the same relative structure
                    $databasePath = $relativePath . '/' . $filename;

                    Design::create([
                        'product_id' => $product->id,
                        'design_title' => 'Default',
                        'design_image' => $databasePath,
                    ]);
                }
            }
            DB::commit();
            return redirect()->route('products.index')->with('status', 'Product updated successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            report($e);
            return redirect()->route('products.index')->with('error', 'Product update failed: ' . $e->getMessage());
        }
    }

    public function deleteDesigns(Request $request, Product $product)
    {
        $validated = $request->validate([
            'design_ids' => 'required|array',
            'design_ids.*' => 'exists:designs,id'
        ]);

        DB::beginTransaction();
        try {
            $designs = Design::whereIn('id', $validated['design_ids'])
                             ->where('product_id', $product->id)
                             ->get();

            foreach ($designs as $design) {
                // Determine the full physical destination path
                $serverPath = base_path('../public_html/btms/' . $design->design_image);
                if (is_dir(base_path('../public_html'))) {
                    $destinationPath = $serverPath;
                } else {
                    $destinationPath = public_path($design->design_image);
                }

                if (File::exists($destinationPath)) {
                    File::delete($destinationPath);
                }

                $design->delete();
            }

            DB::commit();
            return redirect()->route('products.edit', $product)->with('status', 'Selected designs deleted successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            report($e);
            return redirect()->route('products.edit', $product)->with('error', 'Failed to delete designs: ' . $e->getMessage());
        }
    }

     public function destroy(Product $product)
    {
        $user = auth()->user();
        if ($user->role !== 'admin') {
            return redirect()->route('products.index')->with('error', 'Unauthorized action.');
        }
        if (!$user->is_super_admin && $product->company_id !== $user->company_id) {
            abort(403, 'You do not belong to this product\'s company.');
        }

        DB::beginTransaction();

        try {

            // The 'deleting' event on the Product model will handle designs.
            // Manually detach measurements and delete rates.
            $product->measurements()->detach();
            $product->rates()->delete();
            
            // Attempt to delete the product
            $product->delete();

            DB::commit();

            return redirect()
                ->route('products.index')
                ->with('status', 'Product deleted successfully.');

        } catch (QueryException $e) {
            DB::rollBack();

            // Check if the error is a foreign key constraint violation
            if ($e->getCode() === '23000') {
                return redirect()
                    ->route('products.index')
                    ->with('error', 'This product cannot be deleted because it is part of an existing order.');
            }
            
            // For any other database error, show a generic message
            report($e); // Log the detailed error
            return redirect()
                ->route('products.index')
                ->with('error', 'Product deletion failed due to a database error.');

        } catch (\Exception $e) {
            DB::rollBack();
            report($e); // Log the detailed error
            return redirect()
                ->route('products.index')
                ->with('error', 'Product deletion failed: ' . $e->getMessage());
        }
    }
}
