<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Controller\Adminhtml;

use Loki\AdminCustomerGroup\Acl\Resources;
use Magento\Backend\App\Action;

abstract class AbstractGroupAction extends Action
{
    public const ADMIN_RESOURCE = Resources::VIEW;

    protected function _isAllowed(): bool
    {
        return $this->_authorization->isAllowed(Resources::VIEW) && parent::_isAllowed();
    }
}
