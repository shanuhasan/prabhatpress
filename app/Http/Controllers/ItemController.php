<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\OrderProduct;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * Particular / Items master.
 */
class ItemController extends Controller
{
    private const SORTS = [
        'name' => ['items.name', 'asc'],
        'rate' => ['items.rate', 'desc'],
        'orders' => ['orders_count', 'desc'],
        'amount' => ['total_amount', 'desc'],
        'last' => ['last_ordered', 'desc'],
        'deleted' => ['items.deleted_at', 'desc'],
    ];

    public function index(Request $request)
    {
        $showDeleted = $request->get('view') === 'deleted';

        $defaultSort = $showDeleted ? 'deleted' : 'name';
        $sort = array_key_exists($request->get('sort'), self::SORTS) ? $request->get('sort') : $defaultSort;
        $dir = in_array($request->get('dir'), ['asc', 'desc'], true) ? $request->get('dir') : self::SORTS[$sort][1];

        $items = $this->itemsQuery($request, $showDeleted)
            ->orderByRaw(self::SORTS[$sort][0] . ' IS NULL') // items never ordered go last
            ->orderBy(self::SORTS[$sort][0], $dir)
            ->orderBy('items.name');

        // Particulars typed in past orders that aren't linked to the master yet.
        $unlinked = OrderProduct::whereNull('item_id')
            ->where('particular', '!=', '')
            ->distinct()
            ->count('particular');

        $usage = $this->usageStats();
        $summary = Item::query()
            ->leftJoinSub($usage, 'u', 'u.item_id', '=', 'items.id')
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('SUM(items.status = 1) as active')
            ->selectRaw('SUM(items.status = 0) as inactive')
            ->selectRaw('SUM(items.status = 1 AND u.item_id IS NULL) as never_used')
            ->selectRaw('SUM(items.status = 1 AND items.rate IS NULL) as no_rate')
            ->first();

        return view('items.index', [
            'items' => $items->paginate(100)->withQueryString(),
            'summary' => $summary,
            'unlinked' => $unlinked,
            'showDeleted' => $showDeleted,
            'deletedCount' => Item::onlyTrashed()->count(),
            'sort' => $sort,
            'dir' => $dir,
        ]);
    }

    /** Orders, qty, amount and last order date per item, over all orders. */
    private function usageStats()
    {
        return DB::table('order_products as op')
            ->join('orders as o', 'o.id', '=', 'op.order_id')
            ->whereNotNull('op.item_id')
            ->groupBy('op.item_id')
            ->select('op.item_id')
            ->selectRaw('COUNT(DISTINCT op.order_id) as orders_count')
            ->selectRaw('COALESCE(SUM(op.qty), 0) as total_qty')
            ->selectRaw('COALESCE(SUM(op.amount), 0) as total_amount')
            ->selectRaw('MAX(o.created_at) as last_ordered');
    }

    private function itemsQuery(Request $request, bool $showDeleted)
    {
        $q = Item::query()
            ->leftJoinSub($this->usageStats(), 'u', 'u.item_id', '=', 'items.id')
            ->select('items.*', 'u.orders_count', 'u.total_qty', 'u.total_amount', 'u.last_ordered');

        if ($showDeleted) {
            $q->onlyTrashed();
        }

        if ($request->filled('keyword')) {
            $q->where('items.name', 'like', '%' . Item::normalizeName($request->get('keyword')) . '%');
        }

        if (!$showDeleted && in_array((string) $request->get('status'), ['0', '1'], true)) {
            $q->where('items.status', (int) $request->get('status'));
        }

        switch ($request->get('usage')) {
            case 'never':
                $q->whereNull('u.item_id');
                break;
            case 'recent':
                $q->where('u.last_ordered', '>=', now()->subDays(90));
                break;
            case 'idle':
                $q->where('u.last_ordered', '<', now()->subDays(90));
                break;
            case 'no_rate':
                $q->whereNull('items.rate');
                break;
        }

        return $q;
    }

    /** Switch Active / Inactive straight from the list. */
    public function toggle($id, Request $request)
    {
        $item = Item::find($id);
        if (empty($item)) {
            return redirect()->back()->with('error', 'Item not found.');
        }

        $item->update(['status' => $item->status == Item::ACTIVE ? Item::INACTIVE : Item::ACTIVE]);

        return redirect()->back()->with('success', $item->status == Item::ACTIVE
            ? "\"{$item->name}\" is active again and shows in new orders."
            : "\"{$item->name}\" is inactive and hidden from new orders. Old orders are not changed.");
    }

    public function create()
    {
        return view('items.create', [
            'item' => new Item(['status' => Item::ACTIVE]),
            'existingNames' => $this->existingNames(),
            'recentItems' => Item::orderByDesc('id')->limit(6)->get(['id', 'name', 'rate', 'status']),
        ]);
    }

