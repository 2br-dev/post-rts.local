{include file="%pochtarts%/location.tpl"}
{if empty($order)}
    {if !$search}
        <div class="content-wrapper wrapper-search-form">
            <div class="logo"></div>
            <h1>Поиск заказа</h1>
            <form id="search-by-name" method="POST">
                <div class="input-field">
                    <label for="">Укажите номер заказа</label>
                    <input type="text" placeholder="Например, 123456" id="ordernum" name="order_num" autocomplete="off" class="digi-kb">
                    {if !empty($error)}
                        <span class="invalid-feedback d-block search-error">{$error['order_num']}</span>
                    {/if}
                </div>
                <div class="helpers-wrapper">
                    <a href="/search-order/" class="bttn-outline touchable">Назад</a>
                    <a href="/" class="bttn touchable">На главную</a>
                    <button type="submit" class="bttn-accent touchable">Поиск</button>
                </div>
            </form>
        </div>
    {else}
        <main class="full-page">
            <div class="content-wrapper">
                <div class="header">
                    <div class="header-top">
                        <div class="ht-left">
                            <a href="/search-order/by-number" class="bttn touchable"><i class="mdi mdi-chevron-left"></i>Назад</a>
                        </div>
                        <div class="ht-name">
                            <h1>Результаты поиска</h1>
                        </div>
                        <div class="ht-right">
                            <div class="logo"></div>
                        </div>
                    </div>
                    <div class="header-bottom">
                        <div class="conditions">
                            <div class="condition">
                                Номер заказа: <strong>{$order_num}</strong>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="content">
                    <div class="results-wrapper">
                        <p>Заказ не найден</p>
                    </div>
                    <div class="helper-wrapper center-align">
                        <a href="/" class="bttn touchable">На главную</a>
                    </div>
                </div>
            </div>
        </main>
    {/if}
{else}
    {$current_affiliate = \Affiliate\Model\AffiliateApi::getCurrentAffiliate()}
    {$parent_affiliate = $current_affiliate->getParentAffiliate()}
    {$user = $order->getUser()}
    {$reception = $order->getReception()}
    {$cart = $order->getCart()}
    {$end = strtotime($order.dateof) + (7 * 24 * 60 * 60)}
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
    <main class="full-page">
        <div class="content-wrapper">
            <div class="header">
                <div class="header-top">
                    <div class="ht-left">
                        <a href="/search-order/by-number" class="bttn touchable"><i class="mdi mdi-chevron-left"></i>Назад</a>
                    </div>
                    <div class="ht-name">
                        <h1>Результаты поиска</h1>
                    </div>
                    <div class="ht-right">
                        <div class="logo"></div>
                    </div>
                </div>
                <div class="header-bottom">
                    <div class="conditions">
                        <div class="condition">
                            Номер заказа: <strong>{$order['order_num']}</strong>
                        </div>
                    </div>
                </div>
            </div>
            <div class="content">
                <div class="results-wrapper">
                    <table>
                        <thead>
                        <tr>
                            <th>Номер</th>
                            <th>Дата</th>
                            <th>Сумма</th>
                            <th>Статус</th>
                            <th></th>
                        </tr>
                        </thead>
                        <tbody>
                            {$status = $order->getStatus()}
                            <tr class="touchable">
                                <td>{$order['order_num']}</td>
                                <td>{$order['dateof']|date_format:'%d.%m.%Y'}</td>
                                <td>{intval($order['totalcost'])} р.</td>
                                <td style="color: {$status['bgcolor']}">{$status['title']}</td>
                                <td><a onclick="window.print()" class="bttn touchable">Распечатать бланк</a></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div class="helper-wrapper center-align">
                    <a href="/" class="bttn touchable">На главную</a>
                </div>
            </div>
        </div>
    </main>
{/if}
