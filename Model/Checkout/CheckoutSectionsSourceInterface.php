<?php
/**
 * Copyright (c) Yuriy Boyko <info@yuriy-boyko.com>
 * Licensed under the Open Software License version 3.0
 */
declare(strict_types=1);

namespace MageOS\CustomerCustomAttributes\Model\Checkout;

use Magento\Quote\Model\Quote;

/**
 * A storefront checkout that shows the customer attribute sections (the companion module has the one of
 * Hyvä Checkout). Its integration module declares an implementation in etc/di.xml (argument "sources" of CheckoutSections).
 */
interface CheckoutSectionsSourceInterface
{
    /**
     * Whether the order of this quote is being placed from this checkout, which showed the customer attribute sections.
     *
     * @param Quote $quote
     * @return bool
     */
    public function hasSections(Quote $quote): bool;
}
