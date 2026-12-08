<div class="modal fade" id="modal-form" tabindex="-1" role="dialog" aria-labelledby="modal-form-title" aria-hidden="true" data-backdrop="static">
    <div class="modal-dialog">
        <div class="modal-content">
            <form id="form-item" method="post">
                @csrf
                @method('POST')
                <input type="hidden" id="id" name="id">

                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                    <h3 class="modal-title" id="modal-form-title"></h3>
                </div>

                <div class="modal-body">
                    <div class="alert alert-danger ims-form-alert hidden" role="alert"></div>

                    <div class="row">
                        <div class="col-sm-6">
                            <div class="form-group">
                                <label for="reference_no">Reference # (optional)</label>
                                <input type="text" class="form-control" id="reference_no" name="reference_no" maxlength="64" placeholder="Auto: SO-00001">
                                <span class="help-block with-errors"></span>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="form-group">
                                <label for="date">Date</label>
                                <input type="date" class="form-control" id="date" name="date" required>
                                <span class="help-block with-errors"></span>
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="product_id">Product</label>
                        <select name="product_id" id="product_id" class="form-control" required>
                            <option value="">Select product...</option>
                            @foreach($products as $p)
                                <option value="{{ $p->id }}" data-price="{{ $p->price }}" data-sku="{{ $p->sku ?? '' }}">
                                    {{ $p->name }}{{ $p->sku ? ' ['.$p->sku.']' : '' }} (In stock: {{ $p->qty }} {{ $p->unit ?: 'pcs' }})
                                </option>
                            @endforeach
                        </select>
                        <span class="help-block with-errors"></span>
                    </div>

                    <div class="form-group">
                        <label for="customer_id">Customer</label>
                        <select name="customer_id" id="customer_id" class="form-control" required>
                            <option value="">Select customer...</option>
                            @foreach($customers as $id => $name)
                                <option value="{{ $id }}">{{ $name }}</option>
                            @endforeach
                        </select>
                        <span class="help-block with-errors"></span>
                    </div>

                    <div class="row">
                        <div class="col-sm-4">
                            <div class="form-group">
                                <label for="qty">Quantity</label>
                                <input type="number" class="form-control" id="qty" name="qty" min="1" step="1" required>
                                <span class="help-block with-errors"></span>
                            </div>
                        </div>
                        <div class="col-sm-4">
                            <div class="form-group">
                                <label for="unit_price">Unit Price</label>
                                <input type="number" class="form-control" id="unit_price" name="unit_price" min="0" step="1">
                                <span class="help-block with-errors"></span>
                            </div>
                        </div>
                        <div class="col-sm-4">
                            <div class="form-group">
                                <label>Line Total</label>
                                <div class="form-control ims-num" style="background: var(--ims-surface-muted); font-weight: 600;" id="line-total-display">0</div>
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="notes">Notes (optional)</label>
                        <input type="text" class="form-control" id="notes" name="notes" maxlength="1000" placeholder="Shipment tracking, PO ref, or delivery note">
                        <span class="help-block with-errors"></span>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-default pull-left" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save</button>
                </div>
            </form>
        </div>
    </div>
</div>
