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
    public function index(Request $request)
    {
        $showDeleted = $request->get('view') === 'deleted';

        $items = Item::withCount('orderProducts')->orderBy('name');
        if ($showDeleted) {
            $items->onlyTrashed()->reorder('deleted_at', 'desc');
        }

        if (!empty($request->get('keyword'))) {
            $items->where('name', 'like', '%' . $request->get('keyword') . '%');
        }

        if (!$showDeleted && $request->filled('status')) {
            $items->where('status', (int) $request->get('status'));
        }

        // Particulars typed in past orders that aren't linked to the master yet.
        $unlinked = OrderProduct::whereNull('item_id')
            ->where('particular', '!=', '')
            ->distinct()
            ->count('particular');

        return view('items.index', [
            'items' => $items->paginate(100)->withQueryString(),
            'unlinked' => $unlinked,
            'showDeleted' => $showDeleted,
            'deletedCount' => Item::onlyTrashed()->count(),
        ]);
    }

    public function create()
    {
        return view('items.create', ['item' => new Item(['status' => Item::ACTIVE])]);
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

        return redirect()->route('items.index')->with(
            'success',
            'Item added successfully.' . ($linked ? " Linked to {$linked} existing order row(s)." : '')
        );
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
        $item = Item::findOrFail($id);

        return view('items.edit', compact('item'));
    }

    public function update($id, Request $request)
    {
        $item = Item::findOrFail($id);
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
        ];
    }
}
