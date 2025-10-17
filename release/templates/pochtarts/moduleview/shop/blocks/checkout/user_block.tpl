{$user_config = ConfigLoader::byModule('users')}
{$current_affiliate = \Affiliate\Model\AffiliateApi::getCurrentAffiliate()}
<input type="hidden" name="register_user" value="0">
<input type="hidden" name="user_email" value="default@poctha-rts.ru">
{if !$current_affiliate['can_payment']}
    <input type="hidden" name="user_phone" value="+79000000000">
    <input type="hidden" name="user_fio" value="Заказ из учреждения">
    <input type="hidden" name="is_colony" value="1">
{else}
    <input type="hidden" name="is_colony" value="0">
{/if}
