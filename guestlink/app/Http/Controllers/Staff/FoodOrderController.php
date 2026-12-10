<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\FoodCategory;
use App\Models\FoodItem;
use App\Models\FoodOrder;
use App\Models\FoodOrderStatusLog;
use Illuminate\Http\Request;

class FoodOrderController extends Controller
{
    private function isFoodRestrictedRole(): bool
    {
        $user = auth()->user();
        return $user
            && $user->roles()->exists()
            && $user->hasAnyRole(['maintenance', 'maintenance_supervisor', 'housekeeping'])
            && !$user->hasAnyRole(['admin', 'owner', 'front_desk', 'restaurant']);
    }

    public function overview()
    {
        if ($this->isFoodRestrictedRole()) {
            return redirect()->route('dashboard')
                ->with('error', 'Kitchen Overview is restricted to Restaurant, Front Desk, and Admin personnel.');
        }

        \App\Services\StatusProgressionService::runAutoProgression();

        $todayStart = now()->startOfDay();

        $kpiRow = FoodOrder::selectRaw("
            COALESCE(SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END), 0) AS pending_orders,
            COALESCE(SUM(CASE WHEN status IN ('confirmed', 'preparing') THEN 1 ELSE 0 END), 0) AS preparing_orders,
            COALESCE(SUM(CASE WHEN status = 'ready' THEN 1 ELSE 0 END), 0) AS ready_orders,
            COALESCE(SUM(CASE WHEN status = 'delivered' AND updated_at >= ? THEN 1 ELSE 0 END), 0) AS delivered_today,
            COALESCE(SUM(CASE WHEN status = 'delivered' AND updated_at >= ? THEN total_amount ELSE 0 END), 0) AS revenue_today,
            COALESCE(SUM(CASE WHEN created_at >= ? THEN 1 ELSE 0 END), 0) AS orders_today,
            COUNT(*) AS all_orders_count
        ", [$todayStart, $todayStart, $todayStart])->first();

        $menuRow = FoodItem::selectRaw("
            COUNT(*) AS total_dishes,
            COALESCE(SUM(CASE WHEN is_available = 1 THEN 1 ELSE 0 END), 0) AS in_stock,
            COALESCE(SUM(CASE WHEN is_available = 0 THEN 1 ELSE 0 END), 0) AS sold_out
        ")->first();

        $kitchenStats = [
            'pending_orders'   => (int) ($kpiRow->pending_orders ?? 0),
            'preparing_orders' => (int) ($kpiRow->preparing_orders ?? 0),
            'ready_orders'     => (int) ($kpiRow->ready_orders ?? 0),
            'delivered_today'  => (int) ($kpiRow->delivered_today ?? 0),
            'revenue_today'    => (float) ($kpiRow->revenue_today ?? 0),
            'orders_today'     => (int) ($kpiRow->orders_today ?? 0),
            'all_orders_count' => (int) ($kpiRow->all_orders_count ?? 0),
            'total_dishes'     => (int) ($menuRow->total_dishes ?? 0),
            'in_stock'         => (int) ($menuRow->in_stock ?? 0),
            'sold_out'         => (int) ($menuRow->sold_out ?? 0),
        ];

        $activeOrders = FoodOrder::with(['room', 'orderItems.foodItem'])
            ->whereNotIn('status', ['delivered', 'cancelled'])
            ->latest()
            ->take(10)
            ->get();

        $recentOrders = $activeOrders->isNotEmpty()
            ? $activeOrders
            : FoodOrder::with(['room', 'orderItems.foodItem'])->latest()->take(8)->get();

        $showingHistoricalFallback = $activeOrders->isEmpty() && $recentOrders->isNotEmpty();

        $soldOutItems = FoodItem::with('category')
            ->where('is_available', false)
            ->orderBy('name')
            ->get();

        return view('staff.food.overview', compact(
            'kitchenStats',
            'recentOrders',
            'showingHistoricalFallback',
            'soldOutItems'
        ));
    }

    public function index(Request $request)
    {
        if ($this->isFoodRestrictedRole()) {
            return redirect()->route('dashboard')
                ->with('error', 'Food Orders & Kitchen Queue are restricted to Restaurant, Front Desk, and Admin personnel.');
        }

        \App\Services\StatusProgressionService::runAutoProgression();

        $period = $request->input('period', 'today');
        if (!in_array($period, ['today', 'weekly', 'monthly', 'all'], true)) {
            $period = 'today';
        }

        $todayStart   = now()->startOfDay();
        $weeklyStart  = now()->subDays(6)->startOfDay();
        $monthlyStart = now()->subDays(29)->startOfDay();

        // Single aggregate query for Today / Weekly / Monthly / All Time counts
        $periodRow = FoodOrder::selectRaw(
            "COUNT(*) as all_count,
             SUM(CASE WHEN created_at >= ? OR status NOT IN ('delivered','cancelled') THEN 1 ELSE 0 END) as today_count,
             SUM(CASE WHEN created_at >= ? THEN 1 ELSE 0 END) as weekly_count,
             SUM(CASE WHEN created_at >= ? THEN 1 ELSE 0 END) as monthly_count",
            [$todayStart, $weeklyStart, $monthlyStart]
        )->first();

        $periodCounts = [
            'today'   => (int) ($periodRow->today_count ?? 0),
            'weekly'  => (int) ($periodRow->weekly_count ?? 0),
            'monthly' => (int) ($periodRow->monthly_count ?? 0),
            'all'     => (int) ($periodRow->all_count ?? 0),
        ];

        $query = FoodOrder::with(['room', 'orderItems.foodItem', 'processedBy']);

        // Apply period filter (when searching explicitly by Ref/Room across history, still respects chosen tab)
        if ($period === 'today') {
            $query->where(function ($q) use ($todayStart) {
                $q->where('created_at', '>=', $todayStart)
                  ->orWhereNotIn('status', ['delivered', 'cancelled']);
            });
        } elseif ($period === 'weekly') {
            $query->where('created_at', '>=', $weeklyStart);
        } elseif ($period === 'monthly') {
            $query->where('created_at', '>=', $monthlyStart);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('reference_number', 'like', "%{$search}%")
                  ->orWhere('guest_name', 'like', "%{$search}%")
                  ->orWhere('notes', 'like', "%{$search}%")
                  ->orWhereHas('room', fn($r) => $r->where('room_number', 'like', "%{$search}%"))
                  ->orWhereHas('orderItems.foodItem', fn($f) => $f->where('name', 'like', "%{$search}%"));
            });
        }

