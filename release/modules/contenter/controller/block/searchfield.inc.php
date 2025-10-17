<?php

namespace Contenter\Controller\Block;

use \RS\Controller\Block;

class SearchField extends Block
{

	public function actionIndex()
	{

		$value = htmlspecialchars($_GET['q']);
		$this->view->assign('value', $value);
		return $this->result->setTemplate('searchfield.tpl');

	}
}