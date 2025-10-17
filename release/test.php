<?php
require_once('setup.inc.php');

use RS\Orm\Request as OrmRequest;
use Shop\Model\Orm\Order;

$product = new \Catalog\Model\Orm\Product(1738);
$limits = $product->checkLimit(10);


