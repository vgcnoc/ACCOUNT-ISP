<div class="line-row" data-line>
        <label class="field"><span>Deskripsi</span><input name="item_description[]" maxlength="180" required placeholder="Layanan internet bulanan"></label>
        <label class="field"><span>Jumlah</span><input aria-label="Jumlah" name="quantity[]" type="number" min="1" max="999" value="1" required></label>
        <label class="field"><span>Harga (Rp)</span><input aria-label="Harga satuan" name="price[]" type="number" min="1" max="999999999" required></label>
        <label class="field"><span>Pajak (%)</span><input aria-label="Pajak" name="rate[]" type="number" min="0" max="100" step="0.01" value="0" required></label>
        <button class="icon-button remove-line" type="button" data-remove-line aria-label="Hapus rincian">{!! icon('close', 16) !!}</button>
    </div>
