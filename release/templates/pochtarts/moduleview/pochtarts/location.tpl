{$current_affiliate = \Affiliate\Model\AffiliateApi::getCurrentAffiliate()}
{$parent_affiliate = $current_affiliate->getParentAffiliate()}
<div class="location">{$parent_affiliate['title']}, {$current_affiliate['title']}</div>
