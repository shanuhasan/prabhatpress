@extends('layouts.app')
@section('title', 'Items')
@section('items', 'active')
@section('content')
    <section class="content-header">
        <div class="container-fluid my-2">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1>Items / Particulars</h1>
                </div>
                <div class="col-sm-6 text-right">
                    <a href="{{ route('items.create') }}" class="btn btn-primary"><i class="fas fa-plus mr-1"></i> New
                        Item</a>
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            @include('message')

            <div class="btn-group mb-3" role="group" aria-label="Items view">
                <a href="{{ route('items.index') }}"
                    class="btn {{ $showDeleted ? 'btn-default' : 'btn-primary' }}">All items</a>
                <a href="{{ route('items.index', ['view' => 'deleted']) }}"
                    class="btn {{ $showDeleted ? 'btn-primary' : 'btn-default' }}">
                    <i class="fas fa-trash-restore mr-1"></i> Deleted items ({{ $deletedCount }})
                </a>
            </div>

            @if ($unlinked > 0 && !$showDeleted)
                <div class="alert alert-warning d-flex flex-wrap align-items-center justify-content-between">
                    <span class="mr-3 mb-1">
                        <strong>{{ $unlinked }}</strong> particular name(s) used in past orders aren't in this list yet.
                        Importing adds them here. Old orders are not changed.
                    </span>
                    <form action="{{ route('items.import') }}" method="post" class="mb-1"
                        onsubmit="return confirm('Add {{ $unlinked }} particular(s) from past orders to the Items list?');">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-warning">
                            <i class="fas fa-file-import mr-1"></i> Import from old orders
                        </button>
                    </form>
                </div>
            @endif

            <div class="card">
                <form action="" method="get">
                    @if ($showDeleted)
                        <input type="hidden" name="view" value="deleted">
                    @endif
                    <div class="card-header d-flex flex-wrap align-items-center" style="gap:.5rem">
                        <div class="input-group" style="max-width: 280px;">
                            <input type="text" value="{{ Request::get('keyword') }}" name="keyword" class="form-control"
                                placeholder="Search items">
                            <div class="input-group-append">
                                <button type="submit" class="btn btn-default"><i class="fas fa-search"></i></button>
                            </div>
                        </div>
                        @unless ($showDeleted)
                            <select name="status" class="form-control" style="max-width: 160px;"
                                onchange="this.form.submit()">
                                <option value="">All statuses</option>
                                <option value="1" {{ Request::get('status') === '1' ? 'selected' : '' }}>Active</option>
                                <option value="0" {{ Request::get('status') === '0' ? 'selected' : '' }}>Inactive
                                </option>
                            </select>
                        @endunless
                        @if (Request::get('keyword') || Request::filled('status'))
                            <a href="{{ route('items.index', $showDeleted ? ['view' => 'deleted'] : []) }}"
                                class="btn btn-default">Reset</a>
                        @endif
                        <span class="ml-auto text-muted small">{{ $items->total() }} item(s)</span>
                    </div>
                </form>

                <div class="card-body table-responsive p-0">
                    <table class="table table-hover text-nowrap">
                        <thead>
                            <tr>
                                <th width="60">#</th>
                                <th>Name</th>
                                <th>Default rate</th>
                                <th>Used in orders</th>
                                <th>{{ $showDeleted ? 'Deleted' : 'Status' }}</th>
                                <th width="{{ $showDeleted ? 120 : 100 }}">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($items as $item)
                                <tr>
                                    <td>{{ $items->firstItem() + $loop->index }}</td>
                                    <td class="font-weight-bold">{{ $item->name }}</td>
                                    <td>{{ $item->rate !== null ? money($item->rate) : '—' }}</td>
                                    <td>{{ $item->order_products_count }}</td>
                                    @if ($showDeleted)
                                        <td>
                                            <span class="badge badge-danger">Deleted</span>
                                            <small class="text-muted ml-1">
                                                {{ $item->deleted_at->format('d-m-Y') }}
                                                @if ($item->deleted_by)
                                                    by {{ getUserName($item->deleted_by) }}
                                                @endif
                                            </small>
                                        </td>
                                        <td>
                                            <form action="{{ route('items.restore', $item->id) }}" method="post"
                                                class="d-inline">
                                                @csrf
                                                <button type="submit" class="btn btn-sm btn-success">
                                                    <i class="fas fa-undo mr-1"></i> Restore
                                                </button>
                                            </form>
                                        </td>
                                    @else
                                        <td>
                                            @if ($item->status == 1)
                                                <span class="badge badge-success">Active</span>
                                            @else
                                                <span class="badge badge-danger">Inactive</span>
                                            @endif
                                        </td>
                                        <td>
                                            <a href="{{ route('items.edit', $item->id) }}" class="mr-2"
                                                title="Edit">
                                                <i class="fas fa-pen"></i>
                                            </a>
                                            <a href="javascript:void(0)" class="text-danger" title="Delete"
                                                onclick="deleteItem({{ $item->id }}, {{ $item->order_products_count }})">
                                                <i class="fas fa-trash-alt"></i>
                                            </a>
                                        </td>
                                    @endif
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" align="center">Record Not Found</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="card-footer clearfix">
                    {{ $items->links('pagination::bootstrap-5') }}
                </div>
            </div>
        </div>
    </section>
@endsection

@section('script')
    <script>
        function deleteItem(id, used) {
            var msg = 'Delete this item? It will be hidden from the list and from new orders, and can be restored later from Deleted items.' +
                (used > 0 ? '\n\nIt is used in ' + used + ' order row(s); those orders will still show it as saved.' : '');
            if (!confirm(msg)) return;

            $.ajax({
                url: "{{ route('items.delete', 'ID') }}".replace('ID', id),
                type: 'delete',
                dataType: 'json',
                success: function(response) {
                    if (response['status']) {
                        window.location.href = "{{ route('items.index') }}";
                    }
                }
            });
        }
    </script>
@endsection
