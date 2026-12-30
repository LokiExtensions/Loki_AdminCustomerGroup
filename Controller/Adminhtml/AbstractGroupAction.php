<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Controller\Adminhtml;

use Loki\AdminCustomerGroup\Acl\Resources;
use Magento\Backend\App\Action;

/**
 * Every concrete controller declares its own ADMIN_RESOURCE; the view permission is always required on top of it.
 */
abstract class AbstractGroupAction extends Action
{
    protected function _isAllowed(): bool
    {
        return $this->_authorization->isAllowed(Resources::VIEW) && parent::_isAllowed();
    }
}
