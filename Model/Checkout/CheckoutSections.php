<?php
/**
 * Copyright (c) Yuriy Boyko <info@yuriy-boyko.com>
 * Licensed under the Open Software License version 3.0
 */
declare(strict_types=1);

namespace MageOS\CustomerCustomAttributes\Model\Checkout;

use Magento\Framework\App\Area;
use Magento\Framework\App\State;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Module\Manager as ModuleManager;
use Magento\Quote\Model\Quote;

/**
 * What an order has to do with the customer attribute sections of a storefront checkout. Two questions:
 *  - isPlacedFromSections(): the order is being placed by the checkout that shows the sections. What the customer left there counts,
 *    an empty field too, and the required flag and rules are enforced.
 *  - mayHaveValues(): values typed in the sections may be on the cart, but the order can come from elsewhere: PayPal Express started
 *    from the checkout or from the cart, a website with another checkout. The typed values count, nothing is asked that the customer
 *    may not have seen, and the account value fills the rest.
 * Any other order (admin, REST, GraphQL, a script) takes the account values.
 *
 * The sources (argument "sources" in etc/di.xml, CheckoutSectionsSourceInterface) know which checkout places an order: the companion
 * module adds one for Hyvä Checkout, the integration module of another checkout its own.
 */
class CheckoutSections
{
    /** the companion module that renders the customer attribute sections of Hyvä Checkout */
    private const HYVA_CHECKOUT_MODULE = 'MageOS_CustomerCustomAttributesHyvaCheckout';

    /**
     * CheckoutSections constructor.
     *
     * @param State $appState
     * @param ModuleManager $moduleManager
     * @param array<string,mixed> $sources CheckoutSectionsSourceInterface objects from etc/di.xml; anything else is ignored
     */
    public function __construct(
        private readonly State $appState,
        private readonly ModuleManager $moduleManager,
        private readonly array $sources = []
    ) {
    }

    /**
     * Whether the order of this quote is being placed by a checkout that shows the customer attribute sections.
     *
     * @param Quote $quote
     * @return bool
     */
    public function isPlacedFromSections(Quote $quote): bool
    {
        foreach ($this->sources as $source) {
            if ($source instanceof CheckoutSectionsSourceInterface && $source->hasSections($quote)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Whether values typed in the customer attribute sections can be on this quote.
     *
     * @param Quote $quote
     * @return bool
     */
    public function mayHaveValues(Quote $quote): bool
    {
        return $this->isPlacedFromSections($quote)
            || ($this->isStorefront() && $this->moduleManager->isEnabled(self::HYVA_CHECKOUT_MODULE));
    }

    /**
     * Whether the current area is the storefront.
     *
     * @return bool
     */
    private function isStorefront(): bool
    {
        try {
            return $this->appState->getAreaCode() === Area::AREA_FRONTEND;
        } catch (LocalizedException) {
            // no area: a script or a cron job
            return false;
        }
    }
}