        $periodTotalRevenue = (float) (clone $query)->where('status', '!=', 'cancelled')->sum('total_amount');
        $orders = $query->latest()->paginate(15)->withQueryString();

        return view('staff.food.orders', compact('orders', 'period', 'periodCounts', 'periodTotalRevenue'));
    }

    public function show(FoodOrder $foodOrder)
    {
        if ($this->isFoodRestrictedRole()) {
            return redirect()->route('dashboard')
                ->with('error', 'Food Orders & Kitchen Queue are restricted to Restaurant, Front Desk, and Admin personnel.');
        }

        \App\Services\StatusProgressionService::runAutoProgression();
        $foodOrder->refresh();
        $foodOrder->load(['room', 'orderItems.foodItem', 'processedBy', 'statusLogs.changedBy']);
        return view('staff.food.order-detail', compact('foodOrder'));
    }

    protected function ensureCanManageFood(): void
    {
        $user = auth()->user();
        if ($user && $user->roles()->exists()) {
            if (
                $user->hasAnyRole(['maintenance', 'maintenance_supervisor', 'housekeeping']) &&
                !$user->hasAnyRole(['admin', 'owner', 'front_desk', 'restaurant'])
            ) {
                abort(403, 'Maintenance and Housekeeping personnel cannot modify food orders or dining menu items.');
            }
        }
    }

    public function updateStatus(Request $request, FoodOrder $foodOrder)
    {
        $this->ensureCanManageFood();

        $validated = $request->validate([
            'status' => 'required|in:pending,confirmed,preparing,ready,delivered,cancelled',
            'notes'  => 'nullable|string|max:500',
        ]);

        $newStatus = $validated['status'];

        $txError = \Illuminate\Support\Facades\DB::transaction(function () use ($foodOrder, $newStatus, $validated) {
            $foodOrder->refresh();
            $oldStatus = $foodOrder->status;

            // Strict Forward-Only & Terminal-Lock Policy (verified atomically inside write transaction)
            $check = \App\Services\StatusProgressionService::canTransitionFoodOrder($oldStatus, $newStatus);
            if (!$check['allowed']) {
                return $check['error'];
            }

            $foodOrder->update([
                'status'       => $newStatus,
                'processed_by' => auth()->id(),
            ]);

            // Prevent duplicate logs like Pending -> Pending unless there is a meaningful note
            if ($oldStatus !== $newStatus) {
                FoodOrderStatusLog::create([
                    'food_order_id' => $foodOrder->id,
                    'from_status'   => $oldStatus,
                    'to_status'     => $newStatus,
                    'notes'         => $validated['notes'] ?? ($newStatus === 'delivered' ? 'Delivery confirmed & order completed (locked).' : null),
                    'changed_by'    => auth()->id(),
                ]);
            } elseif (!empty($validated['notes'])) {
                FoodOrderStatusLog::create([
                    'food_order_id' => $foodOrder->id,
                    'from_status'   => $oldStatus,
                    'to_status'     => $newStatus,
                    'notes'         => $validated['notes'],
                    'changed_by'    => auth()->id(),
                ]);
            }

            return null;
        });

        if ($txError !== null) {
            return back()->with('error', $txError);
        }

        $msg = $newStatus === 'delivered'
            ? 'Order marked as Delivered & Completed (permanently locked).'
            : 'Order status updated.';

        return back()->with('success', $msg);
    }

    // Menu Management
    public function menuIndex()
    {
        if ($this->isFoodRestrictedRole()) {
            return redirect()->route('dashboard')
                ->with('error', 'Times Square Menu management is restricted to Restaurant, Front Desk, and Admin personnel.');
        }

        $categories = FoodCategory::with('foodItems')->get();
        return view('staff.food.menu', compact('categories'));
    }

    private function safeUploadExtension(\Illuminate\Http\UploadedFile $file): string
    {
        return match ($file->getMimeType()) {
            'image/png'  => 'png',
            'image/webp' => 'webp',
            default      => 'jpg',
        };
    }

    public function menuStore(Request $request)
    {
        $this->ensureCanManageFood();

        $validated = $request->validate([
            'food_category_id' => 'required|exists:food_categories,id',
            'name'             => 'required|string|max:100',
            'description'      => 'nullable|string|max:300',
            'price'            => 'required|numeric|min:0',
            'is_available'     => 'boolean',
            'image'            => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
        ]);

        if ($request->hasFile('image')) {
            $dir = public_path('uploads/menu');
            if (!is_dir($dir)) {
                mkdir($dir, 0755, true);
            }
            $file = $request->file('image');
            $filename = 'dish_' . time() . '_' . uniqid() . '.' . $this->safeUploadExtension($file);
            $file->move($dir, $filename);
            $validated['image'] = 'uploads/menu/' . $filename;
        } else {
            unset($validated['image']);
        }

        FoodItem::create($validated);
        return back()->with('success', 'Food item added.');
    }

    public function menuUpdate(Request $request, FoodItem $foodItem)
    {
        $this->ensureCanManageFood();

        $validated = $request->validate([
            'name'         => 'required|string|max:100',
            'description'  => 'nullable|string|max:300',
            'price'        => 'required|numeric|min:0',
            'is_available' => 'boolean',
            'image'        => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
        ]);

        if ($request->has('is_available')) {
            $validated['is_available'] = $request->boolean('is_available');
        }

        if ($request->hasFile('image')) {
            $dir = public_path('uploads/menu');
            if (!is_dir($dir)) {
                mkdir($dir, 0755, true);
            }
            $oldImage = $foodItem->image;
            $file = $request->file('image');
            $filename = 'dish_' . time() . '_' . uniqid() . '.' . $this->safeUploadExtension($file);
            $file->move($dir, $filename);
            $validated['image'] = 'uploads/menu/' . $filename;

            if ($oldImage && str_starts_with($oldImage, 'uploads/menu/') && file_exists(public_path($oldImage))) {
                @unlink(public_path($oldImage));
            }
        } else {
            unset($validated['image']);
        }

        $foodItem->update($validated);
        return back()->with('success', 'Food item updated.');
    }

    public function menuToggle(FoodItem $foodItem)
    {
        $this->ensureCanManageFood();

        $foodItem->update(['is_available' => !$foodItem->is_available]);
        return back()->with('success', 'Food item availability updated.');
    }

    public function menuDestroy(FoodItem $foodItem)
    {
        $this->ensureCanManageFood();

        if ($foodItem->orderItems()->exists()) {
            return back()->with('error', "Cannot delete '{$foodItem->name}' because it is referenced by existing dining orders/folios. Toggle its availability off instead.");
        }

        if ($foodItem->image && str_starts_with($foodItem->image, 'uploads/menu/') && file_exists(public_path($foodItem->image))) {
            @unlink(public_path($foodItem->image));
        }

        $foodItem->delete();
        return back()->with('success', 'Food item removed from menu.');
    }
}
