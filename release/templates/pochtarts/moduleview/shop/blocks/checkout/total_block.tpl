<input type="hidden" name="license_agree" value="1">
<div class="cart-data">
    <div class="cart-info">
        <div class="info-top">{t}Итого:{/t}</div>
        <div class="summ">{$cart_data.total_without_delivery}</div>
    </div>
    <div class="cart-info">
        <div class="info-top">{t}Комиссия платёжной системы:{/t}</div>
        <div class="summ">{$cart_data.payment_commission.cost}</div>
    </div>
</div>
<div class="cart-actions">
    <button type="submit" class="bttn-accent touchable" id="submit-checkout">{t}Оформить заказ{/t}</button>
</div>

