<div class="modal fade" id="modal-form" tabindex="-1" role="dialog" aria-labelledby="modal-form-title" aria-hidden="true" data-backdrop="static">
    <div class="modal-dialog">
        <div class="modal-content">
            <form id="form-item" method="post" enctype="multipart/form-data">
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
                        <div class="col-sm-8">
                            <div class="form-group">
                                <label for="name">Product Name</label>
                                <input type="text" class="form-control" id="name" name="name" minlength="2" maxlength="255" required>
                                <span class="help-block with-errors"></span>
                            </div>
                        </div>
                        <div class="col-sm-4">
                            <div class="form-group">
                                <label for="sku">SKU / Code</label>
                                <input type="text" class="form-control" id="sku" name="sku" maxlength="64" placeholder="e.g. SKU-1001">
                                <span class="help-block with-errors"></span>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-sm-4">
                            <div class="form-group">
                                <label for="price">Unit Price</label>
                                <input type="number" class="form-control" id="price" name="price" min="0" step="1" required>
                                <span class="help-block with-errors"></span>
                            </div>
                        </div>
                        <div class="col-sm-4">
                            <div class="form-group">
                                <label for="qty">Quantity</label>
                                <input type="number" class="form-control" id="qty" name="qty" min="0" step="1" required>
                                <span class="help-block with-errors"></span>
                            </div>
                        </div>
                        <div class="col-sm-4">
                            <div class="form-group">
                                <label for="unit">Unit</label>
                                <input type="text" class="form-control" id="unit" name="unit" maxlength="32" value="pcs" placeholder="pcs, box, kg">
                                <span class="help-block with-errors"></span>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-sm-7">
                            <div class="form-group">
                                <label for="category_id">Category</label>
                                <select name="category_id" id="category_id" class="form-control" required>
                                    <option value="">Select category...</option>
                                    @foreach($category as $id => $name)
                                        <option value="{{ $id }}">{{ $name }}</option>
                                    @endforeach
                                </select>
                                <span class="help-block with-errors"></span>
                            </div>
                        </div>
                        <div class="col-sm-5">
                            <div class="form-group">
                                <label for="reorder_level">Reorder Point</label>
                                <input type="number" class="form-control" id="reorder_level" name="reorder_level" min="0" step="1" value="5" required>
                                <span class="help-block with-errors"></span>
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="image">Image (JPG, PNG, WebP &middot; max 2 MB)</label>
                        <input type="file" class="form-control" id="image" name="image" accept="image/jpeg,image/png,image/webp">
                        <span class="help-block with-errors"></span>
                        <div id="image-preview-wrap" class="ims-preview-wrap hidden">
                            <img id="image-preview" src="" alt="Product image preview" class="ims-thumb" width="64" height="64">
                        </div>
                        <div id="remove-image-wrap" class="checkbox hidden" style="margin-top: 6px;">
                            <label for="remove_image">
                                <input type="checkbox" id="remove_image" name="remove_image" value="1">
                                Remove current image
                            </label>
                        </div>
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