    /** Every name in the list (deleted too), so the form can warn about duplicates while typing. */
    private function existingNames(?int $exceptId = null): array
    {
        return Item::withTrashed()
            ->when($exceptId, fn($q) => $q->where('id', '<>', $exceptId))
            ->get(['id', 'name', 'status', 'deleted_at'])
            ->map(fn($i) => [
                'name' => $i->name,
                'state' => $i->trashed() ? 'deleted' : ($i->status == Item::ACTIVE ? 'active' : 'inactive'),
            ])
            ->values()
            ->all();
    }

    public function store(Request $request)
    {
        $request->merge(['name' => Item::normalizeName($request->name)]);

        // Same name as a deleted item: bring that item back instead of failing.
        $trashed = Item::onlyTrashed()->where('name', $request->name)->first();

        $validator = Validator::make($request->all(), $this->rules($trashed?->id), $this->messages());

        if ($validator->fails()) {
            return Redirect::back()->withErrors($validator)->withInput();
        }

        if ($trashed) {
            $trashed->restore();
            $trashed->update([
                'rate' => $request->filled('rate') ? $request->rate : null,
                'status' => (int) $request->status,
                'deleted_by' => null,
            ]);
            $this->linkRowsByName($trashed);

            return redirect()->route('items.index')
                ->with('success', "\"{$trashed->name}\" was deleted earlier, so it has been restored with the new details.");
        }

        $item = Item::create([
            'name' => $request->name,
            'rate' => $request->filled('rate') ? $request->rate : null,
            'status' => (int) $request->status,
            'created_by' => Auth::id(),
        ]);

        $linked = $this->linkRowsByName($item);

        $message = "\"{$item->name}\" added." . ($linked ? " Linked to {$linked} existing order row(s)." : '');

        if ($request->input('after') === 'another') {
            return redirect()->route('items.create')
                ->with('success', $message . ' Add the next one.')
                ->withInput($request->only('status'));
        }

        return redirect()->route('items.index')->with('success', $message);
    }

