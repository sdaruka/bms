<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Models\Design;
use App\Models\Measurement;
use App\Models\AiMeasurementAnalysis;
use App\Models\OrderItem;
use App\Models\Rate;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use App\Models\Notification; // Ensure this is imported
use App\Models\CustomerGroup; // Import CustomerGroup model
use Illuminate\Support\Facades\File; // Import File facade
use App\Events\NewNotification;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Log; // <-- ADD THIS FOR DEBUGGING
use App\Services\NotificationService; // <-- ADD THIS FOR FCM NOTIFICATIONS
use App\Services\WhatsAppService; // <-- ADD THIS FOR WHATSAPP NOTIFICATIONS

class OrderController extends Controller
{
    protected NotificationService $notificationService;
    protected WhatsAppService $whatsappService;

    public function __construct(NotificationService $notificationService, WhatsAppService $whatsappService)
    {
        $this->notificationService = $notificationService;
        $this->whatsappService = $whatsappService;

        $this->middleware(function ($request, $next) {
            $user = auth()->user();
            if (!$user) {
                abort(401, 'Unauthenticated.');
            }
            // All order routes require active company context
            if (!$user->is_super_admin && !$user->company_id) {
                abort(403, 'No active company assigned.');
            }
            return $next($request);
        });
    }

    // List all orders
    public function index(Request $request)
    {
        $user = auth()->user();
        $companyId = $user->company_id;

        $query = Order::with([
            'user:id,name,phone,email', 
            'artisan:id,name', 
            'items.product:id,name'
        ])->whereHas('user')
            ->where('company_id', $companyId);

        // Search overrides all other filters
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('order_number', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($q2) use ($search) {
                        $q2->where('name', 'like', "%{$search}%")
                           ->orWhere('phone', 'like', "%{$search}%");
                    });
            });
        } else {
            // Apply filters only if NOT searching
            
            // Status Filter
            if ($request->filled('status')) {
                if ($request->status !== 'All') {
                     $query->where('status', $request->status);
                } else {
                    // "All" selected in dropdown - typically user wants to see everything?
                    // Or "All Active"? 
                    // Based on "Default selected All" and "Load page -> Delivered order also should hidden",
                    // let's make "All" default to hiding Cancelled/Delivered, 
                    // OR we can make a specific "Active" filter. 
                    // Let's stick to the request: "Load page -> Delivered order also should hidden".
                    // So if status is NOT present, we hide them.
                    
                    // If user explicitly selects "All", maybe they want EVERYTHING?
                    // Let's assume passed 'status' of 'All' means EVERYTHING (no filter).
                }
            } else {
                // Default behavior (No filter selected): Hide terminal/review statuses
                if (auth()->user()->role === 'customer') {
                    // Customers see their own Pending Approval/Rejected by default
                    $query->whereNotIn('status', ['Cancelled', 'Delivered']);
                } else {
                    $query->whereNotIn('status', ['Cancelled', 'Delivered', 'Pending Approval', 'Rejected']);
                }
            }
        }
        
        // Role-based scoping (keep existing logic but condensed)
        if (auth()->user()->role == "tailor") {
            $query->where(function ($q) {
                $q->where('assignedto', auth()->id())
                  ->orWhere('tailor_id', auth()->id());
            });
        } elseif (auth()->user()->role == "artisan") {
            $query->where('assignedto', auth()->user()->id);
        } elseif (auth()->user()->role === 'customer') {
            $query->where('user_id', auth()->id());
        }

        if ($request->filled('search_date')) {
            $query->whereDate('delivery_date', $request->search_date);
        }

        $orders = $query->latest()->paginate(9)->appends($request->query());

        // Fetch tailors for dropdown/assignment - optimize query with specific fields
        if (auth()->user()->role === 'admin' || auth()->user()->role === 'staff') {
            $tailors = User::select('id', 'name', 'role')->whereIn('role', ['tailor', 'artisan'])->get();
        } elseif (auth()->user()->role === 'tailor') {
            $tailors = User::select('id', 'name', 'role')->where('role', 'artisan')->get();
        } else {
            $tailors = collect();
        }

        if ($request->ajax()) {
            return response()->json([
                'data' => $orders->items(),
                'next_page_url' => $orders->nextPageUrl(),
                'has_more_pages' => $orders->hasMorePages(),
                'current_page' => $orders->currentPage(),
                'last_page' => $orders->lastPage(),
                'pagination' => (string) $orders->links('pagination::bootstrap-5')
            ]);
        }

        return view('orders.index', compact('orders', 'tailors'));
    }


    // Show form to create a new order
    public function create()
    {
        $customers = User::where('role', 'customer')->orderBy('name')->get();
        $products   = Product::with('designs', 'measurements', 'rates')->get();

        $lastInvoice = Order::max('order_number');
        $invoiceNumber = $lastInvoice ? $lastInvoice + 1 : 1;

        $productOrder = config('measurements');
        $measurements = Measurement::whereIn('name', $productOrder)
            ->orderByRaw('FIELD(name, "' . implode('","', $productOrder) . '")')
            ->get();

        $productsJson = $products->map(function ($p) use ($productOrder) {
            return [
                'id' => $p->id,
                'name' => $p->name,
                'designs' => $p->designs->map(function ($d) {
                    return [
                        'id' => $d->id,
                        'design_title' => trim($d->design_title),
                        'image_url' => asset($d->design_image),
                    ];
                }),
                'measurements' => $p->measurements->sortBy(function ($m) use ($productOrder) {
                    $pos = array_search($m->name, $productOrder);
                    return $pos === false ? 999 : $pos;
                })->map(fn ($m) => [
                    'id' => $m->id,
                    'name' => $m->name,
                ])->values(),
                'current_rate' => optional($p->rates->sortByDesc('effective_date')->first())->rate,
            ];
        });

        // Fetch customer groups
        $customerGroups = CustomerGroup::all();

        // Fetch tailors/artisans for offline caching
        $tailors = User::whereIn('role', ['tailor', 'artisan'])->get();

        return view('orders.create', compact(
            'customers',
            'products',
            'productsJson',
            'measurements',
            'invoiceNumber',
            'customerGroups',
            'tailors'
        ));
    }



    // Store new order with transaction
    public function loadPreviousMeasurements(User $user)
    {
        $viewer = auth()->user();
        if (!$viewer->is_super_admin && $viewer->company_id !== $user->company_id) {
            abort(403, 'You can only view measurements for users in your company.');
        }

        // // $latestItems = OrderItem::with('measurements')
        // //     ->whereHas('order', fn ($q) => $q->where('user_id', $user->id))
        // //     ->orderBy('created_at', 'desc')
        // //     ->get()
        // //     ->groupBy('product_id');
        // $latestOrderItemsSubquery = DB::table('order_items')
        //     ->select('product_id', DB::raw('MAX(order_items.created_at) as last_created_at'))
        //     ->join('orders', 'order_items.order_id', '=', 'orders.id')
        //     ->where('orders.user_id', $user->id)
        //     ->groupBy('product_id');

        // // We then join this result back to the order_items table to get the full
        // // details of ONLY those latest items, avoiding fetching all historical data.
        // $latestItems = OrderItem::with('measurements')
        //     ->joinSub($latestOrderItemsSubquery, 'latest_items', function ($join) {
        //         $join->on('order_items.product_id', '=', 'latest_items.product_id')
        //              ->on('order_items.created_at', '=', 'latest_items.last_created_at');
        //     })
        //     ->get();

        // // Finally, we structure the data into a clean format for easy use in JavaScript.
        // // The format will be: { productId: { measurementId: value, ... } }
        // $measurementsByProduct = [];
        // foreach ($latestItems as $item) {
        //     if ($item->measurements->isNotEmpty()) {
        //         $measurementsByProduct[$item->product_id] = $item->measurements->pluck('value', 'measurement_id');
        //     }
        // }

        // return response()->json($latestItems);
        $latestItems = OrderItem::with('measurements')
        ->whereHas('order', fn ($q) => $q->where('user_id', $user->id))
        ->orderBy('created_at', 'desc')
        ->get()
        ->groupBy('product_id'); // <-- This line is essential.

    return response()->json($latestItems);
    }

    /**
     * Return ALL historical order items with measurements for a customer,
     * ordered newest-first, for the measurement picker modal.
     */
    public function getAllPreviousMeasurements(User $user)
    {
        $viewer = auth()->user();
        if (!$viewer->is_super_admin && $viewer->company_id !== $user->company_id) {
            abort(403, 'You can only view measurements for users in your company.');
        }

        $items = OrderItem::with(['measurements', 'product', 'order'])
            ->whereHas('order', fn($q) => $q->where('user_id', $user->id))
            ->whereHas('measurements') // only items that actually have measurements
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(function ($item) {
                return [
                    'order_item_id' => $item->id,
                    'product_name'  => optional($item->product)->name ?? 'Unknown',
                    'order_date'    => optional($item->order)->order_date
                                        ?? optional($item->order)->created_at?->toDateString()
                                        ?? '',
                    'order_number'  => optional($item->order)->order_number ?? '',
                    'measurements'  => $item->measurements->map(fn($m) => [
                        'id'    => $m->id,
                        'name'  => $m->name,
                        'value' => $m->pivot->value ?? '',
                    ])->values()->toArray(),
                ];
            })
            ->values();

        return response()->json($items);
    }

    public function store(Request $request)
    {
        $user = auth()->user();
        // Only staff/admin can create orders via this endpoint (customers use customerStore)
        if (!in_array($user->role, ['admin', 'staff'], true) && !$user->is_super_admin) {
            abort(403, 'Only admin or staff can create orders.');
        }

        // Determine company context: super admin can specify company_id, others use their own
        $companyId = $user->company_id;
        if ($user->is_super_admin && $request->has('company_id')) {
            $companyId = $request->company_id;
        }

        if (!$companyId) {
            abort(403, 'No active company context. Please select a company first.');
        }

        // DEBUG: Log the entire incoming request
        \Log::info('[Order Processing] Received store request.', $request->all());

        $data = $request->validate([
            'company_id' => $user->is_super_admin ? 'nullable|exists:companies,id' : 'prohibited',
            'user_id' => ['required', 'exists:users,id', function ($attribute, $value, $fail) use ($companyId) {
                $targetUser = \App\Models\User::find($value);
                if (!$targetUser || $targetUser->company_id !== $companyId) {
                    $fail('The selected user must belong to the selected company.');
                }
            }],
            'delivery_date' => 'required|date',
            'order_date' => 'required|date',
            'discount' => 'nullable|numeric|min:0',
            'received' => 'nullable|numeric|min:0',
            'design_charge' => 'nullable|numeric|min:0',
            'total_amount' => 'nullable|numeric|min:0',
            'remarks' => 'nullable|string|max:255',
            'items' => 'required|array|min:1',
            'items.*.product_id' => ['required', 'exists:products,id', function ($attribute, $value, $fail) use ($companyId) {
                $product = \App\Models\Product::find($value);
                if (!$product || $product->company_id !== $companyId) {
                    $fail('The selected product must belong to the selected company.');
                }
            }],
            'items.*.rate' => 'required|numeric|min:0',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.design_ids' => 'nullable|array',
            'items.*.design_ids.*' => ['exists:designs,id', function ($attribute, $value, $fail) use ($companyId) {
                $design = \App\Models\Design::find($value);
                if (!$design || $design->company_id !== $companyId) {
                    $fail('The selected design must belong to the selected company.');
                }
            }],
            'items.*.custom_design_images' => 'nullable|array|max:5', // Maximum 5 images per item
            'items.*.custom_design_images.*' => 'image|mimes:jpg,jpeg,png,webp|max:2048', // Added webp support
            'items.*.custom_design_title' => 'nullable|string|max:255',
            'items.*.narration' => 'nullable|string|max:1000',
            'items.*.measurements' => 'nullable|array',
            'items.*.measurements.*.id' => ['nullable', 'exists:measurements,id', function ($attribute, $value, $fail) use ($companyId) {
                $measurement = \App\Models\Measurement::find($value);
                if (!$measurement || $measurement->company_id !== $companyId) {
                    $fail('The selected measurement must belong to the selected company.');
                }
            }],
            'items.*.measurements.*.value' => 'nullable|string|max:50',
        ]);

        // DEBUG: Log that validation was successful
        \Log::info('[Order Processing] Validation passed.');

        try {
            DB::beginTransaction();
            \Log::info('[Order Processing] Database transaction started.');

            $sequence = \App\Models\OrderNumberSequence::where('company_id', $companyId)
                ->lockForUpdate()
                ->first();

            if (!$sequence) {
                $sequence = \App\Models\OrderNumberSequence::create([
                    'company_id' => $companyId,
                    'last_number' => 1000,
                ]);
            }

            $orderNumber = $sequence->last_number + 1;
            $sequence->update(['last_number' => $orderNumber]);

            $subtotal = collect($data['items'])->sum(function ($item) {
                return intval($item['quantity']) * floatval($item['rate']);
            });

            $order = Order::create([
                'company_id'    => $companyId,
                'user_id'       => $data['user_id'],
                'order_date'    => $data['order_date'],
                'delivery_date' => $data['delivery_date'],
                'order_number'  => $orderNumber,
                'discount'      => $data['discount'] ?? 0,
                'received'      => $data['received'] ?? 0,
                'design_charge' => $data['design_charge'] ?? 0,
                'remarks'       => $data['remarks'] ?? '',
                'total_amount'  => $data['total_amount']
                    ?? max(0, $subtotal + ($data['design_charge'] ?? 0) - ($data['discount'] ?? 0)),
            ]);
            \Log::info("[Order Processing] Order #{$order->id} created.");

            foreach ($data['items'] as $i => $item) {
                \Log::info("[Order Processing] Processing item index {$i}.");
                $orderItem = $order->items()->create([
                    'product_id' => $item['product_id'],
                    'rate'       => $item['rate'],
                    'quantity'   => $item['quantity'],
                    'custom_design_title' => $item['custom_design_title'] ?? null,
                    'narration' => $item['narration'] ?? null,
                ]);

                if (!empty($item['measurements']) && is_array($item['measurements'])) {
                    foreach ($item['measurements'] as $m) {
                        if (!empty($m['id'])) {
                            $orderItem->measurements()->attach($m['id'], ['value' => $m['value'] ?? '0']);
                        }
                    }
                }

                if (!empty($item['design_ids'])) {
                    $orderItem->designs()->attach($item['design_ids']);
                }

                if ($request->hasFile("items.$i.custom_design_images")) {
                    \Log::info("[Order Processing] Found custom images for item index {$i}.");
                    
                    // --- START: CORRECTED PATH LOGIC ---
                    $relativePath = 'images/designs';
                    // Check if the server's public_html directory exists one level above the project root
                    if (is_dir(base_path('../public_html'))) {
                        $destinationPath = base_path('../public_html/btms/' . $relativePath);
                    } else {
                        // Fallback for local development
                        $destinationPath = public_path($relativePath);
                    }
                    // --- END: CORRECTED PATH LOGIC ---
                    
                    File::ensureDirectoryExists($destinationPath);

                    foreach ($request->file("items.$i.custom_design_images") as $img) {
                        $fileName = uniqid() . '.' . $img->getClientOriginalExtension();
                        \Log::info("[Order Processing] Moving file {$fileName} to {$destinationPath}.");
                        $img->move($destinationPath, $fileName);
                        $publicPath = 'images/designs/' . $fileName;

                        $design = Design::create([
                            'product_id'   => null,
                            'design_title' => $item['custom_design_title'] ?? 'Customer Upload',
                            'design_image' => $publicPath,
                        ]);
                        $orderItem->designs()->attach($design->id);
                    }
                }
            }
            
            // 🟢 NEW: Create Journal Entry for the Order (Accrual Basis)
            // Debit: Accounts Receivable (Asset increases)
            // Credit: Sales Revenue (Income increases)
            $arAccount = \App\Models\ChartOfAccount::withoutGlobalScopes()->where('name', 'Accounts Receivable')
                ->where('company_id', $order->company_id ?? auth()->user()->company_id)
                ->first();
            $salesAccount = \App\Models\ChartOfAccount::withoutGlobalScopes()->where('name', 'Sales Revenue')
                ->where('company_id', $order->company_id ?? auth()->user()->company_id)
                ->first();

            if ($arAccount && $salesAccount) {
                $entry = \App\Models\JournalEntry::create([
                    'company_id' => $order->company_id ?? auth()->user()->company_id,
                    'order_id' => $order->id,
                    'date' => $order->order_date,
                    'description' => "Order #{$order->order_number} Billed",
                ]);

                // Debit AR
                $entry->items()->create([
                    'account_id' => $arAccount->id,
                    'debit' => $order->total_amount,
                    'credit' => 0,
                ]);

                // Credit Sales
                $entry->items()->create([
                    'account_id' => $salesAccount->id,
                    'debit' => 0,
                    'credit' => $order->total_amount,
                ]);
            }

            // 🟢 NEW: Record Upfront Payment (if any)
            if ($order->received > 0) {
                $this->recordOrderPayment($order, $order->received, 0, "Upfront Payment for Order #{$order->order_number}");
            }

            \Log::info('[Order Processing] All items processed. Creating notification.');
            $this->notificationService->notifyUser(
                $order->user_id,
                'Order Placed Successfully!',
                "Your order #{$order->order_number} has been placed and is awaiting processing.",
                $order->id,
                $order->company_id
            );

            // Send WhatsApp order confirmation (template: order_confirmed)
            try {
                $user = $order->user;
                $phone = $user->phone ?? null;
                if ($phone) {
                    $to = format_phone_for_whatsapp($phone, $user->country_code);
                    $orderNumber = str_pad($order->order_number, 4, '0', STR_PAD_LEFT);
                    $invoiceUrl = route('orders.print', $order);

                    $this->whatsappService->sendTemplate($to, 'order_confirmed', 'en_US', [
                        ['type' => 'body', 'parameters' => [
                            ['type' => 'text', 'text' => $user->name ?? 'Customer'],
                            ['type' => 'text', 'text' => $order->order_number],
                            ['type' => 'text', 'text' => \Carbon\Carbon::parse($order->order_date)->format('M d, Y')],
                            ['type' => 'text', 'text' => $order->delivery_date ? \Carbon\Carbon::parse($order->delivery_date)->format('M d, Y') : 'TBD'],
                            ['type' => 'text', 'text' => number_format($order->total_amount ?? 0, 2)],
                            ['type' => 'text', 'text' => $invoiceUrl],
                        ]],
                        ['type' => 'button', 'sub_type' => 'url', 'index' => 0, 'parameters' => [
                            ['type' => 'payload', 'payload' => (string) $order->id],
                        ]],
                    ]);
                }
            } catch (\Throwable $e) {
                \Log::error('WhatsApp order creation notification failed', [
                    'order_id' => $order->id,
                    'error' => $e->getMessage(),
                ]);
            }

            DB::commit();
            \Log::info("[Order Processing] Transaction committed successfully for Order #{$order->id}.");

            return redirect()
                ->route('orders.print', $order)
                ->with('status', 'Order placed successfully!');
        } catch (\Throwable $e) {
            DB::rollBack();
            // DEBUG: Log the full error message, file, and line number
            \Log::error('[Order Processing] TRANSACTION FAILED. Rolling back.', [
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString() // Full stack trace
            ]);
            return back()
                ->withInput()
                ->with('error', 'Order failed: A server error occurred. Please contact support.');
        }
    }

    // Show the simplified order creation form for customers
    public function customerCreate()
    {
        if (auth()->user()->role !== 'customer') {
            return redirect()->route('orders.create');
        }
        $products = Product::with('designs', 'measurements', 'rates')->get();
        $productsJson = $products->map(function ($p) {
            $productOrder = config('measurements');
            return [
                'id' => $p->id,
                'name' => $p->name,
                'designs' => $p->designs->map(function ($d) {
                    return [
                        'id' => $d->id,
                        'design_title' => trim($d->design_title),
                        'image_url' => asset($d->design_image),
                    ];
                }),
                'measurements' => $p->measurements->sortBy(function ($m) use ($productOrder) {
                    $pos = array_search($m->name, $productOrder);
                    return $pos === false ? 999 : $pos;
                })->map(fn ($m) => [
                    'id' => $m->id,
                    'name' => $m->name,
                ])->values(),
            ];
        });
        $measurements = Measurement::orderBy('name')->get();

        // Fetch approved AI measurements for this customer
        $aiMeasurements = AiMeasurementAnalysis::where('user_id', auth()->id())
            ->where('status', 'completed')
            ->where('is_approved', true)
            ->latest()
            ->get();

        return view('orders.customer-create', compact('products', 'productsJson', 'measurements', 'aiMeasurements'));
    }

    // Store a customer-submitted order with Pending Approval status
    public function customerStore(Request $request)
    {
        if (auth()->user()->role !== 'customer') {
            return redirect()->route('orders.create');
        }
        $data = $request->validate([
            'delivery_date' => 'required|date',
            'remarks' => 'nullable|string|max:500',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.design_ids' => 'nullable|array',
            'items.*.design_ids.*' => 'exists:designs,id',
            'items.*.custom_design_images' => 'nullable|array|max:5',
            'items.*.custom_design_images.*' => 'image|mimes:jpg,jpeg,png,webp|max:2048',
            'items.*.custom_design_title' => 'nullable|string|max:255',
            'items.*.narration' => 'nullable|string|max:1000',
            'items.*.measurements' => 'nullable|array',
            'items.*.measurements.*.id' => 'nullable|exists:measurements,id',
            'items.*.measurements.*.value' => 'nullable|string|max:50',
        ]);
        try {
            DB::beginTransaction();
            $sequence = \App\Models\OrderNumberSequence::where('company_id', auth()->user()->company_id)
                ->lockForUpdate()
                ->first();

            if (!$sequence) {
                $sequence = \App\Models\OrderNumberSequence::create([
                    'company_id' => auth()->user()->company_id,
                    'last_number' => 1000,
                ]);
            }

            $orderNumber = $sequence->last_number + 1;
            $sequence->update(['last_number' => $orderNumber]);
            $order = Order::create([
                'user_id' => auth()->id(), 'order_date' => now()->toDateString(),
                'delivery_date' => $data['delivery_date'], 'order_number' => $orderNumber,
                'discount' => 0, 'received' => 0, 'design_charge' => 0,
                'remarks' => $data['remarks'] ?? '', 'total_amount' => 0,
                'status' => 'Pending Approval', 'submitted_by' => auth()->id(),
            ]);
            foreach ($data['items'] as $i => $item) {
                $orderItem = $order->items()->create([
                    'product_id' => $item['product_id'], 'rate' => 0,
                    'quantity' => $item['quantity'],
                    'custom_design_title' => $item['custom_design_title'] ?? null,
                    'narration' => $item['narration'] ?? null,
                ]);
                if (!empty($item['measurements']) && is_array($item['measurements'])) {
                    foreach ($item['measurements'] as $m) {
                        if (!empty($m['id'])) {
                            $orderItem->measurements()->attach($m['id'], ['value' => $m['value'] ?? '0']);
                        }
                    }
                }
                if (!empty($item['design_ids'])) {
                    $orderItem->designs()->attach($item['design_ids']);
                }
                if ($request->hasFile("items.$i.custom_design_images")) {
                    $relativePath = 'images/designs';
                    $destinationPath = is_dir(base_path('../public_html'))
                        ? base_path('../public_html/btms/' . $relativePath)
                        : public_path($relativePath);
                    File::ensureDirectoryExists($destinationPath);
                    foreach ($request->file("items.$i.custom_design_images") as $img) {
                        $fileName = uniqid() . '.' . $img->getClientOriginalExtension();
                        $img->move($destinationPath, $fileName);
                        $design = Design::create([
                            'product_id' => null,
                            'design_title' => $item['custom_design_title'] ?? 'Customer Upload',
                            'design_image' => 'images/designs/' . $fileName,
                        ]);
                        $orderItem->designs()->attach($design->id);
                    }
                }
            }
            $admins = User::where('role', 'admin')->where('company_id', auth()->user()->company_id)->get();
            foreach ($admins as $admin) {
                $this->notificationService->notifyUser(
                    $admin->id, 'New Order Request',
                    "New order request #{$order->order_number} from " . auth()->user()->name . " awaiting approval.",
                    $order->id, $order->company_id
                );
            }
            DB::commit();
            return redirect()->route('orders.show', $order)
                ->with('status', 'Your order has been submitted and is awaiting admin approval!');
        } catch (\Throwable $e) {
            DB::rollBack();
            \Log::error('[Customer Order] FAILED.', ['error' => $e->getMessage(), 'file' => $e->getFile(), 'line' => $e->getLine()]);
            return back()->withInput()->with('error', 'Order submission failed. Please try again.');
        }
    }

    // Admin approves a customer-submitted order
    public function approve(Request $request, Order $order)
    {
        if (!in_array(auth()->user()->role, ['admin', 'staff'])) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }
        if ($order->status !== 'Pending Approval') {
            return response()->json(['success' => false, 'message' => 'Order is not pending approval.'], 422);
        }
        try {
            DB::beginTransaction();
            $totalAmount = $request->input('total_amount', $order->total_amount);
            $received = $request->input('received', $order->received);
            $discount = $request->input('discount', $order->discount);
            $designCharge = $request->input('design_charge', $order->design_charge);
            if ($request->has('item_rates')) {
                foreach ($request->input('item_rates', []) as $itemId => $rate) {
                    OrderItem::where('id', $itemId)->where('order_id', $order->id)->update(['rate' => $rate]);
                }
                $order->refresh();
                $subtotal = $order->items->sum(fn($item) => $item->quantity * $item->rate);
                $totalAmount = max(0, $subtotal + $designCharge - $discount);
            }
            $order->update([
                'status' => 'Pending', 'approved_by' => auth()->id(), 'approved_at' => now(),
                'rejection_reason' => null, 'total_amount' => $totalAmount,
                'received' => $received, 'discount' => $discount, 'design_charge' => $designCharge,
            ]);
            $companyId = $order->company_id ?? auth()->user()->company_id;
            $arAccount = \App\Models\ChartOfAccount::withoutGlobalScopes()->where('name', 'Accounts Receivable')->where('company_id', $companyId)->first();
            $salesAccount = \App\Models\ChartOfAccount::withoutGlobalScopes()->where('name', 'Sales Revenue')->where('company_id', $companyId)->first();
            if ($arAccount && $salesAccount && $totalAmount > 0) {
                $entry = \App\Models\JournalEntry::create(['company_id' => $companyId, 'order_id' => $order->id, 'date' => $order->order_date, 'description' => "Order #{$order->order_number} Billed"]);
                $entry->items()->create(['account_id' => $arAccount->id, 'debit' => $totalAmount, 'credit' => 0]);
                $entry->items()->create(['account_id' => $salesAccount->id, 'debit' => 0, 'credit' => $totalAmount]);
            }
            if ($received > 0) {
                $this->recordOrderPayment($order, $received, 0, "Upfront Payment for Order #{$order->order_number}");
            }
            $this->notificationService->notifyUser($order->user_id, 'Order Approved! ✅', "Your order #{$order->order_number} has been approved and is now being processed.", $order->id, $order->company_id);
            DB::commit();
            if ($request->expectsJson()) {
                return response()->json(['success' => true, 'message' => 'Order approved successfully.', 'order' => $order->fresh()]);
            }
            return redirect()->route('orders.show', $order)->with('status', 'Order approved successfully!');
        } catch (\Throwable $e) {
            DB::rollBack();
            \Log::error('[Order Approval] FAILED.', ['error' => $e->getMessage(), 'order_id' => $order->id]);
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => 'Approval failed.'], 500);
            }
            return back()->with('error', 'Approval failed. Please try again.');
        }
    }

    // Admin rejects a customer-submitted order
    public function reject(Request $request, Order $order)
    {
        if (!in_array(auth()->user()->role, ['admin', 'staff'])) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }
        if ($order->status !== 'Pending Approval') {
            return response()->json(['success' => false, 'message' => 'Order is not pending approval.'], 422);
        }
        $request->validate(['rejection_reason' => 'required|string|max:500']);
        $order->update(['status' => 'Rejected', 'rejection_reason' => $request->rejection_reason]);
        $this->notificationService->notifyUser($order->user_id, 'Order Not Approved ❌', "Your order #{$order->order_number} was not approved. Reason: {$request->rejection_reason}", $order->id, $order->company_id);
        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'message' => 'Order rejected.', 'order' => $order->fresh()]);
        }
        return redirect()->route('orders.index')->with('status', 'Order rejected.');
    }

    // Show a single order
    public function show(Order $order)
    {
        $user = auth()->user();
        if (!$user->is_super_admin && $order->company_id !== $user->company_id) {
            abort(403, 'You do not belong to this order\'s company.');
        }

        // Customers can only view their own orders
        if ($user->role === 'customer' && $order->user_id !== $user->id) {
            abort(403, 'You can only view your own orders.');
        }

        $order->load('user', 'items.product', 'items.design', 'items.measurements', 'submittedByUser', 'approvedByUser');
        return view('orders.show', compact('order'));
    }

    public function print(Order $order)
    {
        $order->load('user', 'items.product', 'items.design', 'items.measurements');
        return view('orders.print', compact('order'));
    }

    public function edit(Order $order)
    {
        $user = auth()->user();
        if (!$user->is_super_admin && $order->company_id !== $user->company_id) {
            abort(403, 'You do not belong to this order\'s company.');
        }

        $order->load([
            'items.product',
            'items.design',
            'items.designs',
            'items.measurements',
            'user',
        ]);

        $productsJson = Product::with(['designs', 'measurements', 'rates'])->get()->map(function ($p) {
            $productOrder = config('measurements');
            return [
                'id' => $p->id,
                'name' => $p->name,
                'designs' => $p->designs->map(function ($d) {
                    return [
                        'id' => $d->id,
                        'design_title' => trim($d->design_title),
                        'image_url' => asset($d->design_image),
                    ];
                }),
                'measurements' => $p->measurements->sortBy(function ($m) use ($productOrder) {
                    $pos = array_search($m->name, $productOrder);
                    return $pos === false ? 999 : $pos;
                })->map(fn ($m) => [
                    'id' => $m->id,
                    'name' => $m->name,
                ])->values(),
                'current_rate' => optional($p->rates->sortByDesc('effective_date')->first())->rate,
            ];
        });

        $orderItemsForAlpine = $order->items->map(function ($item) {
            $productOrder = config('measurements');
            // $customDesignUrls = $item->designs
            //     ->whereNull('product_id')
            //     ->map(fn ($design) => asset($design->design_image))
            //     ->values()
            //     ->toArray();
            $existingCustomDesigns = $item->designs
            ->whereNull('product_id')
            ->map(fn ($design) => [
                'id' => $design->id,
                'url' => asset($design->design_image)
            ])
            ->values()
            ->toArray();
            return [
                // 'id' => $item->product_id,
                'product_id' => $item->product_id,

                'order_item_id' => $item->id,
                'name' => $item->product->name,
                'rate' => $item->rate,
                'quantity' => $item->quantity,
                'narration' => $item->narration,
                'selectedDesignIds' => $item->designs->pluck('id')->toArray(),
                'designs' => $item->product->designs->map(function ($d) {
                    return [
                        'id' => $d->id,
                        'design_title' => trim($d->design_title),
                        'image_url' => asset($d->design_image),
                    ];
                }),
                'measurements' => $item->product->measurements->sortBy(function ($m) use ($productOrder) {
                    $pos = array_search($m->name, $productOrder);
                    return $pos === false ? 999 : $pos;
                })->map(function ($m) use ($item) {
                    $pivot = $item->measurements->where('id', $m->id)->first();
                    return [
                        'id' => $m->id,
                        'name' => $m->name,
                        'pivot' => ['value' => $pivot ? $pivot->pivot->value : ''],
                    ];
                })->values()->toArray(),
                'custom_design_title' => $item->custom_design_title,
                'custom_design_images_names' => [],
                // 'existing_custom_design_urls' => $customDesignUrls,
                'existing_custom_designs' => $existingCustomDesigns,
            ];
        });

        $customers = User::where('role', 'customer')->orderBy('name')->get();
        $measurements = Measurement::orderBy('name')->get();
        // dd($orderItemsForAlpine);
        return view('orders.edit', [
            'order' => $order,
            'productsJson' => $productsJson,
            'customers' => $customers,
            'measurements' => $measurements,
            'orderItemsForAlpine' => $orderItemsForAlpine,
        ]);
    }

    public function update(Request $request, Order $order)
    {
        $user = auth()->user();
        if (!$user->is_super_admin && $order->company_id !== $user->company_id) {
            abort(403, 'You do not belong to this order\'s company.');
        }

        // dd($request->all(), $request->hasFile('items.0.custom_design_images'));
        \Log::info('[Order Update] Received update request.', $request->all());
        $data = $request->validate([
            'user_id' => 'required|exists:users,id',
            'order_number' => 'required|string|max:255',
            'order_date' => 'required|date',
            'delivery_date' => 'required|date',
            'design_charge' => 'nullable|numeric|min:0',
            'discount' => 'nullable|numeric|min:0',
            'received' => 'nullable|numeric|min:0',
            'total_amount' => 'nullable|numeric|min:0',
            'remarks' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.rate' => 'required|numeric|min:0',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.design_ids' => 'nullable|array',
            'items.*.design_ids.*' => 'exists:designs,id',
            'items.*.custom_design_images' => 'nullable|array|max:5', // Maximum 5 images per item
            'items.*.custom_design_images.*' => 'image|mimes:jpg,jpeg,png,webp|max:2048', // Added webp support
            'items.*.custom_design_title' => 'nullable|string|max:255',
            'items.*.narration' => 'nullable|string|max:1000',
            'items.*.measurements' => 'required|array',
            'items.*.measurements.*.id' => 'required|exists:measurements,id',
            'items.*.measurements.*.value' => 'required|string|max:50',
        ]);
        \Log::info('[Order Update] Validation passed.');

        DB::beginTransaction();
        try {
            \Log::info("[Order Update] Starting transaction for Order #{$order->id}.");
            $oldReceived = $order->received;
            $oldUserId = $order->user_id;
            $order->update([
                'user_id'      => $data['user_id'],
                'order_number' => $data['order_number'],
                'order_date'   => $data['order_date'],
                'delivery_date' => $data['delivery_date'],
                'design_charge' => $data['design_charge'] ?? 0,
                'discount'     => $data['discount'] ?? 0,
                'received'     => $data['received'] ?? 0,
                'total_amount' => max(0, $data['total_amount'] ?? 0),
                'remarks'      => $data['remarks'] ?? '',
            ]);

            // If customer changed, update associated transactions
            // SECURITY: Only allow customer changes if the user has admin privileges
            if ($oldUserId != $data['user_id']) {
                $user = auth()->user();
                if (!in_array($user->role, ['admin', 'staff'])) {
                    return back()->withInput()->with('error', 'Only admin and staff can change customer for an order.');
                }
                
                $newCustomer = \App\Models\Customer::firstOrCreate(
                    ['user_id' => $data['user_id'], 'company_id' => $order->company_id ?? auth()->user()->company_id],
                    ['name' => \App\Models\User::find($data['user_id'])->name ?? 'Customer']
                );
                \App\Models\Transaction::where('order_id', $order->id)->update(['customer_id' => $newCustomer->id]);
            }

            // 🟢 NEW: Record Payment Adjustment (if any)
            $receivedDiff = ($data['received'] ?? 0) - $oldReceived;
            if ($receivedDiff != 0) {
                $this->recordOrderPayment($order, $receivedDiff, 0, "Order #{$order->order_number} Payment Adjustment");
            }

            foreach ($order->items as $item) {
                $item->designs()->detach();
                $item->measurements()->detach();
            }
            $order->items()->delete();
            \Log::info("[Order Update] Old items for Order #{$order->id} deleted.");

            foreach ($data['items'] as $i => $item) {
                \Log::info("[Order Update] Processing new item index {$i} for Order #{$order->id}.");
                $orderItem = $order->items()->create([
                    'product_id' => $item['product_id'],
                    'quantity'   => $item['quantity'],
                    'rate'       => $item['rate'],
                    'custom_design_title' => $item['custom_design_title'] ?? null,
                    'narration' => $item['narration'] ?? null,
                ]);

                if (!empty($item['design_ids'])) {
                    $orderItem->designs()->sync($item['design_ids']);
                }

                foreach ($item['measurements'] as $m) {
                    $orderItem->measurements()->attach($m['id'], ['value' => $m['value']]);
                }

                if ($request->hasFile("items.$i.custom_design_images")) {
                    \Log::info("[Order Update] Found custom images for item index {$i}.");
                    
                    // --- START: CORRECTED PATH LOGIC ---
                    $relativePath = 'images/designs';
                    // Check if the server's public_html directory exists one level above the project root
                    if (is_dir(base_path('../public_html'))) {
                        $destinationPath = base_path('../public_html/btms/' . $relativePath);
                    } else {
                        // Fallback for local development
                        $destinationPath = public_path($relativePath);
                    }
                    // --- END: CORRECTED PATH LOGIC ---

                    File::ensureDirectoryExists($destinationPath);

                    foreach ($request->file("items.$i.custom_design_images") as $img) {
                        $fileName = uniqid() . '.' . $img->getClientOriginalExtension();
                        $img->move($destinationPath, $fileName);
                        $publicPath = 'images/designs/' . $fileName;

                        $design = Design::create([
                            'product_id'   => null,
                            'design_title' => $item['custom_design_title'] ?? 'Customer Upload',
                            'design_image' => $publicPath,
                        ]);
                        $orderItem->designs()->attach($design->id);
                    }
                }
            }
            // 🟢 NEW: Sync Journal Entry for the Order
            // Find the existing "Billed" entry for this order and update it
            $billedEntry = \App\Models\JournalEntry::where('order_id', $order->id)
                ->where('description', 'like', '%Billed%')
                ->first();

            $arAccount = \App\Models\ChartOfAccount::withoutGlobalScopes()->where('name', 'Accounts Receivable')
                ->where('company_id', $order->company_id ?? auth()->user()->company_id)
                ->first();
            $salesAccount = \App\Models\ChartOfAccount::withoutGlobalScopes()->where('name', 'Sales Revenue')
                ->where('company_id', $order->company_id ?? auth()->user()->company_id)
                ->first();

            if ($arAccount && $salesAccount) {
                if (!$billedEntry) {
                    $billedEntry = \App\Models\JournalEntry::create([
                        'company_id' => $order->company_id ?? auth()->user()->company_id,
                        'order_id' => $order->id,
                        'date' => $order->order_date,
                        'description' => "Order #{$order->order_number} Billed",
                    ]);
                } else {
                    $billedEntry->update([
                        'date' => $order->order_date,
                        'description' => "Order #{$order->order_number} Billed",
                    ]);
                    $billedEntry->items()->delete();
                }

                // Debit AR
                $billedEntry->items()->create([
                    'account_id' => $arAccount->id,
                    'debit' => $order->total_amount,
                    'credit' => 0,
                ]);

                // Credit Sales
                $billedEntry->items()->create([
                    'account_id' => $salesAccount->id,
                    'debit' => 0,
                    'credit' => $order->total_amount,
                ]);
            }

            $this->notificationService->notifyUser(
                $order->user_id,
                'Order Updated',
                "Your order #{$order->order_number} has been updated.",
                $order->id,
                $order->company_id
            );
            DB::commit();
            \Log::info("[Order Update] Transaction committed successfully for Order #{$order->id}.");

            return redirect()->route('orders.show', $order)->with('status', 'Order updated!');
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('[Order Update] TRANSACTION FAILED. Rolling back.', [
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString()
            ]);
            \Log::error('[Order Update] Error updating order: ' . $e->getMessage());
            return back()->withInput()->with('error', 'An error occurred while updating the order. Please try again.');
        }
    }

    public function destroy(Order $order)
    {
        $user = auth()->user();
        if (!$user->is_super_admin && $order->company_id !== $user->company_id) {
            abort(403, 'You do not belong to this order\'s company.');
        }

        try {
            DB::transaction(function () use ($order) {
                foreach ($order->items as $item) {
                    $item->designs()->detach();
                    $item->measurements()->detach();
                    $item->delete();
                }
                $order->delete();
            });

            return response()->json(['status' => 'Order deleted successfully!']);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Failed to delete order: ' . $e->getMessage()], 500);
        }
    }

    public function updateStatus(Request $request, Order $order): \Illuminate\Http\JsonResponse
    {
        $user = auth()->user();
        if (!$user->is_super_admin && $order->company_id !== $user->company_id) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        try {
            $request->validate([
                'status' => ['required', 'string', Rule::in([
                    'Assigned', 'Pending', 'Completed', 'Cancelled', 'Alteration', 'Delivered', 'Partially Delivered', 'In Progress', 'Pending Approval', 'Rejected'
                ])],
            ]);

            $order->update(['status' => $request->status]);
            
            $this->handleOrderStatusNotifications($order, $request->status);
            
            return response()->json([
                'success' => true,
                'message' => 'Order status updated successfully.',
                'order' => $order->load('user', 'artisan')
            ]);
        } catch (Throwable $e) {
            report($e);
            return response()->json([
                'success' => false,
                'message' => 'Failed to update order status: ' . $e->getMessage(),
                'code' => $e->getCode(),
                'trace' => config('app.debug') ? $e->getTraceAsString() : null,
            ], 500);
        }
    }
    
    private function handleOrderStatusNotifications(Order $order, string $status): void
    {
        $orderNumber = str_pad($order->order_number, 4, '0', STR_PAD_LEFT);

        // Send notification to the customer (in-app + FCM)
        $this->notificationService->notifyUser(
            $order->user_id,
            'Order Status Update',
            "Your order #{$order->order_number} status has changed to " . ucfirst($status) . ".",
            $order->id,
            $order->company_id
        );

        $this->sendWhatsAppStatusNotification($order, $status);

        // Send notification to admin for completed orders (scoped to company)
        if ($status === 'Completed') {
            $admin = User::where('role', 'admin')
                ->where('company_id', $order->company_id)
                ->first();
            if ($admin) {
                $this->notificationService->notifyUser(
                    $admin->id,
                    'Order Completed',
                    "Order #{$orderNumber} has been marked as Completed.",
                    $order->id,
                    $order->company_id
                );
            }
        }
    }

    private function sendWhatsAppStatusNotification(Order $order, string $status): void
    {
        $orderNumber = str_pad($order->order_number, 4, '0', STR_PAD_LEFT);
        $user = $order->user;
        $phone = $user->phone ?? null;

        if (!$phone) {
            return;
        }

        $to = format_phone_for_whatsapp($phone, $user->country_code);
        $deliveryDate = $order->delivery_date ? \Carbon\Carbon::parse($order->delivery_date)->format('M d, Y') : 'TBD';
        $orderTotal = number_format($order->total_amount ?? 0, 2);
        $invoiceUrl = route('orders.print', $order);
        $customerName = !empty($user->name) ? $user->name : 'Customer';

        try {
            switch ($status) {
                case 'Assigned':
                case 'Pending':
                case 'Pending Approval':
                    // Template: order_confirmed (6 body params + 1 button param)
                    $this->whatsappService->sendTemplate($to, 'order_confirmed', 'en_US', [
                        ['type' => 'body', 'parameters' => [
                            ['type' => 'text', 'text' => $customerName],
                            ['type' => 'text', 'text' => (string) $order->order_number],
                            ['type' => 'text', 'text' => \Carbon\Carbon::parse($order->order_date)->format('M d, Y')],
                            ['type' => 'text', 'text' => $deliveryDate],
                            ['type' => 'text', 'text' => $orderTotal],
                            ['type' => 'text', 'text' => $invoiceUrl],
                        ]],
                        ['type' => 'button', 'sub_type' => 'url', 'index' => 0, 'parameters' => [
                            ['type' => 'payload', 'payload' => (string) $order->id],
                        ]],
                    ]);
                    break;

                case 'In Progress':
                case 'Completed':
                    // Template: order_processing_update (5 body params + 1 button param)
                    $this->whatsappService->sendTemplate($to, 'order_processing_update', 'en_US', [
                        ['type' => 'body', 'parameters' => [
                            ['type' => 'text', 'text' => $customerName],
                            ['type' => 'text', 'text' => (string) $order->order_number],
                            ['type' => 'text', 'text' => ucfirst($status)],
                            ['type' => 'text', 'text' => \Carbon\Carbon::now()->format('M d, Y')],
                            ['type' => 'text', 'text' => $deliveryDate],
                        ]],
                        ['type' => 'button', 'sub_type' => 'url', 'index' => 0, 'parameters' => [
                            ['type' => 'payload', 'payload' => (string) $order->id],
                        ]],
                    ]);
                    break;

                case 'Delivered':
                case 'Partially Delivered':
                    // Template: order_delivered_confirmation (1 header = customer name + 5 body params, voice call button - no button params)
                    $deliveryNote = !empty($order->remarks)
                        ? $order->remarks
                        : ($status === 'Partially Delivered' ? 'Partial Delivery' : 'Self Pickup');

                    $this->whatsappService->sendTemplate($to, 'order_delivered_confirmation', 'en_US', [
                        ['type' => 'header', 'parameters' => [
                            ['type' => 'text', 'text' => $customerName],
                        ]],
                        ['type' => 'body', 'parameters' => [
                            ['type' => 'text', 'text' => $customerName],
                            ['type' => 'text', 'text' => (string) $order->order_number],
                            ['type' => 'text', 'text' => \Carbon\Carbon::now()->format('M d, Y')],
                            ['type' => 'text', 'text' => $deliveryNote],
                            ['type' => 'text', 'text' => $orderTotal],
                        ]],
                    ]);
                    break;

                case 'Cancelled':
                    // Template: order_cancelled_notification (1 header = customer name + 6 body params, voice call button - no button params)
                    $this->whatsappService->sendTemplate($to, 'order_cancelled_notification', 'en_US', [
                        ['type' => 'header', 'parameters' => [
                            ['type' => 'text', 'text' => $customerName],
                        ]],
                        ['type' => 'body', 'parameters' => [
                            ['type' => 'text', 'text' => $customerName],
                            ['type' => 'text', 'text' => (string) $order->order_number],
                            ['type' => 'text', 'text' => \Carbon\Carbon::now()->format('M d, Y')],
                            ['type' => 'text', 'text' => 'N/A'],
                            ['type' => 'text', 'text' => '₹' . $orderTotal],
                            ['type' => 'text', 'text' => 'Processed'],
                        ]],
                    ]);
                    break;
            }
        } catch (\Throwable $e) {
            \Log::error('WhatsApp order notification failed', [
                'order_id' => $order->id,
                'status' => $status,
                'error' => $e->getMessage(),
            ]);
        }
    }

    private function applyStatus(Order $order, string $status)
    {
        $order->update(['status' => $status]);

        $this->notificationService->notifyUser(
            $order->user_id,
            'Order Status Update',
            "Your order #{$order->order_number} status has changed to " . ucfirst($status) . ".",
            $order->id,
            $order->company_id
        );

        return $order->fresh();
    }


    /**
     * Assigns an order to a tailor/artisan and updates its status to 'Assigned'.
     *
     * @param Request $request The incoming request, expected to have 'tailor_id'.
     * @param Order $order The order instance to assign.
     * @return \Illuminate\Http\JsonResponse
     */
    public function assignOrder(Request $request, Order $order): \Illuminate\Http\JsonResponse
    {
        try {
            $request->validate([
                'tailor_id' => 'nullable|exists:users,id',
                'assignedto' => 'nullable|exists:users,id'
            ]);

            $assigneeId = $request->tailor_id ?: $request->assignedto;

            if (!$assigneeId) {
                return response()->json(['success' => false, 'message' => 'Assignee ID is required.'], 422);
            }

            $assignee = User::findOrFail($assigneeId);
            $user = auth()->user();

            // Role-based validation
            if ($user->role === 'tailor') {
                if ($assignee->role !== 'artisan') {
                    return response()->json(['success' => false, 'message' => 'Tailors can only assign orders to artisans.'], 403);
                }
            } elseif ($user->role === 'artisan') {
                return response()->json(['success' => false, 'message' => 'Artisans cannot assign orders.'], 403);
            } elseif ($user->role !== 'admin' && $user->role !== 'staff') {
                return response()->json(['success' => false, 'message' => 'Unauthorized.'], 403);
            }

            $updateData = ['assignedto' => $assigneeId];

            // If an admin/staff assigns to a tailor, set tailor_id
            if (in_array($user->role, ['admin', 'staff']) && $assignee->role === 'tailor') {
                $updateData['tailor_id'] = $assigneeId;
            }

            $order->update($updateData);
            $request->merge(['status' => 'Assigned']);
            $updatedOrder = $this->applyStatus($order, 'Assigned');

            $this->handleOrderAssignmentNotification($order, $assigneeId);

            return response()->json([
                'success' => true,
                'message' => 'Order assigned and status updated successfully.',
                'order' => $updatedOrder->load('user', 'artisan')
            ]);
        } catch (Throwable $e) {
            report($e);
            return response()->json([
                'success' => false,
                'message' => 'Failed to assign order: ' . $e->getMessage(),
                'code' => $e->getCode(),
                'trace' => config('app.debug') ? $e->getTraceAsString() : null,
            ], 500);
        }
    }
    
    private function handleOrderAssignmentNotification(Order $order, int $assigneeId): void
    {
        $assignedUser = User::find($assigneeId);
        if ($assignedUser) {
            $orderNumber = $order->order_number ?? $order->id;
            $assignedNotificationTitle = 'New Order Assignment';
            $assignedNotificationMessage = "You've been assigned to order #{$orderNumber}.";

            $this->notificationService->notifyUser(
                $assignedUser->id,
                $assignedNotificationTitle,
                $assignedNotificationMessage,
                $order->id,
                $order->company_id
            );
        }
    }
    public function getItems(Order $order)
    {
        $user = auth()->user();
        if (!$user->is_super_admin && $order->company_id !== $user->company_id) {
            abort(403, 'You do not belong to this order\'s company.');
        }

        $items = $order->items()->with('product:id,name')->get();
        $formatted = $items->map(function ($item) {
            return ['id' => $item->id, 'name' => optional($item->product)->name, 'is_delivered' => $item->is_delivered];
        });
        return response()->json(['items' => $formatted]);
    }

    public function markFullyDelivered(Request $request, Order $order)
    {
        $user = auth()->user();
        if (!$user->is_super_admin && $order->company_id !== $user->company_id) {
            abort(403, 'You do not belong to this order\'s company.');
        }

        $validated = $request->validate([
            'amount_paid' => 'nullable|numeric|min:0',
            'discount' => 'nullable|numeric|min:0',
        ]);

        $amountPaid = $validated['amount_paid'] ?? 0;
        $discount = $validated['discount'] ?? 0;

        DB::transaction(function () use ($order, $amountPaid, $discount) {
            // 1. Update Order
            $order->received += $amountPaid;
            $order->discount += $discount;
            $order->total_amount -= $discount; // Reduce total billed by the additional discount
            $order->status = 'Delivered';
            $order->save();

            // 2. Update Order Items
            $order->items()->update(['is_delivered' => true]);

            // 3. Record Payment & Journal Entry
            // We pass the discount here so recordOrderPayment can handle the discount journal entry
            $this->recordOrderPayment($order, $amountPaid, $discount, "Order #{$order->order_number} Delivery Payment & Discount");
        });

        $this->notificationService->notifyUser(
            $order->user_id,
            'Order Delivered!',
            "Your order #{$order->order_number} has been fully delivered.",
            $order->id,
            $order->company_id
        );

        $this->sendWhatsAppStatusNotification($order, 'Delivered');

        return response()->json([
            'success' => true, 
            'message' => 'Order marked as delivered and payment recorded.',
            'order' => $order->fresh()
        ]);
    }

    public function markPartialDelivery(Request $request, Order $order)
    {
        $user = auth()->user();
        if (!$user->is_super_admin && $order->company_id !== $user->company_id) {
            abort(403, 'You do not belong to this order\'s company.');
        }
        $validated = $request->validate([
            'delivered' => 'required|array',
            'delivered.*' => 'exists:order_items,id'
        ]);

        $order->items()->whereIn('id', $validated['delivered'])->update(['is_delivered' => true]);

        $total = $order->items()->count();
        $delivered = $order->items()->where('is_delivered', true)->count();

        if ($delivered === $total) {
            $newStatus = 'Delivered';
            $order->update(['status' => $newStatus]);
            $customerNotificationTitle = 'Order Fully Delivered!';
            $customerNotificationMessage = "Your order #{$order->order_number} has been fully delivered.";
        } else {
            $newStatus = 'Partially Delivered';
            $order->update(['status' => $newStatus]);
            $customerNotificationTitle = 'Order Partially Delivered';
            $customerNotificationMessage = "Some items from your order #{$order->order_number} have been delivered.";
        }

        $this->notificationService->notifyUser(
            $order->user_id,
            $customerNotificationTitle,
            $customerNotificationMessage,
            $order->id,
            $order->company_id
        );

        $this->sendWhatsAppStatusNotification($order, $newStatus);

        return response()->json([
            'success' => true,
            'message' => 'Partial delivery updated.',
            'status' => $newStatus,
        ]);
    }
    private function recordOrderPayment(Order $order, float $amountPaid, float $discount = 0, ?string $description = null)
    {
        if ($amountPaid == 0 && $discount == 0) {
            return;
        }

        $companyId = $order->company_id ?? auth()->user()->company_id;
        $description = $description ?? "Payment for Order #{$order->order_number}";

        // 1. Record Transaction (if payment made or adjusted)
        if ($amountPaid != 0) {
            $this->createTransactionRecord($order, $amountPaid, $description, $companyId);
        }

        // 2. Create Journal Entry
        $entry = $this->createJournalEntry($order, $description, $companyId);
        
        // Handle Payment (Cash vs AR)
        if ($amountPaid != 0) {
            $this->handlePaymentJournalEntry($entry, $amountPaid, $companyId);
        }

        // Handle Discount Journal Entry
        if ($discount > 0) {
            $this->handleDiscountJournalEntry($entry, $discount, $companyId);
        }
    }
    
    private function createTransactionRecord(Order $order, float $amountPaid, string $description, int $companyId): void
    {
        // Ensure Customer record exists for the Transaction (Server DB Constraint)
        $customer = \App\Models\Customer::firstOrCreate(
            ['user_id' => $order->user_id, 'company_id' => $companyId],
            ['name' => optional($order->user)->name ?? 'Customer']
        );

        \App\Models\Transaction::create([
            'company_id' => $companyId,
            'order_id' => $order->id,
            'customer_id' => $customer->id, // Use Customer ID instead of User ID
            'user_id' => auth()->id(),
            'date' => now(),
            'type' => $amountPaid > 0 ? 'credit' : 'debit',
            'description' => $description,
            'amount' => abs($amountPaid),
            'account_id' => \App\Models\ChartOfAccount::withoutGlobalScopes()->firstOrCreate(
                ['name' => 'Cash on Hand', 'company_id' => $companyId],
                ['code' => '1000', 'type' => 'asset', 'is_system' => true]
            )->id,
        ]);
    }
    
    private function createJournalEntry(Order $order, string $description, int $companyId): \App\Models\JournalEntry
    {
        return \App\Models\JournalEntry::create([
            'company_id' => $companyId,
            'order_id' => $order->id,
            'date' => now(),
            'description' => $description,
        ]);
    }
    
    private function handlePaymentJournalEntry(\App\Models\JournalEntry $entry, float $amountPaid, int $companyId): void
    {
        $cashAccount = \App\Models\ChartOfAccount::withoutGlobalScopes()->firstOrCreate(
            ['name' => 'Cash on Hand', 'company_id' => $companyId],
            ['code' => '1000', 'type' => 'asset', 'is_system' => true]
        );
        $arAccount = \App\Models\ChartOfAccount::withoutGlobalScopes()->firstOrCreate(
            ['name' => 'Accounts Receivable', 'company_id' => $companyId],
            ['code' => '1200', 'type' => 'asset', 'is_system' => true]
        );

        if ($amountPaid > 0) {
            // Debit Cash, Credit AR
            if ($cashAccount) {
                $entry->items()->create(['account_id' => $cashAccount->id, 'debit' => $amountPaid, 'credit' => 0]);
            }
            if ($arAccount) {
                $entry->items()->create(['account_id' => $arAccount->id, 'debit' => 0, 'credit' => $amountPaid]);
            }
        } else {
            // Debit AR, Credit Cash (Adjustment/Refund)
            $absAmount = abs($amountPaid);
            if ($arAccount) {
                $entry->items()->create(['account_id' => $arAccount->id, 'debit' => $absAmount, 'credit' => 0]);
            }
            if ($cashAccount) {
                $entry->items()->create(['account_id' => $cashAccount->id, 'debit' => 0, 'credit' => $absAmount]);
            }
        }
    }
    
    private function handleDiscountJournalEntry(\App\Models\JournalEntry $entry, float $discount, int $companyId): void
    {
        $arAccount = \App\Models\ChartOfAccount::withoutGlobalScopes()->firstOrCreate(
            ['name' => 'Accounts Receivable', 'company_id' => $companyId],
            ['code' => '1200', 'type' => 'asset', 'is_system' => true]
        );
        
        $discountAccount = \App\Models\ChartOfAccount::withoutGlobalScopes()->firstOrCreate(
            ['name' => 'Sales Discount', 'company_id' => $companyId],
            ['code' => '4001', 'type' => 'expense', 'is_system' => true]
        );
        
        $entry->items()->create([
            'account_id' => $discountAccount->id,
            'debit' => $discount,
            'credit' => 0,
        ]);
        
        if ($arAccount) {
            $entry->items()->create([
                'account_id' => $arAccount->id,
                'debit' => 0,
                'credit' => $discount,
            ]);
        }
    }
}

