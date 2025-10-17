{$current_affiliate = \Affiliate\Model\AffiliateApi::getCurrentAffiliate()}
{$parent_affiliate = $current_affiliate->getParentAffiliate()}
{$period_for_pay = $current_affiliate->getPeriodForPay()}
{$user = $order->getUser()}
{if $period_for_pay == 0}
    {$end = $smarty.now + (7 * 24 * 60 * 60)}
{else}
    {$end = $smarty.now + ($period_for_pay * 24 * 60 * 60)}
{/if}
{$reception = $order->getReception()}
{if !$current_affiliate['can_payment']}
    <main class="for-print">
        <div class="print-container">
            <p class="bill-header"><b>ВНИМАНИЕ: {$end|date_format:'%d.%m.%Y'}<br>
                ЗАКАЗ АННУЛИРУЕТСЯ и <br>
                ОПЛАТЕ НЕ ПОДЛЕЖИТ !!!
            </b></p>
            <p>Заказ № {$order['order_num']}</p>
            <p>Дата: {$order['dateof']|date_format: '%d.%m.%Y'}г.</p>
            <p>Получатель: {$reception['fio']}</p>
            <p>Дата рождения: {$reception['dateofbirth']|date_format: '%d.%m.%Y'}г.</p>
            <p>Учреждение: {$parent_affiliate['title']}, {$current_affiliate['title']}</p>
            {$orderdata = $cart->getOrderData()}
            <p>>Итого: {$orderdata.total_cost_noformat} р.</p>
            <p class="bill-footer"><b>Чек приложите к заявлению в<br> 
                Бухгалтерию.</b></p>
            <p>В случае, если оплата заказа будет после указанного числа, организация оставляет за собой право, на замену отсутствующего товара другим товаром.</p>
            <p class="bill-footer"><b>Спасибо за покупку!</b></p>
        </div>
    </main>
{/if}
<main class="full-page">
    {include file="%pochtarts%/location.tpl"}

    <div class="content-wrapper">
        <div class="header">
            <div class="header-top">
                <div class="ht-name">
                    <h1 class="success"><i class="mdi mdi-check-circle page-icon"></i> Заказ успешно оформлен</h1>
                </div>
                <div class="ht-right">
                    <div class="logo"></div>
                </div>
            </div>
            <div class="header-bottom">
                <div class="conditions">
                    <div class="condition">
                        Получатель: <strong>{$reception['fio']}</strong>
                    </div>
                    <div class="condition">
                        Д/Р: <strong>{$reception['dateofbirth']|date_format: '%d.%m.%Y'}г.</strong>
                    </div>
                    <div class="condition">
                        Учреждение: <strong>{$parent_affiliate['title']}, {$current_affiliate['title']}</strong>
                    </div>
                </div>
            </div>
        </div>
        <div class="content">
            <div class="results-wrapper">
                <p>
                    <strong> Состав заказа <span class="ordernum"><span class="num-sign">№</span><span class="num">{$order['order_num']}</span></strong>
                </p>
                <table>
                    <thead>
                    <tr>
                        <th>Наименование</th>
                        <th>Количество</th>
                        <th>Сумма</th>
                    </tr>
                    </thead>
                    <tbody>
                        {$orderdata = $cart->getOrderData()}
                        {$products = $cart->getProductItems()}

                        {foreach $orderdata.items as $n=>$item}
                            {$orderitem=$item.cartitem}
                            {$product=$item.product}
                            {$barcode=$orderitem.barcode}
                            {$offer_title=$orderitem.model}
                            {$multioffer_titles=$orderitem->getMultiOfferTitles()}
                            <tr>
                                <td>{$orderitem.title}</td>
                                <td>{$orderitem.amount}</td>
                                <td>{$item.total}</td>
                            </tr>
                        {/foreach}
                    </tbody>
                </table>
                <p>
                    <strong class="right">Сумма заказа: {$orderdata.total_cost_noformat} ₽</strong>
                </p>
            </div>
            {if !$current_affiliate['can_payment']}
                <div class="note-text">
                    <p>Заберите распечатанный бланк заказа. Бланк заказа необходимо приложить к заявлению в бухгалтерии.</p>
                    <p>Если бланк заказа не распечатался автоматически, нажмите на кнопку "Распечатать бланк"</p>
                </div>
            {/if}
            <div id="error-payment" class="hidden">
                <div class="payment-fail-block">
                    <img src="{$THEME_IMG}/payment_fail.jpg">
                    <p>Заказ не оплачен.</p>
                </div>
                <p id="error_text"></p>
                <p>Попробуйте оплатить еще раз</p>
            </div>
            <div class="helper-wrapper center-align" id="go-to-payment">
                {if $current_affiliate['can_payment']}
                    {if $current_affiliate->isVendistaPayment()}
                        {$vendista_id = $current_affiliate->getVendistaId()}
                        <a
                                class="bttn bttn-accent touchable"
                                href=""
                                data-url="{$router->getUrl('pochtarts-front-pochtartscheckout', ['Act' => 'startPaymentVendista'])}"
                                id="start-vendista"
                                data-vendista="{$vendista_id}"
                                data-orderid="{$order['id']}"
                                data-order="{$order['order_num']}"
                        >Оплатить</a>
                    {else}
                        <div class="completion-footer">
                            <p>Оформляя заказ вы соглашаетесь с <a href="#offer" class="modal-trigger">условиями</a> предоставления услуги</p>
                            <a
                                class="bttn bttn-accent touchable"
                                href=""
                                data-url="{$router->getUrl('pochtarts-front-pochtartscheckout', ['Act' => 'createPayment'])}"
                                id="get-qrcode"
                                data-order="{$order['order_num']}"
                            >Перейти к оплате</a>
                        </div>
                    {/if}
                {else}
                    <a href="/" class="bttn touchable">На Главную</a>
                    <a onclick="window.print()" class="bttn bttn-accent touchable">Распечатать бланк</a>
                {/if}
            </div>
            <div id="wait-payment" class="hidden">
                <img src="{$THEME_IMG}/wait.gif">
                <p>Оплатите заказ</p>
            </div>
            <div id="payment-success" class="hidden">
                <div class="success-block">
                    <img src="{$THEME_IMG}/payment_success.png">
                    <p>Заказ оплачен</p>
                </div>
                <a href="/" class="bttn touchable">На Главную</a>
            </div>
        </div>
    </div>
