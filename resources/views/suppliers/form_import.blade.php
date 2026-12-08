<div class="modal fade" id="modal-import" tabindex="-1" role="dialog" aria-labelledby="modal-import-title" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="{{ route('import.suppliers') }}" method="post" enctype="multipart/form-data">
                @csrf
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                    <h3 class="modal-title" id="modal-import-title">Import Suppliers</h3>
                </div>
                <div class="modal-body">
                    <p style="font-size: 13px; color: var(--ims-text-subtle); margin-bottom: 14px;">
                        Upload an Excel spreadsheet (<code>.xls</code> or <code>.xlsx</code>) with header columns:
                        <code>name</code>, <code>address</code>, <code>email</code>, <code>phone</code>.
                        Existing emails are updated in place.
                    </p>
                    <div class="form-group">
                        <label for="suppliers-import-file">Spreadsheet File</label>
                        <input type="file" id="suppliers-import-file" name="file" class="form-control" accept=".xls,.xlsx" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default pull-left" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="fa fa-upload"></i> Import</button>
                </div>
            </form>
        </div>
    </div>
</div>
