<div class="modal-header">
    <h5 class="modal-title" id="exampleModalLabel">Adjust Stock</h5>
    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
        <span aria-hidden="true">&times;</span>
    </button>
</div>

<form action="{{ route('usoms.stock.adjustment') }}" method="POST">
    @csrf
    <input type="hidden" name="product_id" value="{{ $product->id }}">
    <div class="modal-body">
        <div class="form-group row">
            <label class="col-md-3 col-form-label">Product Name</label>
            <div class="col-md-9">
                <input type="text" class="form-control" value="{{ $product->getTranslation('name') }}" readonly>
            </div>
        </div>
        <div class="form-group row">
            <label class="col-md-3 col-form-label">Current Stock</label>
            <div class="col-md-9">
                <input type="number" class="form-control" value="{{ $product->stocks->count() > 0 ? $product->stocks->sum('qty') : $product->current_stock }}" readonly>
            </div>
        </div>
        <div class="form-group row">
            <label class="col-md-3 col-form-label">Adjustment Type <span class="text-danger">*</span></label>
            <div class="col-md-9">
                <select class="form-control aiz-selectpicker" name="type" id="adjustment_type" required>
                    <option value="damage_adjustment">Damage / Loss</option>
                    <option value="manual_correction">Manual Correction</option>
                </select>
            </div>
        </div>
        <div class="form-group row">
            <label class="col-md-3 col-form-label" id="qty_label">Quantity</label>
            <div class="col-md-9">
                <input type="number" class="form-control" name="qty" id="qty_input" required>
                <small class="text-muted" id="qty_help"></small>
            </div>
        </div>
        <div class="form-group row">
            <label class="col-md-3 col-form-label">Reason</label>
            <div class="col-md-9">
                <textarea class="form-control" name="reason" rows="3" placeholder="Optional reason for this adjustment"></textarea>
            </div>
        </div>
    </div>
    <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
        <button type="submit" class="btn btn-warning">Update Stock</button>
    </div>
</form>

<script>
    $(document).ready(function(){
        $('.aiz-selectpicker').selectpicker();
        
        $('#adjustment_type').on('change', function() {
            var type = $(this).val();
            if(type == 'damage_adjustment') {
                $('#qty_label').text('Damaged Qty');
                $('#qty_input').attr('placeholder', 'e.g. 5');
                $('#qty_help').text('Enter the number of damaged items. This will be subtracted from stock.');
            } else {
                $('#qty_label').text('Actual Physical Stock');
                $('#qty_input').attr('placeholder', 'e.g. 100');
                $('#qty_help').text('Enter the exact number of items currently in stock. Stock will be updated to match this.');
            }
        }).trigger('change');
    });
</script>
