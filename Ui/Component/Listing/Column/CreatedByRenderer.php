<?php

declare(strict_types=1);

namespace OneMoveTwo\Offer\Ui\Component\Listing\Column;

use Magento\Framework\View\Element\UiComponent\ContextInterface;
use Magento\Framework\View\Element\UiComponentFactory;
use Magento\Ui\Component\Listing\Columns\Column;
use Magento\User\Model\UserFactory;

class CreatedByRenderer extends Column
{
    public function __construct(
        private readonly UserFactory $userFactory,
        ContextInterface $context,
        UiComponentFactory $uiComponentFactory,
        array $components = [],
        array $data = []
    ) {
        parent::__construct($context, $uiComponentFactory, $components, $data);
    }

    public function prepareDataSource(array $dataSource): array
    {
        if (isset($dataSource['data']['items'])) {
            foreach ($dataSource['data']['items'] as &$item) {
                $managerUserName = $item['manager'] ?? null;

                if ($managerUserName) {
                    try {
                        $user = $this->userFactory->create()->loadByUsername($managerUserName);
                        $item['manager'] = $user->getUserName() ?? $item['manager'];
                    } catch (\Exception $e) {
                        $item['manager'] = __('Unknown');
                    }
                }
            }
        }

        return $dataSource;
    }
}
