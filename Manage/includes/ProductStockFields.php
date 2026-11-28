<div>
  <label for="stock-availability" style="display: block; font-size: 13px; font-weight: 600; margin-bottom: 8px;">وضعیت موجودی *</label>
  <select id="stock-availability" name="stock_availability" required style="width: 100%; min-height: 44px; padding: 8px 12px; border-radius: 8px; border: 1px solid var(--line); background: var(--surface-2); color: var(--text);">
    <option value="">انتخاب وضعیت</option>
    <option value="available"<?= $stockAvailability === 'available' ? ' selected' : '' ?>>موجود</option>
    <option value="unavailable"<?= $stockAvailability === 'unavailable' ? ' selected' : '' ?>>ناموجود</option>
  </select>
</div>
<div>
  <label for="stock-quantity" style="display: block; font-size: 13px; font-weight: 600; margin-bottom: 8px;">تعداد در انبار (اختیاری)</label>
  <input type="number" id="stock-quantity" name="stock" min="0" max="4294967295" step="1" value="<?= htmlspecialchars($stockInput) ?>" aria-describedby="stock-hint" style="width: 100%; min-height: 44px; padding: 8px 12px; border-radius: 8px; border: 1px solid var(--line); background: var(--surface-2); color: var(--text);">
  <small id="stock-hint" style="display: block; margin-top: 6px; color: var(--muted);">برای کالای موجود، تعداد مثبت وارد کنید یا برای فروش بدون شمارش خالی بگذارید. برای کالای ناموجود، تعداد را خالی یا صفر بگذارید.</small>
</div>
