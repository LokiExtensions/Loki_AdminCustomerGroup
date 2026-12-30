<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Grid;

use Magento\Framework\App\RequestInterface;
use Magento\Framework\Exception\LocalizedException;

class MassSelection
{
    public const ID_LIMIT = 10001;

    public function __construct(
        private readonly SelectedIds $selectedIds,
        private readonly FilteredCollection $filteredCollection
    ) {
    }

    /**
     * @return int[] the selected groups, or all filtered groups except the excluded ones
     */
    public function getIds(RequestInterface $request): array
    {
        $selected = $request->getParam('selected');
        if ($selected !== null) {
            return $this->selectedIds->normalize($selected);
        }
        $excluded = $request->getParam('excluded');
        if ($excluded !== 'false' && !is_array($excluded)) {
            throw new LocalizedException(__('Select customer groups first.'));
        }
        $excludedIds = is_array($excluded) && $excluded !== [] ? $this->selectedIds->normalize($excluded) : [];
        $ids = $this->filteredCollection->getIds($request->getParams(), $excludedIds, self::ID_LIMIT);

        return $this->selectedIds->normalize($ids);
    }
}
