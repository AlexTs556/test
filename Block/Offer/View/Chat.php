<?php

declare(strict_types=1);

namespace OneMoveTwo\Offer\Block\Offer\View;

use OneMoveTwo\Offer\Block\Offer\View;

class Chat extends View
{
    protected $_template = 'OneMoveTwo_Offer::offer/view/chat.phtml';

    public function getTemplate()
    {
        return $this->_template;
    }

    public function getChatMessages(): array
    {
        $offer = $this->getOffer();
        $history = $offer->getHistory();

        if ($history) {
            ksort($history);

            $messages = [];
            foreach ($history as $item) {
                if ($item->getStatus() === 'customer_question') {
                    $messages[] = [
                        'type' => 'customer',
                        'message' => $item->getComment(),
                        'time' => $item->getCreatedAt()
                    ];
                }

                if ($item->getVisibleOnStorefront() === true) {
                    $messages[] = [
                        'type' => 'manager',
                        'message' => $item->getComment(),
                        'time' => $item->getCreatedAt()
                    ];
                }
            }

            return $messages;
        }

        return [];
    }

    public function getSendMessageUrl(): string
    {
        return $this->getUrl('offer/offer/chat_send');
    }
}