</main>
<div id="offer" class="modal-wrapper">
    <div class="modal">
        <div class="modal-header">
            <div class="modal-title">Условия предоставления услуг</div>
            <a href="#offer" class="modal-close">×</a>
        </div>
        <div class="modal-content overflow">
            <p>Lorem ipsum dolor sit amet consectetur adipisicing elit. Et quisquam rem voluptatibus maxime dolorum ut repellat inventore magni. Voluptatem labore quam assumenda facilis, obcaecati fugiat excepturi ipsum distinctio possimus eaque molestiae veniam, accusantium non nam nesciunt earum sit, ea natus blanditiis nostrum voluptatibus aspernatur! Necessitatibus consequuntur reiciendis, nam pariatur provident asperiores dicta, repudiandae harum animi soluta cum a rerum eligendi.</p>
            <p>Lorem, ipsum dolor sit amet consectetur adipisicing elit. Necessitatibus earum minima sed non consectetur accusantium, animi amet officiis, consequatur aut sit eaque incidunt vitae impedit ea veritatis quod porro. Excepturi dignissimos unde doloremque doloribus aspernatur similique explicabo molestias nemo eum! Architecto modi, eos repellat quam beatae suscipit porro nulla fuga voluptatibus, officia assumenda dignissimos nemo eveniet enim, sit neque autem?</p>
            <p>Lorem ipsum dolor sit amet consectetur adipisicing elit. Totam ut enim nesciunt, et consequatur sed sit animi, asperiores, explicabo eveniet aut. Esse nostrum vero quo voluptates error consequuntur, dolorem at saepe eos nobis non in deleniti mollitia! Rerum asperiores suscipit repudiandae, aliquid voluptas error eveniet laborum labore molestias ex alias? Corrupti laborum repudiandae voluptatibus nobis odio libero rem eos rerum?</p>
        </div>
    </div>
</div>