    /**
     * Quick create from the order form (AJAX). Returns the item as JSON.
     * - New name: created (active).
     * - Name of a deleted item: restored.
     * - Name already active: returned as is, so the form just selects it.
     */
    public function quickStore(Request $request)
    {
        $request->merge(['name' => Item::normalizeName($request->name)]);

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'rate' => 'nullable|numeric|min:0',
        ], $this->messages());

        if ($validator->fails()) {
            return response()->json(['status' => false, 'errors' => $validator->errors()], 422);
        }

        $rate = $request->filled('rate') ? $request->rate : null;
        $item = Item::withTrashed()->where('name', $request->name)->first();
        $message = 'Item added.';

        if ($item && !$item->trashed()) {
            if ($item->status != Item::ACTIVE) {
                return response()->json([
                    'status' => false,
                    'errors' => ['name' => ['This item exists but is Inactive. Activate it from the Items page.']],
                ], 422);
            }
            $message = 'Item already exists, selected it.';
        } elseif ($item) {
            $item->restore();
            $item->update(['rate' => $rate, 'status' => Item::ACTIVE, 'deleted_by' => null]);
            $message = 'Item was deleted earlier, restored it.';
        } else {
            $item = Item::create([
                'name' => $request->name,
                'rate' => $rate,
                'status' => Item::ACTIVE,
                'created_by' => Auth::id(),
            ]);
        }

        return response()->json([
            'status' => true,
            'message' => $message,
            'item' => ['id' => $item->id, 'name' => $item->name, 'rate' => $item->rate],
        ]);
    }

    public function edit($id)
    {
        $item = Item::find($id);
        if (empty($item)) {
            return redirect()->route('items.index')->with('error', 'Item not found. It may have been deleted.');
        }

        $usage = DB::table('order_products as op')
            ->join('orders as o', 'o.id', '=', 'op.order_id')
            ->where('op.item_id', $item->id)
            ->selectRaw('COUNT(DISTINCT op.order_id) as orders_count')
            ->selectRaw('COALESCE(SUM(op.qty), 0) as total_qty')
            ->selectRaw('COALESCE(SUM(op.amount), 0) as total_amount')
            ->selectRaw('MIN(o.created_at) as first_ordered')
            ->selectRaw('MAX(o.created_at) as last_ordered')
            ->first();

        // rows saved with a different text than the current name (after a rename)
        $otherTexts = DB::table('order_products')
            ->where('item_id', $item->id)
            ->where('particular', '<>', $item->name)
            ->distinct()
            ->limit(5)
            ->pluck('particular');

        return view('items.edit', [
            'item' => $item,
            'usage' => $usage,
            'otherTexts' => $otherTexts,
            'existingNames' => $this->existingNames($item->id),
        ]);
    }

    public function update($id, Request $request)
    {
        $item = Item::find($id);
        if (empty($item)) {
            return redirect()->route('items.index')->with('error', 'Item not found. It may have been deleted.');
        }
        $request->merge(['name' => Item::normalizeName($request->name)]);

        $validator = Validator::make($request->all(), $this->rules($item->id), $this->messages());

        if ($validator->fails()) {
            return Redirect::back()->withErrors($validator)->withInput();
        }

        // Renaming only changes the master; rows already saved on orders
        // keep the text they were saved with.
        $item->update([
            'name' => $request->name,
            'rate' => $request->filled('rate') ? $request->rate : null,
            'status' => (int) $request->status,
        ]);

        return redirect()->route('items.index')->with('success', 'Item updated successfully.');
    }

    public function destroy($id, Request $request)
    {
        $item = Item::find($id);

        if (empty($item)) {
            $request->session()->flash('error', 'Item not found.');
            return response()->json(['status' => true, 'message' => 'Item not found.']);
        }

        // Soft delete only: the row stays, order rows keep their link and text.
        $item->deleted_by = Auth::id();
        $item->save();
        $item->delete();

        $request->session()->flash('success', "\"{$item->name}\" deleted. Old orders still show it as saved; you can restore it from Deleted items.");

        return response()->json(['status' => true, 'message' => 'Item deleted successfully.']);
    }

    /** Delete or restore the ticked items from the list. Same soft delete as destroy(). */
    public function bulk(Request $request)
    {
        $action = $request->input('action');
        $ids = array_filter(array_map('intval', (array) $request->input('ids', [])));
        $back = $action === 'restore' ? redirect()->route('items.index', ['view' => 'deleted']) : redirect()->back();

        if (!in_array($action, ['delete', 'restore'], true) || empty($ids)) {
            return $back->with('error', 'Select at least one item first.');
        }

        if ($action === 'delete') {
            $count = DB::transaction(function () use ($ids) {
                $items = Item::whereIn('id', $ids)->get();
                foreach ($items as $item) {
                    $item->deleted_by = Auth::id();
                    $item->save();
                    $item->delete();
                }
                return $items->count();
            });

            return $back->with('success', "{$count} " . \Illuminate\Support\Str::plural('item', $count) .
                ' deleted. Old orders still show them as saved; you can restore them from Deleted items.');
        }

        $count = DB::transaction(function () use ($ids) {
            $items = Item::onlyTrashed()->whereIn('id', $ids)->get();
            foreach ($items as $item) {
                $item->restore();
                $item->update(['deleted_by' => null]);
            }
            return $items->count();
        });

        return $back->with('success', "{$count} " . \Illuminate\Support\Str::plural('item', $count) . ' restored.');
    }

    public function restore($id, Request $request)
    {
        $item = Item::onlyTrashed()->find($id);

        if (empty($item)) {
            return redirect()->route('items.index', ['view' => 'deleted'])->with('error', 'Deleted item not found.');
        }

        $item->restore();
        $item->update(['deleted_by' => null]);

        return redirect()->route('items.index', ['view' => 'deleted'])
            ->with('success', "\"{$item->name}\" restored.");
    }

    /**
     * Add every particular used in past orders to the master (if missing)
     * and link those rows. The text on the orders is not changed.
     */
    public function importFromOrders(Request $request)
    {
        $names = OrderProduct::whereNull('item_id')
            ->where('particular', '!=', '')
            ->distinct()
            ->pluck('particular')
            ->map(fn($n) => Item::normalizeName($n))
            ->filter()
            ->unique();

        $created = 0;
        $linked = 0;

        DB::transaction(function () use ($names, &$created, &$linked) {
            foreach ($names as $name) {
                // withTrashed: a deleted item is linked but not brought back.
                $item = Item::withTrashed()->where('name', $name)->first();
                if (!$item) {
                    $item = Item::create([
                        'name' => mb_substr($name, 0, 255),
                        'status' => Item::ACTIVE,
                        'created_by' => Auth::id(),
                    ]);
                    $created++;
                }
                $linked += $this->linkRowsByName($item);
            }
        });

        return redirect()->route('items.index')->with(
            'success',
            "Import done: {$created} new item(s) added, {$linked} order row(s) linked."
        );
    }

    /** Link unlinked order rows whose text matches this item's name. */
    private function linkRowsByName(Item $item): int
    {
        return OrderProduct::whereNull('item_id')
            ->where('particular', $item->name)
            ->update(['item_id' => $item->id]);
    }

    private function rules(?int $ignoreId = null): array
    {
        return [
            'name' => ['required', 'string', 'max:255', Rule::unique('items', 'name')->ignore($ignoreId)],
            'rate' => 'nullable|numeric|min:0',
            'status' => 'required|in:0,1',
        ];
    }

    private function messages(): array
    {
        return [
            'name.required' => 'Item name is required.',
            'name.unique' => 'This item already exists (check Deleted items too).',
            'rate.numeric' => 'Enter the rate as a number.',
            'rate.min' => "Rate can't be negative.",
        ];
    }
}
