<?php declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Form;

use Magento\Framework\Data\OptionSourceInterface;
use Magento\Store\Model\StoreManagerInterface;

class WebsiteOptions implements OptionSourceInterface
{
    public function __construct(private readonly StoreManagerInterface $storeManager)
    {
    }

    public function toOptionArray(): array
    {
        $options = [];
        foreach ($this->storeManager->getWebsites() as $website) {
            $options[] = ['value' => (int)$website->getId(), 'label' => $website->getName()];
        }
        return $options;
    }
}
